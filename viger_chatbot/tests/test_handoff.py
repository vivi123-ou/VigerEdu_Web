"""Khách xin gặp người thật: báo CRM (needs_agent), chờ quá lâu thì bot xin SĐT (giả lập CRM)."""
from types import SimpleNamespace

from fastapi.testclient import TestClient

import app as appmod
from chatbot import crm
from chatbot.hours import WorkHours


def fake_crm(monkeypatch, mode="bot"):
    monkeypatch.setenv("CRM_API_URL", "http://crm.test/api/v1")
    monkeypatch.setenv("CRM_API_TOKEN", "tok")
    monkeypatch.setattr(appmod, "AGENT_CACHE", 0)
    monkeypatch.setattr(appmod, "_work_hours", WorkHours("24/7"))
    state = {"mode": mode, "posts": []}

    def get(url, params=None, **kw):
        return SimpleNamespace(status_code=200, json=lambda: {"mode": state["mode"], "agent": None, "messages": []})

    def post(url, **kw):
        state["posts"].append(kw["json"])
        return SimpleNamespace(status_code=201)
    monkeypatch.setattr(crm.httpx, "get", get)
    monkeypatch.setattr(crm.httpx, "post", post)
    return state


def test_asking_for_human_flags_session_then_times_out(monkeypatch):
    state = fake_crm(monkeypatch)
    client = TestClient(appmod.app)

    r = client.post("/chat", json={"message": "Cho mình gặp tư vấn viên"}).json()
    code = r["session_code"]
    assert r["reply"] == appmod.HANDOFF_TEXT
    assert state["posts"][-1]["needs_agent"] is True
    assert "needs_agent" not in appmod._sessions[code]  # đã gửi thì bỏ cờ

    # Chưa quá thời gian chờ: không có câu bot
    assert client.get("/chat/updates", params={"session_code": code}).json()["bot"] == []

    # Quá thời gian chờ: bot xin SĐT, báo CRM bỏ khỏi hàng chờ, chỉ nói 1 lần
    appmod._sessions[code]["handoff_at"] -= appmod.HANDOFF_WAIT + 1
    up = client.get("/chat/updates", params={"session_code": code}).json()
    assert up["bot"] == [appmod.TIMEOUT_TEXT]
    assert state["posts"][-1]["needs_agent"] is False
    assert state["posts"][-1]["messages"][-1]["text"] == appmod.TIMEOUT_TEXT
    assert client.get("/chat/updates", params={"session_code": code}).json()["bot"] == []


def test_agent_taking_over_cancels_timeout(monkeypatch):
    state = fake_crm(monkeypatch)
    client = TestClient(appmod.app)
    code = client.post("/chat", json={"message": "muốn nói chuyện với người thật"}).json()["session_code"]

    state["mode"] = "agent"
    appmod._sessions[code]["handoff_at"] -= appmod.HANDOFF_WAIT + 1
    up = client.get("/chat/updates", params={"session_code": code}).json()
    assert up["mode"] == "agent" and up["bot"] == []
    assert "handoff_at" not in appmod._sessions[code]


def test_without_crm_bot_answers_normally(monkeypatch):
    monkeypatch.delenv("CRM_API_URL", raising=False)
    r = TestClient(appmod.app).post("/chat", json={"message": "Cho mình gặp tư vấn viên"}).json()
    assert r["reply"] != appmod.HANDOFF_TEXT
