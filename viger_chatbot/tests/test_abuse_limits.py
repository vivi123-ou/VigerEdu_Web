"""Chống lạm dụng: rate limit theo IP thật của khách (sau proxy) và trần lượt gọi AI mỗi ngày."""
import os

os.environ["CHATBOT_ENGINE"] = "rules"
os.environ["CRM_API_TOKEN"] = ""

from types import SimpleNamespace

import pytest
from fastapi.testclient import TestClient

import app as appmod
from chatbot.rules import Reply


@pytest.fixture(autouse=True)
def _reset(monkeypatch):
    appmod._hits.clear()
    appmod._ai_usage.update(day="", count=0)
    yield
    appmod._hits.clear()


def _req(host, headers=None):
    return SimpleNamespace(client=SimpleNamespace(host=host), headers=headers or {})


def test_client_ip_from_trusted_proxy_uses_cloudflare_header():
    r = _req("127.0.0.1", {"cf-connecting-ip": "14.161.1.2", "x-forwarded-for": "9.9.9.9, 127.0.0.1"})
    assert appmod._client_ip(r) == "14.161.1.2"


def test_client_ip_from_trusted_proxy_falls_back_to_forwarded_for():
    r = _req("127.0.0.1", {"x-forwarded-for": "14.161.1.2, 172.68.1.1"})
    assert appmod._client_ip(r) == "14.161.1.2"


def test_client_ip_ignores_headers_from_untrusted_source():
    r = _req("45.12.34.56", {"cf-connecting-ip": "1.2.3.4", "x-forwarded-for": "1.2.3.4"})
    assert appmod._client_ip(r) == "45.12.34.56"


def test_rate_limit_is_per_real_client_behind_proxy(monkeypatch):
    monkeypatch.setattr(appmod, "RATE_PER_MIN", 2)
    client = TestClient(appmod.app, client=("127.0.0.1", 50000))
    a = {"cf-connecting-ip": "14.0.0.1"}
    b = {"cf-connecting-ip": "14.0.0.2"}
    assert client.post("/chat", json={"message": "xin chào"}, headers=a).status_code == 200
    assert client.post("/chat", json={"message": "xin chào"}, headers=a).status_code == 200
    assert client.post("/chat", json={"message": "xin chào"}, headers=a).status_code == 429
    # Khách khác sau cùng proxy không bị chặn lây
    assert client.post("/chat", json={"message": "xin chào"}, headers=b).status_code == 200


class _CountingAI:
    """Giả engine AI trả phí: đếm số lần thật sự gọi."""
    billable = True

    def __init__(self):
        self.calls = 0

    def reply(self, history):
        self.calls += 1
        return Reply("AI trả lời", [], "ai")


def test_daily_ai_limit_stops_paid_calls(monkeypatch):
    ai = _CountingAI()
    monkeypatch.setattr(appmod, "engine", lambda: ai)
    monkeypatch.setattr(appmod, "AI_DAILY_LIMIT", 2)
    monkeypatch.setattr(appmod, "RATE_PER_MIN", 100)
    client = TestClient(appmod.app)
    replies = [client.post("/chat", json={"message": f"câu {i}"}).json()["reply"] for i in range(3)]
    assert ai.calls == 2
    assert replies[:2] == ["AI trả lời", "AI trả lời"]
    assert replies[2] == appmod.AI_LIMIT_TEXT


def test_daily_ai_limit_resets_next_day(monkeypatch):
    ai = _CountingAI()
    monkeypatch.setattr(appmod, "engine", lambda: ai)
    monkeypatch.setattr(appmod, "AI_DAILY_LIMIT", 1)
    monkeypatch.setattr(appmod, "RATE_PER_MIN", 100)
    days = iter(["2026-12-12", "2026-12-12", "2026-12-13"])
    monkeypatch.setattr(appmod, "_today", lambda: next(days))
    client = TestClient(appmod.app)
    for i in range(3):
        client.post("/chat", json={"message": f"câu {i}"})
    assert ai.calls == 2


def test_rules_engine_is_not_counted(monkeypatch):
    monkeypatch.setattr(appmod, "AI_DAILY_LIMIT", 1)
    monkeypatch.setattr(appmod, "RATE_PER_MIN", 100)
    client = TestClient(appmod.app)
    for i in range(3):
        assert client.post("/chat", json={"message": "học phí"}).json()["reply"] != appmod.AI_LIMIT_TEXT
