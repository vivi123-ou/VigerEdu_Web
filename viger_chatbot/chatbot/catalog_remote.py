"""Dữ liệu bang + trường (file Excel) quản trị trên Admin của viger_web.

Đọc GET {CHATBOT_CATALOG_URL} (Bearer CHATBOT_KNOWLEDGE_TOKEN, If-None-Match = sha256 bản đang dùng),
cứ CHATBOT_KNOWLEDGE_TTL giây hỏi lại một lần. Có file mới => tải về data/cache/, kiểm tra, rồi mới đổi.
File lỗi / web lỗi / chưa cấu hình => giữ bản đang dùng (bản tải lần trước, hoặc file Excel đi kèm repo).
"""
from __future__ import annotations

import logging
import os
import time
from pathlib import Path
from typing import Callable

import httpx

from .data import DEFAULT_FILE, Catalog

log = logging.getLogger(__name__)

CACHE_DIR = Path(__file__).resolve().parent.parent / "data" / "cache"
REQUIRED = {"regions": ("code", "name", "name_display"), "schools": ("code", "name", "region_code", "city")}


def validate(cat: Catalog) -> Catalog:
    """Từ chối file thiếu dữ liệu để không làm hỏng chatbot đang chạy."""
    if not cat.regions or not cat.schools:
        raise ValueError("file không có bang hoặc trường nào đang dùng")
    for attr, cols in REQUIRED.items():
        missing = [c for c in cols if c not in getattr(cat, attr)[0]]
        if missing:
            raise ValueError(f"thiếu cột {', '.join(missing)}")
    return cat


class RemoteCatalog:
    def __init__(self, url: str, token: str, fallback_file: Path | str = DEFAULT_FILE, cache_dir: Path = CACHE_DIR,
                 ttl: float = 60, timeout: float = 15, clock: Callable[[], float] = time.monotonic):
        self.url, self.token, self.ttl, self.timeout, self.clock = url, token, ttl, timeout, clock
        self.cache_file = Path(cache_dir) / "catalog_web.xlsx"
        self.etag_file = Path(cache_dir) / "catalog_web.etag"
        self.source = "file"
        self.etag: str | None = None
        self._checked_at = float("-inf")
        self._catalog = self._load_cached() or Catalog.from_excel(fallback_file)

    def _load_cached(self) -> Catalog | None:
        """Bản tải từ web lần trước (để khởi động lại khi web đang lỗi vẫn dùng dữ liệu mới nhất)."""
        if not (self.cache_file.exists() and self.etag_file.exists()):
            return None
        try:
            cat = validate(Catalog.from_excel(self.cache_file))
        except Exception as e:  # noqa: BLE001 - file hỏng thì bỏ qua
            log.warning("Bản dữ liệu bang/trường đã tải trước bị lỗi (%s), dùng file đi kèm", e)
            return None
        self.etag, self.source = self.etag_file.read_text().strip(), "web"
        return cat

    def get(self) -> Catalog:
        if self.clock() - self._checked_at >= self.ttl:
            self._checked_at = self.clock()  # lỗi cũng chờ hết TTL mới thử lại
            self._refresh()
        return self._catalog

    def _refresh(self) -> None:
        headers = {"Authorization": f"Bearer {self.token}"}
        if self.etag:
            headers["If-None-Match"] = f'"{self.etag}"'
        try:
            r = httpx.get(self.url, timeout=self.timeout, headers=headers)
            if r.status_code in (304, 404):  # 304: không đổi; 404: Admin chưa tải file nào => giữ bản hiện tại
                return
            r.raise_for_status()
            etag = (r.headers.get("ETag") or "").strip('W/"')
            self.cache_file.parent.mkdir(parents=True, exist_ok=True)
            tmp = self.cache_file.with_name("catalog_web.tmp.xlsx")
            tmp.write_bytes(r.content)
            cat = validate(Catalog.from_excel(tmp))
        except Exception as e:  # noqa: BLE001 - mọi lỗi đều giữ dữ liệu cũ
            log.warning("Không cập nhật được dữ liệu bang/trường từ web (%s), giữ bản đang dùng", e)
            return
        tmp.replace(self.cache_file)
        self.etag_file.write_text(etag)
        self._catalog, self.etag, self.source = cat, etag, "web"
        log.info("Đã nạp dữ liệu mới: %d bang, %d trường", len(cat.regions), len(cat.schools))


class StaticCatalog:
    """Chưa cấu hình web: dùng file Excel cố định như trước."""
    source = "file"

    def __init__(self, path: Path | str):
        self._catalog = Catalog.from_excel(path)

    def get(self) -> Catalog:
        return self._catalog


def from_env():
    path = os.getenv("CHATBOT_DATA_FILE") or DEFAULT_FILE
    url = os.getenv("CHATBOT_CATALOG_URL", "").strip()
    token = os.getenv("CHATBOT_KNOWLEDGE_TOKEN", "").strip()
    if not (url and token):
        return StaticCatalog(path)
    return RemoteCatalog(url, token, fallback_file=path, ttl=float(os.getenv("CHATBOT_KNOWLEDGE_TTL", "60")))
