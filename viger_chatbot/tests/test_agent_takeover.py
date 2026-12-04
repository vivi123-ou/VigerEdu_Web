"""Tư vấn viên tiếp quản: bot im lặng, khung chat nhận tin tư vấn viên qua /chat/updates (giả lập CRM)."""
from types import SimpleNamespace

from fastapi.testclient import TestClient

import app as appmod
from chatbot import crm


def fake_crm(monkeypatch, state):
    monkeypatch.setenv("CRM_API_URL", "http://crm.test/api/v1")
    monkeypatch.setenv("CRM_API_TOKEN", "tok")
    monkeypatch.setattr(appmod, "AGENT_CACHE", 0)
    calls = {"get": [], "post": []}

    def get(url, params=None, **kw):
        calls["get"].append((url, params))
        msgs = [m for m in state["messages"] if m["id"] > params["after_id"]]
        return SimpleNamespace(status_code=200, json=lambda: {"mode": state["mode"], "agent": state["agent"], "messages": msgs})

    def post(url, **kw):
        calls["post"].append(kw["json"])
        return SimpleNamespace(status_code=201)
    monkeypatch.setattr(crm.httpx, "get", get)
    monkeypatch.setattr(crm.httpx, "post", post)
    return calls


def test_bot_stays_silent_while_agent_handles_session(monkeypatch):
    state = {"mode": "bot", "agent": None, "messages": []}
    calls = fake_crm(monkeypatch, state)
    client = TestClient(appmod.app)

    first = client.post("/chat", json={"message": "Học phí ở Đức?"}).json()
    code = first["session_code"]
    assert first["mode"] == "bot" and first["reply"]

    # Tư vấn viên tiếp quản và nhắn
    state.update(mode="agent", agent="Lan", messages=[{"id": 7, "text": "Chào bạn, mình là Lan.", "at": "x"}])
    up = client.get("/chat/updates", params={"session_code": code, "after_id": 0}).json()
    assert up["mode"] == "agent" and up["agent"] == "Lan"
    assert [m["id"] for m in up["messages"]] == [7]
    assert client.get("/chat/updates", params={"session_code": code, "after_id": 7}).json()["messages"] == []

    # Khách nhắn: bot không trả lời, tin vẫn sang CRM
    r = client.post("/chat", json={"message": "Cảm ơn chị", "session_code": code}).json()
    assert r == {"reply": "", "suggestions": [], "session_code": code, "mode": "agent", "agent": "Lan"}
    assert calls["post"][-1]["messages"][-1]["text"] == "Cảm ơn chị"
    assert all(m["role"] != "assistant" for m in calls["post"][-1]["messages"])

    # Trả lại cho bot
    state["mode"], state["agent"] = "bot", None
    assert client.post("/chat", json={"message": "Học phí ở Đức?", "session_code": code}).json()["reply"]


def test_updates_for_unknown_session_and_crm_down(monkeypatch):
    client = TestClient(appmod.app)
    assert client.get("/chat/updates", params={"session_code": "CBkhongco"}).json() == {"mode": "bot", "agent": None, "messages": [], "bot": []}

    monkeypatch.delenv("CRM_API_URL", raising=False)
    code = client.post("/chat", json={"message": "xin chào"}).json()["session_code"]
    r = client.post("/chat", json={"message": "Học phí?", "session_code": code}).json()
    assert r["mode"] == "bot" and r["reply"]
