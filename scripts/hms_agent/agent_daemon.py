"""
E-Atria Multi-Tenant HMIS Background AI Agent Daemon (`eatria-hms-agent.service`).

Runs continuously as a Linux systemd service (Ubuntu / CentOS), serving one or many
HMIS installations on the same server from `/etc/eatria-hms-agent/instances.json`.

Capabilities (Zero edits to existing ABDM cron jobs):
  1. Waiting-Room Pre-Warm: Automatically detects today's waiting OPD patients and
     digitizes their last 5 unparsed scans + builds `patient_ai_clinical_memory`.
  2. Explicit Queue (`opd_ai_prep_queue`): Processes high-priority pre-warm / file OCR jobs.
  3. Hybrid Local-First OCR: PyMuPDF (FREE) -> Tesseract 5 (FREE) -> Selective 1-time
     Gemini Vision for handwritten scans, deduplicated permanently by SHA-256 hash.
"""

import json
import logging
import os
import signal
import sys
import time
from datetime import datetime
from pathlib import Path
from typing import Any, Dict, List, Optional

import httpx

from env_loader import (
    load_hmis_instance_config,
    open_db,
    resolve_ai_gateway_credentials,
    resolve_scan_file_path,
)
from local_ocr import extract_local_or_prepare_vision

CONFIG_PATH = Path(os.environ.get("EATRIA_AGENT_CONFIG", "/etc/eatria-hms-agent/instances.json"))
POLL_SECONDS = float(os.environ.get("EATRIA_AGENT_POLL_SECONDS", "3.0"))
MAX_FILES_PER_CYCLE = int(os.environ.get("EATRIA_AGENT_MAX_FILES_PER_CYCLE", "3"))

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s",
    stream=sys.stdout,
)
log = logging.getLogger("eatria-hms-agent")

_RUNNING = True


def _handle_signal(signum: int, _frame: Any) -> None:
    global _RUNNING
    log.info("Received signal %s, shutting down cleanly...", signum)
    _RUNNING = False


def load_registered_instances() -> List[str]:
    if not CONFIG_PATH.is_file():
        return []
    try:
        data = json.loads(CONFIG_PATH.read_text(encoding="utf-8"))
        if isinstance(data, dict) and isinstance(data.get("instances"), list):
            return [str(x).strip() for x in data["instances"] if str(x).strip()]
        if isinstance(data, list):
            return [str(x).strip() for x in data if str(x).strip()]
    except Exception as exc:
        log.error("Failed reading %s: %s", CONFIG_PATH, exc)
    return []


def _table_exists(conn: Any, table_name: str) -> bool:
    with conn.cursor() as cur:
        cur.execute("SHOW TABLES LIKE %s", (table_name,))
        return cur.fetchone() is not None


def _get_columns(conn: Any, table_name: str) -> List[str]:
    with conn.cursor() as cur:
        cur.execute(f"SHOW COLUMNS FROM `{table_name}`")
        return [str(r["Field"]) for r in cur.fetchall()]


def _call_gateway_extract(ai_url: str, token: str, *, ocr_text: str, jpeg_bytes: bytes, doc_date: str, doc_hint: str) -> Optional[Dict[str, Any]]:
    if not token:
        return None
    headers = {"Authorization": f"Bearer {token}", "Accept": "application/json"}
    url = f"{ai_url}/v1/document/extract-structured"
    data = {"ocr_text": ocr_text or "", "doc_date": doc_date or "", "doc_hint": doc_hint or ""}
    files = {"file": ("scan.jpg", jpeg_bytes, "image/jpeg")} if jpeg_bytes else None
    try:
        with httpx.Client(timeout=45.0) as client:
            resp = client.post(url, headers=headers, data=data, files=files)
            if resp.status_code >= 200 and resp.status_code < 300:
                return resp.json()
            log.warning("Gateway extract HTTP %s: %s", resp.status_code, resp.text[:200])
    except Exception as exc:
        log.warning("Gateway extract error: %s", exc)
    return None


def _call_gateway_build_memory(ai_url: str, token: str, payload: Dict[str, Any]) -> Optional[Dict[str, Any]]:
    if not token:
        return None
    headers = {
        "Authorization": f"Bearer {token}",
        "Content-Type": "application/json",
        "Accept": "application/json",
    }
    url = f"{ai_url}/v1/patient/build-memory"
    try:
        with httpx.Client(timeout=35.0) as client:
            resp = client.post(url, headers=headers, json=payload)
            if resp.status_code >= 200 and resp.status_code < 300:
                return resp.json()
            log.warning("Gateway build-memory HTTP %s: %s", resp.status_code, resp.text[:200])
    except Exception as exc:
        log.warning("Gateway build-memory error: %s", exc)
    return None


def process_single_scan(conn: Any, cfg: Dict[str, Any], gw: Dict[str, str], file_row: Dict[str, Any]) -> bool:
    file_id = int(file_row.get("id") or 0)
    opd_id = int(file_row.get("opd_id") or 0)
    p_id = int(file_row.get("p_id") or 0)
    if file_id <= 0:
        return False

    now_str = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    local_file = resolve_scan_file_path(cfg["project_dir"], str(file_row.get("full_path") or ""))
    if not local_file:
        with conn.cursor() as cur:
            cur.execute(
                """
                INSERT INTO patient_document_structured
                (file_id, p_id, opd_id, status, error_message, processed_at, created_at, updated_at)
                VALUES (%s, %s, %s, 'skipped', 'File not found on disk', %s, %s, %s)
                ON DUPLICATE KEY UPDATE status='skipped', error_message='File not found on disk', updated_at=%s
                """,
                (file_id, p_id, opd_id, now_str, now_str, now_str, now_str),
            )
        return False

    res = extract_local_or_prepare_vision(local_file)
    if res.get("tier") == "error":
        err = str(res.get("error") or "Local read error")
        with conn.cursor() as cur:
            cur.execute(
                """
                INSERT INTO patient_document_structured
                (file_id, p_id, opd_id, file_sha256, status, error_message, processed_at, created_at, updated_at)
                VALUES (%s, %s, %s, %s, 'failed', %s, %s, %s, %s)
                ON DUPLICATE KEY UPDATE status='failed', error_message=%s, updated_at=%s
                """,
                (file_id, p_id, opd_id, res.get("sha256", ""), err, now_str, now_str, now_str, err, now_str),
            )
        return False

    sha = str(res.get("sha256") or "")
    # Deduplicate by SHA-256: if identical file was already structured, copy result with 0 AI cost!
    if sha:
        with conn.cursor() as cur:
            cur.execute(
                "SELECT doc_type, summary_one_line, raw_text, structured_json, red_flags_json, extraction_engine, ocr_confidence "
                "FROM patient_document_structured WHERE file_sha256=%s AND status='done' LIMIT 1",
                (sha,),
            )
            dup = cur.fetchone()
            if dup:
                cur.execute(
                    """
                    INSERT INTO patient_document_structured
                    (file_id, p_id, opd_id, file_sha256, doc_date, doc_type, extraction_engine, ocr_confidence,
                     summary_one_line, raw_text, structured_json, red_flags_json, status, processed_at, created_at, updated_at)
                    VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,'done',%s,%s,%s)
                    ON DUPLICATE KEY UPDATE status='done', updated_at=%s
                    """,
                    (
                        file_id, p_id, opd_id, sha, str(file_row.get("opd_date") or ""),
                        dup["doc_type"], dup["extraction_engine"], dup["ocr_confidence"],
                        dup["summary_one_line"], dup["raw_text"], dup["structured_json"], dup["red_flags_json"],
                        now_str, now_str, now_str, now_str,
                    ),
                )
                log.info("[%s] File #%s deduplicated via SHA-256 (0 tokens)", cfg["name"], file_id)
                return True

    doc_date = str(file_row.get("opd_date") or "")
    doc_hint = str(file_row.get("document_type") or file_row.get("scan_type") or "scanned document")
    raw_text = str(res.get("raw_text") or "")
    engine = str(res.get("tier") or "local_ocr")
    conf = float(res.get("confidence") or 0.0)

    # Call AI Gateway: text-only (cheap!) if local OCR succeeded, or compressed JPEG if handwritten
    gw_out = _call_gateway_extract(
        gw["ai_url"],
        gw["token"],
        ocr_text=raw_text if not res.get("needs_vision") else "",
        jpeg_bytes=res.get("vision_jpeg") or b"",
        doc_date=doc_date,
        doc_hint=doc_hint,
    )

    structured = (gw_out or {}).get("structured") if isinstance(gw_out, dict) else None
    if not isinstance(structured, dict):
        # Fallback: store raw local OCR text even if gateway was temporarily unreachable
        structured = {
            "schema_version": "eatria.clinical_doc.v1",
            "doc_type": doc_hint.lower(),
            "doc_date": doc_date,
            "summary_one_line": raw_text[:180].strip() if raw_text else "Scanned document",
            "diagnoses": [],
            "medications": [],
            "lab_results": [],
            "red_flags": [],
        }

    summary_line = str(structured.get("summary_one_line") or "")[:250]
    doc_type = str(structured.get("doc_type") or "document")[:48]
    red_flags = structured.get("red_flags") if isinstance(structured.get("red_flags"), list) else []

    with conn.cursor() as cur:
        cur.execute(
            """
            INSERT INTO patient_document_structured
            (file_id, p_id, opd_id, file_sha256, doc_date, doc_type, extraction_engine, ocr_confidence,
             summary_one_line, raw_text, structured_json, red_flags_json, status, processed_at, created_at, updated_at)
            VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,'done',%s,%s,%s)
            ON DUPLICATE KEY UPDATE
              doc_type=VALUES(doc_type), extraction_engine=VALUES(extraction_engine),
              ocr_confidence=VALUES(ocr_confidence), summary_one_line=VALUES(summary_one_line),
              raw_text=VALUES(raw_text), structured_json=VALUES(structured_json),
              red_flags_json=VALUES(red_flags_json), status='done', error_message=NULL,
              processed_at=VALUES(processed_at), updated_at=VALUES(updated_at)
            """,
            (
                file_id, p_id, opd_id, sha, doc_date, doc_type, engine, conf,
                summary_line, raw_text, json.dumps(structured, ensure_ascii=False),
                json.dumps(red_flags, ensure_ascii=False),
                now_str, now_str, now_str,
            ),
        )

    # Also update file_upload_data.content_description & ai_status cleanly so legacy UI sees it too!
    try:
        f_cols = _get_columns(conn, "file_upload_data")
        sets = []
        vals: List[Any] = []
        if "content_description" in f_cols and summary_line:
            sets.append("content_description=%s")
            vals.append(summary_line)
        if "ai_status" in f_cols:
            sets.append("ai_status='done'")
        if "document_type" in f_cols and doc_type:
            sets.append("document_type=%s")
            vals.append(doc_type)
        if "ai_alert_flag" in f_cols and red_flags:
            sets.append("ai_alert_flag=1")
        if "ai_alert_text" in f_cols and red_flags:
            sets.append("ai_alert_text=%s")
            vals.append("; ".join(str(x) for x in red_flags[:3])[:250])
        if sets:
            vals.append(file_id)
            with conn.cursor() as cur:
                cur.execute(f"UPDATE file_upload_data SET {', '.join(sets)} WHERE id=%s", tuple(vals))
    except Exception:
        pass

    log.info("[%s] Digitized file #%s (p_id=%s, engine=%s, conf=%.1f%%)", cfg["name"], file_id, p_id, engine, conf)
    return True


def rebuild_patient_memory(conn: Any, cfg: Dict[str, Any], gw: Dict[str, str], p_id: int, opd_id: int = 0) -> bool:
    if p_id <= 0:
        return False

    with conn.cursor() as cur:
        cur.execute("SELECT id, p_code, p_fname, age, gender FROM patient_master WHERE id=%s LIMIT 1", (p_id,))
        pat = cur.fetchone() or {}

        cur.execute(
            "SELECT file_id, doc_date, doc_type, summary_one_line, structured_json "
            "FROM patient_document_structured WHERE p_id=%s AND status='done' ORDER BY file_id DESC LIMIT 8",
            (p_id,),
        )
        doc_rows = cur.fetchall() or []

        p_cols = _get_columns(conn, "opd_prescription") if _table_exists(conn, "opd_prescription") else []
        opt_p_cols = ["complaints", "diagnosis", "Provisional_diagnosis", "drug_allergy_status", "drug_allergy_details", "medical_surgical_history", "Prescriber_Remarks"]
        sel_p = ["o.opd_id", "o.apointment_date"] + [f"p.`{c}`" for c in opt_p_cols if c in p_cols]
        cur.execute(
            f"SELECT {', '.join(sel_p)} "
            "FROM opd_master o LEFT JOIN opd_prescription p ON p.opd_id=o.opd_id "
            "WHERE o.p_id=%s ORDER BY o.opd_id DESC LIMIT 6",
            (p_id,),
        )
        visit_rows = cur.fetchall() or []

    structured_docs = []
    max_file_id = 0
    for dr in doc_rows:
        fid = int(dr.get("file_id") or 0)
        if fid > max_file_id:
            max_file_id = fid
        try:
            sj = json.loads(dr.get("structured_json") or "{}")
        except Exception:
            sj = {}
        structured_docs.append({
            "file_id": fid,
            "doc_date": dr.get("doc_date") or "",
            "doc_type": dr.get("doc_type") or "",
            "summary": dr.get("summary_one_line") or "",
            "data": sj,
        })

    recent_visits = []
    allergies = {"drug_allergy_status": "", "drug_allergy_details": "", "medical_surgical_history": ""}
    for vr in visit_rows:
        if not allergies["drug_allergy_status"] and vr.get("drug_allergy_status"):
            allergies["drug_allergy_status"] = str(vr["drug_allergy_status"])
        if not allergies["drug_allergy_details"] and vr.get("drug_allergy_details"):
            allergies["drug_allergy_details"] = str(vr["drug_allergy_details"])
        if not allergies["medical_surgical_history"] and vr.get("medical_surgical_history"):
            allergies["medical_surgical_history"] = str(vr["medical_surgical_history"])
        recent_visits.append({
            "opd_id": int(vr.get("opd_id") or 0),
            "date": str(vr.get("apointment_date") or ""),
            "complaints": str(vr.get("complaints") or ""),
            "diagnosis": str(vr.get("diagnosis") or vr.get("Provisional_diagnosis") or ""),
        })

    g_raw = pat.get("gender")
    gender = "Male" if str(g_raw) in ("1", "M", "Male") else ("Female" if str(g_raw) in ("2", "F", "Female") else str(g_raw or ""))

    payload = {
        "patient_id": p_id,
        "demographics": {
            "name": str(pat.get("p_fname") or ""),
            "uhid": str(pat.get("p_code") or ""),
            "age": str(pat.get("age") or ""),
            "gender": gender,
        },
        "allergies_and_history": allergies,
        "recent_visits": recent_visits,
        "structured_documents": structured_docs,
    }

    res = _call_gateway_build_memory(gw["ai_url"], gw["token"], payload)
    if not res or not res.get("ok"):
        return False

    now_str = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    with conn.cursor() as cur:
        cur.execute(
            """
            INSERT INTO patient_ai_clinical_memory
            (p_id, last_opd_id, last_file_id, docs_count, memory_json, pre_consult_brief_json, updated_at)
            VALUES (%s, %s, %s, %s, %s, %s, %s)
            ON DUPLICATE KEY UPDATE
              last_opd_id=VALUES(last_opd_id), last_file_id=VALUES(last_file_id),
              docs_count=VALUES(docs_count), memory_json=VALUES(memory_json),
              pre_consult_brief_json=VALUES(pre_consult_brief_json), updated_at=VALUES(updated_at)
            """,
            (
                p_id, opd_id, max_file_id, len(structured_docs),
                json.dumps(res.get("memory") or {}, ensure_ascii=False),
                json.dumps(res.get("pre_consult_brief") or {}, ensure_ascii=False),
                now_str,
            ),
        )
    log.info("[%s] Updated patient_ai_clinical_memory for p_id=%s (%d docs)", cfg["name"], p_id, len(structured_docs))
    return True


def run_instance_cycle(project_dir: str) -> int:
    """Process waiting OPD patients & unparsed scans for one HMIS instance. Returns work count."""
    cfg = load_hmis_instance_config(project_dir)
    if not cfg.get("db_name"):
        return 0

    conn = open_db(cfg)
    work_done = 0
    try:
        if not _table_exists(conn, "patient_document_structured") or not _table_exists(conn, "patient_ai_clinical_memory"):
            return 0

        gw = resolve_ai_gateway_credentials(conn, cfg)
        if not gw.get("token"):
            return 0

        f_cols = _get_columns(conn, "file_upload_data") if _table_exists(conn, "file_upload_data") else []
        show_filter = "AND (f.show_type = 0 OR f.show_type IS NULL)" if "show_type" in f_cols else ""
        doc_type_sel = "f.document_type" if "document_type" in f_cols else "'' AS document_type"
        scan_type_sel = "f.scan_type" if "scan_type" in f_cols else "'' AS scan_type"

        touched_patients: Dict[int, int] = {}

        # Priority 1: Today's Waiting OPD Patients -> process their last 5 unparsed scans first!
        with conn.cursor() as cur:
            cur.execute(
                f"""
                SELECT f.id, f.opd_id, o.p_id, f.full_path, o.apointment_date AS opd_date,
                       {doc_type_sel}, {scan_type_sel}
                FROM file_upload_data f
                INNER JOIN opd_master o ON o.opd_id = f.opd_id
                LEFT JOIN patient_document_structured s ON s.file_id = f.id
                WHERE s.id IS NULL
                  {show_filter}
                  AND o.p_id IN (
                      SELECT DISTINCT p_id FROM opd_master
                      WHERE apointment_date >= CURDATE() - INTERVAL 1 DAY
                        AND opd_status IN (0, 1)
                  )
                ORDER BY f.id DESC
                LIMIT %s
                """,
                (MAX_FILES_PER_CYCLE,),
            )
            waiting_files = cur.fetchall() or []

        for fr in waiting_files:
            if not _RUNNING:
                break
            if process_single_scan(conn, cfg, gw, fr):
                work_done += 1
                touched_patients[int(fr["p_id"])] = int(fr["opd_id"])

        # Priority 2: Explicit `opd_ai_prep_queue` pending jobs
        if work_done < MAX_FILES_PER_CYCLE and _table_exists(conn, "opd_ai_prep_queue"):
            with conn.cursor() as cur:
                cur.execute(
                    "SELECT id, p_id, opd_id, file_id, job_type FROM opd_ai_prep_queue "
                    "WHERE status='pending' ORDER BY priority ASC, id ASC LIMIT 2"
                )
                q_jobs = cur.fetchall() or []
            for job in q_jobs:
                jid = int(job["id"])
                pid = int(job["p_id"] or 0)
                oid = int(job["opd_id"] or 0)
                with conn.cursor() as cur:
                    cur.execute("UPDATE opd_ai_prep_queue SET status='processing', attempts=attempts+1, updated_at=NOW() WHERE id=%s", (jid,))
                try:
                    if pid > 0:
                        with conn.cursor() as cur:
                            cur.execute(
                                f"""
                                SELECT f.id, f.opd_id, o.p_id, f.full_path, o.apointment_date AS opd_date,
                                       {doc_type_sel}, {scan_type_sel}
                                FROM file_upload_data f
                                INNER JOIN opd_master o ON o.opd_id = f.opd_id
                                LEFT JOIN patient_document_structured s ON s.file_id = f.id
                                WHERE o.p_id = %s AND s.id IS NULL {show_filter}
                                ORDER BY f.id DESC LIMIT 5
                                """,
                                (pid,),
                            )
                            p_files = cur.fetchall() or []
                        for pf in p_files:
                            if process_single_scan(conn, cfg, gw, pf):
                                work_done += 1
                        rebuild_patient_memory(conn, cfg, gw, pid, oid)
                    with conn.cursor() as cur:
                        cur.execute("UPDATE opd_ai_prep_queue SET status='done', updated_at=NOW() WHERE id=%s", (jid,))
                except Exception as exc:
                    with conn.cursor() as cur:
                        cur.execute("UPDATE opd_ai_prep_queue SET status='failed', last_error=%s, updated_at=NOW() WHERE id=%s", (str(exc)[:500], jid))

        # Rebuild memory for any waiting patients whose scans were just digitized
        for pid, oid in touched_patients.items():
            rebuild_patient_memory(conn, cfg, gw, pid, oid)

        # Also pre-build memory for today's waiting OPD patients who don't have memory yet
        if work_done == 0:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT o.p_id, MAX(o.opd_id) AS opd_id
                    FROM opd_master o
                    LEFT JOIN patient_ai_clinical_memory m ON m.p_id = o.p_id
                    WHERE o.apointment_date >= CURDATE() - INTERVAL 1 DAY
                      AND o.opd_status IN (0, 1)
                      AND m.p_id IS NULL
                    GROUP BY o.p_id
                    LIMIT 2
                    """
                )
                need_mem = cur.fetchall() or []
            for row in need_mem:
                if rebuild_patient_memory(conn, cfg, gw, int(row["p_id"]), int(row["opd_id"])):
                    work_done += 1

    finally:
        conn.close()

    return work_done


def main() -> None:
    signal.signal(signal.SIGTERM, _handle_signal)
    signal.signal(signal.SIGINT, _handle_signal)

    log.info("E-Atria Multi-Tenant HMIS AI Agent started (config=%s)", CONFIG_PATH)
    while _RUNNING:
        instances = load_registered_instances()
        total_work = 0
        for proj_dir in instances:
            if not _RUNNING:
                break
            try:
                total_work += run_instance_cycle(proj_dir)
            except Exception as exc:
                log.error("Cycle error for %s: %s", proj_dir, exc)

        if total_work == 0:
            time.sleep(POLL_SECONDS)
        else:
            time.sleep(0.5)

    log.info("E-Atria HMIS AI Agent stopped cleanly.")


if __name__ == "__main__":
    main()
