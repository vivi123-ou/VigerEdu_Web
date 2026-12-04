"""Gửi phiên chat sang CRM (chat-session/2), giả lập HTTP."""
from types import SimpleNamespace

import httpx
from fastapi.testclient import TestClient

from chatbot import crm


def setup_env(monkeypatch, status=201, sent=None):
    monkeypatch.setenv("CRM_API_URL", "http://crm.test/api/v1/")
    monkeypatch.setenv("CRM_API_TOKEN", "tok")
    sent = [] if sent is None else sent

    def post(url, **kw):
        sent.append((url, kw))
        if isinstance(status, Exception):
            raise status
        return SimpleNamespace(status_code=status)
    monkeypatch.setattr(crm.httpx, "post", post)
    return sent


def test_only_unsent_messages_are_sent_and_seq_is_stable(monkeypatch):
    sent = setup_env(monkeypatch)
    sess = {"contact": {"phone": "0912345678"}}
    crm.log_message(sess, "user", "Học phí?")
    crm.log_message(sess, "assistant", "Miễn phí.")
    assert crm.send_chat_session(sess, "CB1") is True
    url, kw = sent[0]
    assert url == "http://crm.test/api/v1/chat-sessions"
    assert kw["headers"]["X-Api-Token"] == "tok"
    body = kw["json"]
    assert body["schema_version"] == "chat-session/2" and body["channel"] == "chatbot"
    assert [m["seq"] for m in body["messages"]] == [1, 2]
    assert body["contact"] == {"phone": "0912345678"}

    crm.log_message(sess, "user", "Berlin?")
    crm.send_chat_session(sess, "CB1")
    assert [m["seq"] for m in sent[1][1]["json"]["messages"]] == [3]
    assert crm.send_chat_session(sess, "CB1") is False  # không có gì mới => không gọi
    assert len(sent) == 2


def test_failed_send_is_retried_with_next_turn(monkeypatch):
    sess = {}
    crm.log_message(sess, "user", "a")
    setup_env(monkeypatch, status=httpx.ConnectError("down"))
    assert crm.send_chat_session(sess, "CB1") is False
    setup_env(monkeypatch, status=500)
    assert crm.send_chat_session(sess, "CB1") is False
    crm.log_message(sess, "assistant", "b")
    sent = setup_env(monkeypatch)
    assert crm.send_chat_session(sess, "CB1") is True
    assert [m["seq"] for m in sent[0][1]["json"]["messages"]] == [1, 2]


def test_not_configured_does_nothing(monkeypatch):
    monkeypatch.delenv("CRM_API_URL", raising=False)
    sess = {}
    crm.log_message(sess, "user", "a")
    assert crm.send_chat_session(sess, "CB1") is False


def test_chat_endpoint_sends_session_in_background(monkeypatch):
    import app
    sent = setup_env(monkeypatch)
    client = TestClient(app.app)
    r = client.post("/chat", json={"message": "Học phí ở Đức bao nhiêu?"})
    assert r.status_code == 200
    calls = [kw["json"] for url, kw in sent if url.endswith("/chat-sessions")]
    assert calls and calls[0]["session_code"] == r.json()["session_code"]
    assert [m["role"] for m in calls[0]["messages"]] == ["user", "assistant"]
