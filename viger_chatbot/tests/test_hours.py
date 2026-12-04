"""Giờ làm việc: đọc cấu hình, trong / ngoài giờ, khách xin gặp người ngoài giờ thì xin SĐT ngay."""
from datetime import datetime
from types import SimpleNamespace
from zoneinfo import ZoneInfo

import pytest
from fastapi.testclient import TestClient

import app as appmod
from chatbot import crm
from chatbot.hours import WorkHours, from_env

VN = ZoneInfo("Asia/Ho_Chi_Minh")


def at(y, mo, d, h, mi):
    return datetime(y, mo, d, h, mi, tzinfo=VN)


def test_default_hours():
    wh = WorkHours()
    assert wh.is_open(at(2026, 12, 7, 9, 0))        # thứ 2
    assert not wh.is_open(at(2026, 12, 7, 17, 30))  # đúng giờ đóng
    assert not wh.is_open(at(2026, 12, 7, 7, 59))
    assert wh.is_open(at(2026, 12, 12, 11, 0))      # thứ 7 sáng
    assert not wh.is_open(at(2026, 12, 12, 14, 0))  # thứ 7 chiều
    assert not wh.is_open(at(2026, 12, 13, 10, 0))  # chủ nhật
    # Giờ máy chủ khác múi vẫn quy về giờ Việt Nam: 02:00 UTC = 09:00 VN
    assert wh.is_open(datetime(2026, 12, 7, 2, 0, tzinfo=ZoneInfo("UTC")))


def test_lunch_break_and_always_open():
    wh = WorkHours("T2-T6 08:00-12:00; T2-T6 13:30-17:30")
    assert not wh.is_open(at(2026, 12, 8, 12, 30))
    assert wh.is_open(at(2026, 12, 8, 14, 0))
    assert WorkHours("24/7").is_open(at(2026, 12, 13, 3, 0))
    with pytest.raises(ValueError):
        WorkHours("Thứ hai 8h")


def test_bad_env_falls_back_to_default(monkeypatch):
    monkeypatch.setenv("CHATBOT_WORK_HOURS", "lung tung")
    assert from_env().spec == WorkHours().spec


def test_off_hours_handoff_asks_for_phone_without_queue(monkeypatch):
    monkeypatch.setenv("CRM_API_URL", "http://crm.test/api/v1")
    monkeypatch.setenv("CRM_API_TOKEN", "tok")
    posts = []
    monkeypatch.setattr(crm.httpx, "post", lambda url, **kw: posts.append(kw["json"]) or SimpleNamespace(status_code=201))
    monkeypatch.setattr(crm.httpx, "get", lambda url, **kw: SimpleNamespace(
        status_code=200, json=lambda: {"mode": "bot", "agent": None, "messages": []}))
    monkeypatch.setattr(appmod, "_work_hours", WorkHours("CN 00:00-00:01"))  # gần như luôn ngoài giờ

    r = TestClient(appmod.app).post("/chat", json={"message": "Cho mình gặp tư vấn viên"}).json()
    assert "ngoài giờ làm việc" in r["reply"] and "CN 0:00-0:01" in r["reply"]
    assert "needs_agent" not in posts[-1]
    assert "handoff_at" not in appmod._sessions[r["session_code"]]


def test_holidays_and_empty_schedule():
    wh = WorkHours(holidays=["2026-12-07"])
    assert not wh.is_open(at(2026, 12, 7, 9, 0))   # thứ 2 nhưng là ngày nghỉ
    assert wh.is_open(at(2026, 12, 8, 9, 0))
    empty = WorkHours("")                          # CRM tắt hết các ngày
    assert not empty.is_open(at(2026, 12, 8, 9, 0))
    assert empty.label() == "hiện chưa có lịch trực chat"


def test_hours_come_from_crm_and_survive_crm_errors(monkeypatch):
    from chatbot import hours as hmod

    monkeypatch.setenv("CRM_API_URL", "http://crm.test/api/v1/")
    monkeypatch.setenv("CRM_API_TOKEN", "tok")
    monkeypatch.setenv("CHATBOT_WORK_HOURS", "24/7")
    calls = []
    reply = {"status": 200, "data": {"work_hours": "T3 09:00-10:00", "holidays": ["2026-12-08"], "timezone": "Asia/Ho_Chi_Minh"}}

    def get(url, **kw):
        calls.append((url, kw["headers"]["X-Api-Token"]))
        if reply["status"] != 200:
            raise hmod.httpx.ConnectError("down")
        return SimpleNamespace(raise_for_status=lambda: None, json=lambda: reply["data"])
    monkeypatch.setattr(hmod.httpx, "get", get)

    clock = [0.0]
    wh = from_env()
    wh.clock = lambda: clock[0]
    assert not wh.is_open(at(2026, 12, 8, 9, 30))  # T3 nhưng là ngày nghỉ trên CRM
    assert wh.is_open(at(2026, 12, 15, 9, 30))
    assert calls == [("http://crm.test/api/v1/chat-settings", "tok")]
    assert wh.source == "crm"

    wh.is_open(at(2026, 12, 15, 9, 30))
    assert len(calls) == 1                          # trong TTL không hỏi lại

    reply["status"] = 500                           # CRM lỗi => giữ giờ lấy được lần trước, không quay về 24/7
    clock[0] += 61
    assert not wh.is_open(at(2026, 12, 13, 9, 30))
    assert len(calls) == 2
