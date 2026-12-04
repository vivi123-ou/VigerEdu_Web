"""Tri thức đọc từ Admin của viger_web (giả lập HTTP, không gọi mạng thật)."""
import httpx
import pytest

from chatbot import knowledge
from chatbot.data import get_catalog
from chatbot.knowledge import RemoteKnowledge
from chatbot.rules import RuleEngine

FILE_ITEMS = [{"id": "file_item", "keywords": ["hoc phi"], "answer": "Từ file", "suggestions": [], "_kw": ["hoc phi"]}]


class Clock:
    def __init__(self):
        self.t = 0.0

    def __call__(self):
        return self.t


def fake_get(responses, calls):
    def _get(url, timeout, headers):
        calls.append(headers["Authorization"])
        r = responses.pop(0)
        if isinstance(r, Exception):
            raise r
        return httpx.Response(200, json=r, request=httpx.Request("GET", url))
    return _get


def test_reads_web_then_refreshes_after_ttl(monkeypatch):
    calls, clock = [], Clock()
    monkeypatch.setattr(knowledge.httpx, "get", fake_get([
        {"items": [{"id": "hoc_phi", "keywords": ["Học phí"], "answer": "Bản 1", "suggestions": ["A"]}]},
        {"items": [{"id": "hoc_phi", "keywords": ["hoc phi"], "answer": "Bản 2"}]},
    ], calls))
    src = RemoteKnowledge("http://web/api", "tok", lambda: FILE_ITEMS, ttl=60, clock=clock)

    assert src.items()[0]["answer"] == "Bản 1"
    assert src.items()[0]["_kw"] == ["hoc phi"]          # từ khóa có dấu vẫn so khớp được
    assert calls == ["Bearer tok"]

    clock.t = 30
    assert src.items()[0]["answer"] == "Bản 1"           # chưa hết TTL: không gọi lại
    clock.t = 61
    assert src.items()[0]["answer"] == "Bản 2"
    assert src.items()[0]["suggestions"] == []
    assert len(calls) == 2


def test_falls_back_to_last_good_then_file(monkeypatch):
    calls, clock = [], Clock()
    monkeypatch.setattr(knowledge.httpx, "get", fake_get([
        httpx.ConnectError("down"),
        {"items": [{"id": "x", "keywords": ["x"], "answer": "Từ web"}]},
        httpx.ConnectError("down"),
    ], calls))
    src = RemoteKnowledge("http://web/api", "tok", lambda: FILE_ITEMS, ttl=10, clock=clock)

    assert src.items() == FILE_ITEMS                      # web lỗi ngay từ đầu => faq.json
    clock.t = 11
    assert src.items()[0]["answer"] == "Từ web"
    clock.t = 22
    assert src.items()[0]["answer"] == "Từ web"           # web lỗi sau đó => giữ bản gần nhất


def test_engine_answers_with_admin_knowledge(monkeypatch):
    monkeypatch.setenv("CHATBOT_KNOWLEDGE_URL", "http://web/api")
    monkeypatch.setenv("CHATBOT_KNOWLEDGE_TOKEN", "tok")
    monkeypatch.setattr(knowledge.httpx, "get", fake_get([
        {"items": [{"id": "hoc_bong", "keywords": ["hoc bong", "daad"], "answer": "Học bổng DAAD...",
                    "suggestions": ["Học phí ở Đức"]}]},
    ], []))
    eng = RuleEngine(get_catalog())

    r = eng.reply([{"role": "user", "content": "Có học bổng DAAD không?"}])
    assert r.intent == "faq:hoc_bong"
    assert r.text == "Học bổng DAAD..."
    assert r.suggestions == ["Học phí ở Đức"]


def test_without_config_uses_faq_file(monkeypatch):
    monkeypatch.delenv("CHATBOT_KNOWLEDGE_URL", raising=False)
    monkeypatch.delenv("CHATBOT_KNOWLEDGE_TOKEN", raising=False)
    eng = RuleEngine(get_catalog())
    assert eng._remote is None
    assert any(it["id"] == "hoc_phi" for it in eng.faq)
