"""Auto-discover HMIS MySQL credentials, upload roots, and AI Gateway token from an HMIS folder."""

import os
import re
from pathlib import Path
from typing import Any, Dict, Optional

import pymysql


def parse_ci4_env(env_path: Path) -> Dict[str, str]:
    values: Dict[str, str] = {}
    if not env_path.is_file():
        return values
    for raw_line in env_path.read_text(encoding="utf-8", errors="ignore").splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        k, v = line.split("=", 1)
        key = k.strip()
        val = v.strip().strip('"').strip("'").strip()
        values[key] = val
    return values


def load_hmis_instance_config(project_dir: str) -> Dict[str, Any]:
    root = Path(project_dir).resolve()
    env = parse_ci4_env(root / ".env")

    db_host = env.get("database.default.hostname") or "127.0.0.1"
    if db_host.lower() == "localhost":
        db_host = "127.0.0.1"
    db_port = int(env.get("database.default.DBPort") or "3306")
    db_name = env.get("database.default.database") or ""
    db_user = env.get("database.default.username") or "root"
    db_pass = env.get("database.default.password") or ""

    return {
        "project_dir": str(root),
        "name": root.name,
        "db_host": db_host,
        "db_port": db_port,
        "db_name": db_name,
        "db_user": db_user,
        "db_pass": db_pass,
        "env_ai_url": env.get("EATRIA_AI_GATEWAY_URL", "").strip().rstrip("/"),
        "env_bridge_token": (env.get("EATRIA_BRIDGE_TOKEN") or env.get("ABDM_BRIDGE_TOKEN") or "").strip(),
    }


def open_db(cfg: Dict[str, Any]) -> pymysql.connections.Connection:
    return pymysql.connect(
        host=cfg["db_host"],
        port=int(cfg["db_port"]),
        user=cfg["db_user"],
        password=cfg["db_pass"],
        database=cfg["db_name"],
        charset="utf8mb4",
        connect_timeout=8,
        read_timeout=20,
        write_timeout=20,
        autocommit=True,
        cursorclass=pymysql.cursors.DictCursor,
    )


def resolve_ai_gateway_credentials(conn: pymysql.connections.Connection, cfg: Dict[str, Any]) -> Dict[str, str]:
    """Read hospital_setting (preferred) or .env fallback for AI Gateway URL & ABDM Bearer Token."""
    settings: Dict[str, str] = {}
    try:
        with conn.cursor() as cur:
            cur.execute("SHOW TABLES LIKE 'hospital_setting'")
            if cur.fetchone():
                cur.execute("SELECT s_name, s_value FROM hospital_setting WHERE s_name IN ('DIAGNOSIS_AI_SERVER_URL','EATRIA_BRIDGE_TOKEN','ABDM_BRIDGE_TOKEN','DIAGNOSIS_AI_PARSE_TOKEN')")
                for row in cur.fetchall():
                    k = str(row.get("s_name") or "").strip()
                    v = str(row.get("s_value") or "").strip()
                    if k and v:
                        settings[k] = v
    except Exception:
        pass

    ai_url = settings.get("DIAGNOSIS_AI_SERVER_URL", "").rstrip("/")
    if not ai_url or "139.59.13.39" in ai_url:
        ai_url = cfg.get("env_ai_url") or "https://ai.e-atria.net"

    token = (
        settings.get("EATRIA_BRIDGE_TOKEN")
        or settings.get("ABDM_BRIDGE_TOKEN")
        or cfg.get("env_bridge_token")
        or settings.get("DIAGNOSIS_AI_PARSE_TOKEN")
        or ""
    )

    return {"ai_url": ai_url.rstrip("/"), "token": token.strip()}


def resolve_scan_file_path(project_dir: str, stored_path: str) -> Optional[Path]:
    """Resolve stored `file_upload_data.full_path` to an actual readable local file."""
    raw = (stored_path or "").strip().replace("\\", "/")
    if not raw:
        return None

    candidates = []
    p = Path(raw)
    if p.is_absolute():
        candidates.append(p)

    # Extract relative path from /uploads/...
    idx = raw.find("/uploads/")
    rel = raw[idx + 1 :] if idx != -1 else raw.lstrip("/")
    root = Path(project_dir)
    candidates.extend([
        root / "public" / rel,
        root / rel,
        root / "writable" / rel,
        root / "public" / "uploads" / Path(rel).name,
    ])

    for c in candidates:
        try:
            if c.is_file() and c.stat().st_size > 0:
                return c
        except OSError:
            continue
    return None
