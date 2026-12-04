"""Giờ làm việc của tư vấn viên: ngoài giờ thì khách xin gặp người thật => bot xin SĐT ngay, không bắt chờ.

Cấu hình CHATBOT_WORK_HOURS, các khoảng cách nhau bằng ";", ví dụ:
    "T2-T6 08:00-17:30; T7 08:00-12:00"
Ngày: T2..T7, CN; một ngày ("T7") hoặc dải ngày ("T2-T6"). Một ngày có thể nhiều khoảng (nghỉ trưa):
    "T2-T6 08:00-12:00; T2-T6 13:30-17:30"
Để "24/7" => luôn trong giờ. Múi giờ: CHATBOT_TIMEZONE (mặc định Asia/Ho_Chi_Minh).

Đã cấu hình CRM (CRM_API_URL + CRM_API_TOKEN) => giờ + ngày nghỉ lấy từ trang "Cấu hình CRM"
(GET {CRM_API_URL}/chat-settings, hỏi lại mỗi CHATBOT_HOURS_TTL giây, mặc định 60). CRM lỗi => giữ bản lấy được
lần trước, chưa lấy được lần nào => dùng CHATBOT_WORK_HOURS.
"""
from __future__ import annotations

import logging
import os
import re
import time as _time
from datetime import date, datetime, time
from typing import Callable
from zoneinfo import ZoneInfo

import httpx

log = logging.getLogger(__name__)

DEFAULT = "T2-T6 08:00-17:30; T7 08:00-12:00"
DAYS = {"T2": 0, "T3": 1, "T4": 2, "T5": 3, "T6": 4, "T7": 5, "CN": 6}
DAY_LABEL = {v: k for k, v in DAYS.items()}
PART = re.compile(r"^(T[2-7]|CN)(?:\s*-\s*(T[2-7]|CN))?\s+(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$", re.I)


class WorkHours:
    def __init__(self, spec: str = DEFAULT, tz: str = "Asia/Ho_Chi_Minh", holidays: list[str] | None = None):
        self.spec = spec.strip()
        self.holidays = {date.fromisoformat(d) for d in holidays or []}
        self.tz = ZoneInfo(tz)
        self.always = self.spec.lower() == "24/7"  # chuỗi rỗng = không ngày nào trực (CRM tắt hết các ngày)
        self.slots: list[tuple[int, time, time]] = []
        if not self.always:
            for raw in filter(None, (p.strip() for p in self.spec.split(";"))):
                m = PART.match(raw)
                if not m:
                    raise ValueError(f"giờ làm việc không hợp lệ: {raw!r}")
                d1 = DAYS[m[1].upper()]
                d2 = DAYS[(m[2] or m[1]).upper()]
                start, end = time(int(m[3]), int(m[4])), time(int(m[5]), int(m[6]))
                for d in range(d1, d2 + 1):
                    self.slots.append((d, start, end))

    def is_open(self, now: datetime | None = None) -> bool:
        now = (now or datetime.now(self.tz)).astimezone(self.tz)
        if now.date() in self.holidays:
            return False
        if self.always:
            return True
        t = now.time()
        return any(d == now.weekday() and start <= t < end for d, start, end in self.slots)

    def label(self) -> str:
        """Ví dụ "T2-T6 8:00-17:30, T7 8:00-12:00" để nói với khách."""
        text = ", ".join(p.strip() for p in self.spec.split(";") if p.strip())
        if not text:
            return "hiện chưa có lịch trực chat"
        return re.sub(r"(?<![\d:])0(\d:)", r"\1", text)  # 08:00 -> 8:00


class RemoteWorkHours:
    """Giờ trực sửa trên CRM. Cùng giao diện với WorkHours (is_open, label)."""

    def __init__(self, url: str, token: str, fallback: WorkHours, ttl: float = 60,
                 clock: Callable[[], float] = _time.monotonic):
        self.url, self.token, self.ttl, self.clock = url, token, ttl, clock
        self.current = fallback
        self.source = "env"
        self._checked_at = float("-inf")

    def _get(self) -> WorkHours:
        if self.clock() - self._checked_at >= self.ttl:
            self._checked_at = self.clock()
            try:
                r = httpx.get(self.url, timeout=5, headers={"X-Api-Token": self.token, "Accept": "application/json"})
                r.raise_for_status()
                data = r.json()
                self.current = WorkHours(data.get("work_hours") or "", data.get("timezone") or "Asia/Ho_Chi_Minh",
                                         data.get("holidays") or [])
                self.source = "crm"
            except Exception as e:  # noqa: BLE001 - lỗi gì cũng giữ bản đang dùng
                log.warning("Không lấy được giờ trực từ CRM (%s), giữ bản đang dùng", type(e).__name__)
        return self.current

    def is_open(self, now: datetime | None = None) -> bool:
        return self._get().is_open(now)

    def label(self) -> str:
        return self._get().label()


def from_env():
    tz = os.getenv("CHATBOT_TIMEZONE", "Asia/Ho_Chi_Minh")
    spec = os.getenv("CHATBOT_WORK_HOURS", DEFAULT)
    try:
        local = WorkHours(spec, tz)
    except ValueError as e:
        log.warning("%s => dùng giờ mặc định %s", e, DEFAULT)
        local = WorkHours(DEFAULT, tz)
    base, token = os.getenv("CRM_API_URL", "").rstrip("/"), os.getenv("CRM_API_TOKEN", "")
    if base and token:
        return RemoteWorkHours(f"{base}/chat-settings", token, local, ttl=float(os.getenv("CHATBOT_HOURS_TTL", "60")))
    return local
