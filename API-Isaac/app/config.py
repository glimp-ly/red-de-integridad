"""Configuración central de la aplicación."""

from __future__ import annotations

import os
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent.parent
STATIC_DIR = BASE_DIR / "static"
DATA_DIR = BASE_DIR / "data"
UBIGEO_FILE = DATA_DIR / "ubigeo.csv"

SEACE_BASE_URL = os.getenv(
    "SEACE_BASE_URL",
    "https://prod2.seace.gob.pe/seacebus-uiwd-pub/buscadorPublico/buscadorPublico.xhtml",
)
SEACE_USER_AGENT = os.getenv(
    "SEACE_USER_AGENT",
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/124.0 Safari/537.36",
)

REQUEST_TIMEOUT = float(os.getenv("SEACE_TIMEOUT", "60"))
CACHE_TTL = int(os.getenv("SEACE_CACHE_TTL", "300"))
MAX_PAGES = int(os.getenv("SEACE_MAX_PAGES", "50"))
