"""Tri thức (câu hỏi thường gặp) quản trị trên Admin của viger_web.

Đọc GET {CHATBOT_KNOWLEDGE_URL} (Bearer CHATBOT_KNOWLEDGE_TOKEN), giữ trong bộ nhớ CHATBOT_KNOWLEDGE_TTL giây
rồi đọc lại, nên sửa trên Admin là chatbot dùng ngay, không cần khởi động lại.
Web lỗi / chưa cấu hình => dùng bản đọc được gần nhất, chưa có thì dùng data/faq.json.
"""
from __future__ import annotations

import logging
import re
import os
import time
from typing import Callable

import httpx

from .data import norm

log = logging.getLogger(__name__)


def clean(text) -> str:
    """Chuẩn hóa giống câu hỏi của khách (rules.reply): bỏ dấu, chữ thường, bỏ dấu câu, gộp khoảng trắng."""
    s = re.sub(r"[^\w\s@.+-]", " ", norm(text))
    s = re.sub(r"[.?!,;:]+(\s|$)", r"\1", s)  # dấu chấm / hỏi ở cuối từ
    return re.sub(r"\s+", " ", s).strip()


def prepare(items: list[dict]) -> list[dict]:
    """Thêm _kw (từ khóa đã chuẩn hóa) cho mỗi mục; bỏ mục thiếu câu trả lời.
    Câu hỏi tiêu biểu (title, nếu có) cũng là một từ khóa: khách hỏi đúng câu đó là khớp."""
    out = []
    for it in items:
        if not isinstance(it, dict) or not it.get("answer"):
            continue
        it = dict(it)
        kws = [clean(k) for k in [*(it.get("keywords") or []), it.get("title")] if k]
        it["_kw"] = list(dict.fromkeys(k for k in kws if k))
        it["suggestions"] = list(it.get("suggestions") or [])
        out.append(it)
    return out


class RemoteKnowledge:
    def __init__(self, url: str, token: str, fallback: Callable[[], list[dict]],
                 ttl: float = 60, timeout: float = 5, clock: Callable[[], float] = time.monotonic):
        self.url, self.token, self.fallback = url, token, fallback
        self.ttl, self.timeout, self.clock = ttl, timeout, clock
        self._items: list[dict] | None = None
        self._fetched_at = float("-inf")

    def items(self) -> list[dict]:
        if self.clock() - self._fetched_at >= self.ttl:
            self._fetched_at = self.clock()  # lỗi cũng chờ hết TTL mới thử lại, tránh làm chậm mọi câu hỏi
            try:
                r = httpx.get(self.url, timeout=self.timeout, headers={
                    "Authorization": f"Bearer {self.token}", "Accept": "application/json"})
                r.raise_for_status()
                self._items = prepare(r.json().get("items", []))
            except (httpx.HTTPError, ValueError, AttributeError) as e:
                log.warning("Không đọc được tri thức chatbot từ web (%s), dùng bản trước / faq.json", e)
        return self._items if self._items is not None else self.fallback()


def from_env(fallback: Callable[[], list[dict]]) -> RemoteKnowledge | None:
    url = os.getenv("CHATBOT_KNOWLEDGE_URL", "").strip()
    token = os.getenv("CHATBOT_KNOWLEDGE_TOKEN", "").strip()
    if not (url and token):
        return None
    return RemoteKnowledge(url, token, fallback, ttl=float(os.getenv("CHATBOT_KNOWLEDGE_TTL", "60")))
