"""Gửi khách sang CRM khi khách để lại SĐT / email trong khung chat.

POST {CRM_API_URL}/leads, gói lead/2, channel "chatbot" (HOP_DONG_KET_NOI.md mục 2.1).
Tư vấn viên thấy khách trong CRM (nguồn "AI Chatbot") kèm SĐT và đoạn chat gần nhất.
"""
from __future__ import annotations

import logging
import os
import time
import uuid
from datetime import datetime

import httpx

log = logging.getLogger(__name__)

CONSENT_TEXT = ("Khách tự nhập số điện thoại / email trong khung chat AI Chatbot sau lời mời: "
                "\"Bạn để lại số điện thoại (hoặc email), tư vấn viên Viger sẽ gọi lại cho bạn\".")
MAX_NOTE = 2000
RETRY_DELAYS = (0, 2, 5)  # giây; gửi lại cùng event_id nên CRM không tạo trùng


def build_lead(contact: dict, history: list[dict], session_code: str) -> dict:
    lines = []
    for m in history[-10:]:
        who = "Khách" if m["role"] == "user" else "Bot"
        text = " ".join(str(m["content"]).split())
        lines.append(f"{who}: {text[:200]}")
    note = f"Khách để lại liên hệ qua AI Chatbot (phiên {session_code}).\nĐoạn chat gần nhất:\n" + "\n".join(lines)
    return {
        "schema_version": "lead/2",
        "event_id": str(uuid.uuid4()),
        "channel": "chatbot",
        "consent": {"agreed": True, "text": CONSENT_TEXT},
        "contact": {k: v for k, v in contact.items() if k in ("phone", "email", "full_name") and v},
        "extra_fields": {"loi_nhan": note[:MAX_NOTE]},
    }


def send_lead(payload: dict) -> bool:
    base = os.getenv("CRM_API_URL", "").rstrip("/")
    token = os.getenv("CRM_API_TOKEN", "")
    if not base or not token:
        log.warning("Chưa cấu hình CRM_API_URL / CRM_API_TOKEN: khách từ chatbot KHÔNG được gửi sang CRM")
        return False
    for delay in RETRY_DELAYS:
        time.sleep(delay)
        try:
            r = httpx.post(f"{base}/leads", json=payload, timeout=10,
                           headers={"X-Api-Token": token, "Accept": "application/json"})
        except httpx.HTTPError as e:
            log.warning("CRM không kết nối được: %s", type(e).__name__)
            continue
        if r.status_code < 300:
            return True
        # không ghi SĐT/email vào log (hợp đồng mục 1)
        log.warning("CRM /leads trả %s (event %s)", r.status_code, payload["event_id"])
        if r.status_code in (401, 403, 422):
            return False  # lỗi cấu hình / dữ liệu: gửi lại cũng vậy
    return False


# ---- Phiên chat (chat-session/2, HOP_DONG_KET_NOI mục 2.3) ----
MAX_LOG = 200        # số tin giữ để gửi CRM mỗi phiên (khác MAX_HISTORY: lịch sử đưa vào engine)
MAX_TEXT = 5000


def log_message(sess: dict, role: str, text: str) -> None:
    """Ghi một tin vào nhật ký phiên; seq tăng dần, ổn định => CRM gửi lại không trùng."""
    entries = sess.setdefault("log", [])
    seq = (entries[-1]["seq"] if entries else 0) + 1
    entries.append({"seq": seq, "role": role, "text": str(text)[:MAX_TEXT],
                    "at": datetime.now().astimezone().isoformat(timespec="seconds")})
    del entries[:-MAX_LOG]


def build_chat_session(sess: dict, session_code: str) -> dict | None:
    """Gói các tin chưa gửi (seq > sess['synced']); không có gì mới => None."""
    synced = sess.get("synced", 0)
    messages = [m for m in sess.get("log", []) if m["seq"] > synced]
    if not messages:
        return None
    payload = {
        "schema_version": "chat-session/2",
        "event_id": str(uuid.uuid4()),
        "channel": "chatbot",
        "session_code": session_code,
        "started_at": sess.get("log", messages)[0]["at"],
        "messages": messages,
    }
    if "needs_agent" in sess:  # khách xin gặp người thật (True) / hết chờ (False); gửi xong thì bỏ
        payload["needs_agent"] = sess["needs_agent"]
    contact = {k: v for k, v in sess.get("contact", {}).items() if k in ("phone", "email") and v}
    if contact:
        payload["contact"] = contact
    return payload


def send_chat_session(sess: dict, session_code: str) -> bool:
    """Gửi tin mới của phiên sang CRM (chạy nền). Lỗi => giữ lại, lần sau gửi kèm."""
    base = os.getenv("CRM_API_URL", "").rstrip("/")
    token = os.getenv("CRM_API_TOKEN", "")
    payload = build_chat_session(sess, session_code)
    if not base or not token or payload is None:
        return False
    try:
        r = httpx.post(f"{base}/chat-sessions", json=payload, timeout=10,
                       headers={"X-Api-Token": token, "Accept": "application/json"})
    except httpx.HTTPError as e:
        log.warning("CRM không nhận được phiên chat: %s", type(e).__name__)
        return False
    if r.status_code >= 300:
        # không ghi nội dung chat / SĐT vào log
        log.warning("CRM /chat-sessions trả %s (phiên %s)", r.status_code, session_code)
        return False
    sess["synced"] = max(sess.get("synced", 0), payload["messages"][-1]["seq"])
    if sess.get("needs_agent") == payload.get("needs_agent", object()):
        sess.pop("needs_agent", None)
    return True


def enabled() -> bool:
    return bool(os.getenv("CRM_API_URL") and os.getenv("CRM_API_TOKEN"))


# ---- Tư vấn viên tiếp quản (GET /chat-sessions/{code}/agent) ----
def fetch_agent(session_code: str, after_id: int = 0) -> dict | None:
    """Phiên đang do bot hay tư vấn viên trả lời + tin tư vấn viên mới (id > after_id).
    Trả {mode, agent, messages:[{id,text,at}]}; chưa cấu hình / CRM lỗi => None (coi như bot)."""
    base = os.getenv("CRM_API_URL", "").rstrip("/")
    token = os.getenv("CRM_API_TOKEN", "")
    if not base or not token:
        return None
    try:
        r = httpx.get(f"{base}/chat-sessions/{session_code}/agent", params={"after_id": after_id}, timeout=3,
                      headers={"X-Api-Token": token, "Accept": "application/json"})
        if r.status_code != 200:
            log.warning("CRM /chat-sessions/../agent trả %s (phiên %s)", r.status_code, session_code)
            return None
        data = r.json()
    except (httpx.HTTPError, ValueError) as e:
        log.warning("CRM không trả được trạng thái tiếp quản: %s", type(e).__name__)
        return None
    return {"mode": "agent" if data.get("mode") == "agent" else "bot", "agent": data.get("agent"),
            "messages": [m for m in data.get("messages", []) if isinstance(m, dict) and "id" in m and "text" in m]}
