#!/usr/bin/env python3
"""PuTTY/SSH CLI for managing the multi-tenant `eatria-hms-agent.service`."""

import argparse
import json
import os
import subprocess
import sys
from pathlib import Path
from typing import List

from agent_daemon import CONFIG_PATH, process_single_scan, rebuild_patient_memory
from env_loader import load_hmis_instance_config, open_db, resolve_ai_gateway_credentials


def _load_instances() -> List[str]:
    if not CONFIG_PATH.is_file():
        return []
    try:
        data = json.loads(CONFIG_PATH.read_text(encoding="utf-8"))
        return list(data.get("instances", [])) if isinstance(data, dict) else []
    except Exception:
        return []


def _save_instances(instances: List[str]) -> None:
    CONFIG_PATH.parent.mkdir(parents=True, exist_ok=True)
    CONFIG_PATH.write_text(json.dumps({"instances": instances}, indent=2) + "\n", encoding="utf-8")


def cmd_add(project_dir: str) -> None:
    p = str(Path(project_dir).resolve())
    cfg = load_hmis_instance_config(p)
    if not cfg.get("db_name"):
        print(f"ERROR: Could not read database.default.database from {p}/.env")
        sys.exit(1)

    conn = open_db(cfg)
    try:
        gw = resolve_ai_gateway_credentials(conn, cfg)
    finally:
        conn.close()

    instances = _load_instances()
    if p not in instances:
        instances.append(p)
        _save_instances(instances)
    print(f"OK: Registered HMIS instance: {p}")
    print(f"    DB: {cfg['db_name']} @ {cfg['db_host']} | AI Gateway: {gw['ai_url']} | Token: {'Configured' if gw['token'] else 'MISSING'}")
    subprocess.run(["systemctl", "restart", "eatria-hms-agent.service"], check=False)


def cmd_remove(project_dir: str) -> None:
    p = str(Path(project_dir).resolve())
    instances = [x for x in _load_instances() if x != p]
    _save_instances(instances)
    print(f"Removed {p}. Active instances: {len(instances)}")
    subprocess.run(["systemctl", "restart", "eatria-hms-agent.service"], check=False)


def cmd_status() -> None:
    svc = subprocess.run(["systemctl", "is-active", "eatria-hms-agent.service"], capture_output=True, text=True)
    print(f"Service eatria-hms-agent.service: {(svc.stdout or svc.stderr).strip()}")
    instances = _load_instances()
    print(f"Registered HMIS instances ({len(instances)}):")
    for p in instances:
        cfg = load_hmis_instance_config(p)
        try:
            conn = open_db(cfg)
            with conn.cursor() as cur:
                cur.execute("SELECT COUNT(*) c FROM patient_document_structured WHERE status='done'")
                docs_done = cur.fetchone()["c"]
                cur.execute("SELECT COUNT(*) c FROM patient_document_structured WHERE status='done' AND extraction_engine IN ('local_pdf','local_ocr')")
                local_free = cur.fetchone()["c"]
                cur.execute("SELECT COUNT(*) c FROM patient_ai_clinical_memory")
                mem_cnt = cur.fetchone()["c"]
            conn.close()
            print(f"  - {p} [DB: {cfg['db_name']}] -> Docs: {docs_done} (Free Local OCR: {local_free}) | Patient Memories: {mem_cnt}")
        except Exception as exc:
            print(f"  - {p} [DB: {cfg['db_name']}] -> ERROR: {exc}")


def cmd_prewarm(project_dir: str, patient_id: int, limit: int) -> None:
    cfg = load_hmis_instance_config(project_dir)
    conn = open_db(cfg)
    try:
        gw = resolve_ai_gateway_credentials(conn, cfg)
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT f.id, f.opd_id, o.p_id, f.full_path, o.apointment_date AS opd_date
                FROM file_upload_data f
                INNER JOIN opd_master o ON o.opd_id = f.opd_id
                LEFT JOIN patient_document_structured s ON s.file_id = f.id
                WHERE o.p_id = %s AND (s.id IS NULL OR s.status != 'done')
                ORDER BY f.id DESC LIMIT %s
                """,
                (patient_id, limit),
            )
            rows = cur.fetchall() or []
        print(f"Found {len(rows)} unparsed scan(s) for patient_id={patient_id}...")
        for r in rows:
            process_single_scan(conn, cfg, gw, r)
        ok = rebuild_patient_memory(conn, cfg, gw, patient_id, int(rows[0]["opd_id"]) if rows else 0)
        print(f"Patient memory updated: {ok}")
    finally:
        conn.close()


def main() -> None:
    parser = argparse.ArgumentParser(prog="eatria-agent", description="E-Atria Multi-Tenant HMIS AI Agent CLI")
    sub = parser.add_subparsers(dest="cmd", required=True)

    p_add = sub.add_parser("add", help="Register an HMIS project directory")
    p_add.add_argument("path")

    p_rm = sub.add_parser("remove", help="Unregister an HMIS project directory")
    p_rm.add_argument("path")

    sub.add_parser("list", help="List registered HMIS directories")
    sub.add_parser("status", help="Show live service & DB stats")

    p_pw = sub.add_parser("prewarm", help="Immediately digitize scans & build memory for one patient")
    p_pw.add_argument("path")
    p_pw.add_argument("--patient-id", type=int, required=True)
    p_pw.add_argument("--limit", type=int, default=5)

    args = parser.parse_args()
    if args.cmd == "add":
        cmd_add(args.path)
    elif args.cmd == "remove":
        cmd_remove(args.path)
    elif args.cmd == "list":
        for x in _load_instances():
            print(x)
    elif args.cmd == "status":
        cmd_status()
    elif args.cmd == "prewarm":
        cmd_prewarm(args.path, args.patient_id, args.limit)


if __name__ == "__main__":
    main()
