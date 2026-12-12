"""API chatbot: POST /chat, GET /chat/updates, GET /health.  Chạy: uvicorn app:app --port 8100"""
from __future__ import annotations

import os
import re
import secrets
import time
from datetime import date
from collections import defaultdict, deque

from dotenv import load_dotenv
from fastapi import BackgroundTasks, FastAPI, HTTPException, Request
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field

load_dotenv()

from chatbot import crm  # noqa: E402
from chatbot.catalog_remote import from_env as catalog_from_env  # noqa: E402
from chatbot.data import norm  # noqa: E402
from chatbot.engine import make_engine  # noqa: E402
from chatbot.hours import from_env as hours_from_env  # noqa: E402
from chatbot.rules import EMAIL_RE, PHONE_RE, FALLBACK, DEFAULT_SUGGESTIONS, Reply  # noqa: E402

app = FastAPI(title="Viger Chatbot", docs_url=None, redoc_url=None)
app.add_middleware(
    CORSMiddleware,
    allow_origins=[o.strip() for o in os.getenv("CHATBOT_ALLOWED_ORIGINS", "").split(",") if o.strip()],
    allow_methods=["POST", "GET"],
    allow_headers=["Content-Type"],
)

MAX_HISTORY = 20            # số tin giữ lại mỗi phiên
SESSION_TTL = 2 * 3600      # giây
RATE_PER_MIN = int(os.getenv("CHATBOT_RATE_PER_MIN", "20"))
POLL_PER_MIN = 40           # khung chat hỏi tin tư vấn viên ~4 giây/lần khi đang mở
AGENT_CACHE = 3             # giây: giữ trạng thái tiếp quản để không hỏi CRM dồn dập
# Trần số lượt gọi AI trả phí mỗi ngày (cả trang). Hết lượt => trả lời mẫu, không gọi AI. 0 = không giới hạn.
# Nên đặt thêm hạn mức chi tiêu ở trang quản lý của nhà cung cấp AI làm lớp chặn cuối.
AI_DAILY_LIMIT = int(os.getenv("CHATBOT_AI_DAILY_LIMIT", "1500"))
AI_LIMIT_TEXT = ("Hôm nay trợ lý đang quá tải. Bạn để lại **số điện thoại** hoặc email, "
                 "tư vấn viên Viger sẽ liên hệ lại sớm nhất nhé.")
# Proxy đứng trước chatbot (Nginx, cloudflared trên cùng máy). Chỉ tin header IP khách khi request đến từ đây.
TRUSTED_PROXIES = {p.strip() for p in os.getenv("CHATBOT_TRUSTED_PROXIES", "127.0.0.1,::1").split(",") if p.strip()}
HANDOFF_WAIT = 180          # giây: khách xin gặp người thật mà chưa ai nhận => bot xin SĐT để gọi lại

# Khách xin gặp người thật (so trên câu đã bỏ dấu, chữ thường)
HANDOFF_RE = re.compile(
    r"(?<![a-z])(?:(?:gap|noi chuyen|chat|nhan tin|ket noi|can|muon)(?: voi| truc tiep voi)? "
    r"(?:tu van vien|nhan vien tu van|nguoi that|nguoi tu van|tvv)"
    r"|nguoi that|tu van truc tiep|tu van vien oi)(?![a-z])")
HANDOFF_TEXT = ("Mình đã báo tư vấn viên Viger, bạn chờ một chút nhé. Tư vấn viên sẽ vào trò chuyện ngay tại đây.\n"
                "Trong lúc chờ, bạn cứ nhắn câu hỏi, tư vấn viên sẽ đọc được.")
TIMEOUT_TEXT = ("Hiện tư vấn viên đang bận, chưa vào trò chuyện được. Bạn để lại **số điện thoại**, "
                "tư vấn viên Viger sẽ gọi lại cho bạn sớm nhất nhé.")
OFF_HOURS_TEXT = ("Hiện đang ngoài giờ làm việc của tư vấn viên Viger ({hours}). Bạn để lại **số điện thoại**, "
                  "tư vấn viên sẽ gọi lại cho bạn ngay trong giờ làm việc tiếp theo nhé. Trong lúc đó mình vẫn trả lời "
                  "được các câu hỏi về trường, học phí, visa…")
OFF_HOURS_TEXT_HAS_PHONE = ("Hiện đang ngoài giờ làm việc của tư vấn viên Viger ({hours}). Tư vấn viên sẽ gọi lại "
                            "theo số bạn đã để lại trong giờ làm việc tiếp theo nhé.")
TIMEOUT_TEXT_HAS_PHONE ="Hiện tư vấn viên đang bận. Tư vấn viên Viger sẽ gọi lại cho bạn theo số bạn đã để lại sớm nhất nhé."

_sessions: dict[str, dict] = {}
_hits: dict[str, deque] = defaultdict(deque)
_poll_hits: dict[str, deque] = defaultdict(deque)
_ai_usage = {"day": "", "count": 0}
_engine = None
_catalog_source = None


_work_hours = None


def work_hours():
    global _work_hours
    if _work_hours is None:
        _work_hours = hours_from_env()
    return _work_hours


def catalog_source():
    global _catalog_source
    if _catalog_source is None:
        _catalog_source = catalog_from_env()
    return _catalog_source


def engine():
    """Dựng lại engine khi Admin tải lên file dữ liệu bang/trường mới."""
    global _engine
    cat = catalog_source().get()
    if _engine is None or _engine.catalog is not cat:
        _engine = make_engine(cat)
    return _engine


class ChatIn(BaseModel):
    message: str = Field(min_length=1, max_length=1000)
    session_code: str | None = Field(default=None, max_length=64)


class ChatOut(BaseModel):
    reply: str
    suggestions: list[str] = []
    session_code: str
    mode: str = "bot"               # "agent": tư vấn viên đang trả lời, reply rỗng, chờ tin qua /chat/updates
    agent: str | None = None


def _rate_limited(ip: str, hits: dict[str, deque] | None = None, limit: int | None = None) -> bool:
    now, q = time.time(), (_hits if hits is None else hits)[ip]
    while q and q[0] < now - 60:
        q.popleft()
    q.append(now)
    return len(q) > (RATE_PER_MIN if limit is None else limit)


def _client_ip(request) -> str:
    """IP thật của khách. Sau Cloudflare/Nginx, request.client.host là IP proxy (mọi khách giống nhau),
    nên đọc CF-Connecting-IP / X-Forwarded-For, nhưng chỉ khi request đến từ proxy tin cậy (tránh giả IP)."""
    host = request.client.host if request.client else "?"
    if host not in TRUSTED_PROXIES:
        return host
    cf = (request.headers.get("cf-connecting-ip") or "").strip()
    if cf:
        return cf
    fwd = (request.headers.get("x-forwarded-for") or "").split(",")[0].strip()
    return fwd or host


def _today() -> str:
    return date.today().isoformat()


def _ai_quota_left() -> bool:
    """Còn lượt gọi AI hôm nay không; còn thì trừ 1 lượt."""
    if AI_DAILY_LIMIT <= 0:
        return True
    day = _today()
    if _ai_usage["day"] != day:
        _ai_usage.update(day=day, count=0)
    if _ai_usage["count"] >= AI_DAILY_LIMIT:
        return False
    _ai_usage["count"] += 1
    return True


def _agent_state(code: str, sess: dict) -> dict:
    """Trạng thái tiếp quản của phiên (đệm AGENT_CACHE giây). Tin tư vấn viên mới được nối vào sess["agent_msgs"]
    và vào lịch sử để bot hiểu ngữ cảnh khi được trả lại."""
    st = sess.setdefault("agent", {"mode": "bot", "name": None, "checked": 0.0})
    if time.time() - st["checked"] < AGENT_CACHE:
        return st
    st["checked"] = time.time()
    msgs = sess.setdefault("agent_msgs", [])
    data = crm.fetch_agent(code, msgs[-1]["id"] if msgs else 0)
    if data is None:
        return st  # CRM lỗi: giữ trạng thái cũ
    st["mode"], st["name"] = data["mode"], data["agent"]
    if st["mode"] == "agent":
        sess.pop("handoff_at", None)  # đã có người nhận
    for m in data["messages"]:
        if not msgs or m["id"] > msgs[-1]["id"]:
            msgs.append({"id": m["id"], "text": str(m["text"]), "at": m.get("at")})
            sess["history"].append({"role": "assistant", "content": str(m["text"])})
    del msgs[:-50]
    return st


def _session(code: str | None) -> tuple[str, dict]:
    now = time.time()
    for k in [k for k, s in _sessions.items() if now - s["updated"] > SESSION_TTL]:
        _sessions.pop(k, None)
    if not code or code not in _sessions or not re.fullmatch(r"[A-Za-z0-9_-]+", code):
        code = "CB" + secrets.token_hex(8)
        _sessions[code] = {"history": [], "contact": {}, "updated": now}
    _sessions[code]["updated"] = now
    return code, _sessions[code]


@app.get("/health")
def health():
    eng = engine()
    cat = eng.catalog
    remote = getattr(eng, "_remote", None)
    return {"ok": True, "mode": type(eng).__name__, "regions": len(cat.regions), "schools": len(cat.schools),
            # nguồn dữ liệu bang/trường: "web" = file tải lên Admin (CHATBOT_CATALOG_URL), "file" = Excel đi kèm
            "catalog": catalog_source().source,
            # nguồn tri thức: "web" = Admin của viger_web (CHATBOT_KNOWLEDGE_URL), "file" = data/faq.json
            "knowledge": "web" if remote else "file", "faq_items": len(getattr(eng, "faq", []) or [])}


@app.post("/chat", response_model=ChatOut)
def chat(body: ChatIn, request: Request, background: BackgroundTasks):
    ip = _client_ip(request)
    if _rate_limited(ip):
        raise HTTPException(429, "Bạn gửi quá nhanh, thử lại sau ít phút.")

    code, sess = _session(body.session_code)
    text = body.message.strip()
    new_contact = False
    if m := PHONE_RE.search(text):
        phone = re.sub(r"[\s.-]", "", m.group())
        new_contact |= sess["contact"].get("phone") != phone
        sess["contact"]["phone"] = phone
    if m := EMAIL_RE.search(text):
        new_contact |= sess["contact"].get("email") != m.group()
        sess["contact"]["email"] = m.group()

    sess["history"].append({"role": "user", "content": text})
    crm.log_message(sess, "user", text)

    # Tư vấn viên đang tiếp quản: bot im lặng, chuyển tin của khách sang CRM ngay
    if sess.get("log") and len(sess["log"]) > 1 and (st := _agent_state(code, sess))["mode"] == "agent":
        if new_contact:
            background.add_task(crm.send_lead, crm.build_lead(sess["contact"], sess["history"], code))
        background.add_task(crm.send_chat_session, sess, code)
        sess["history"] = sess["history"][-MAX_HISTORY:]
        return ChatOut(reply="", suggestions=[], session_code=code, mode="agent", agent=st["name"])

    # Khách xin gặp người thật: báo CRM (hàng chờ + ô báo cho nhân viên), bot trả lời chờ
    # Ngoài giờ làm việc: không đưa vào hàng chờ, xin SĐT ngay
    if crm.enabled() and HANDOFF_RE.search(norm(text)):
        hours = work_hours()
        if hours.is_open():
            if not sess.get("handoff_at"):
                sess["handoff_at"], sess["needs_agent"] = time.time(), True
            reply = HANDOFF_TEXT
        else:
            reply = (OFF_HOURS_TEXT_HAS_PHONE if sess["contact"].get("phone") else OFF_HOURS_TEXT).format(hours=hours.label())
        sess["history"].append({"role": "assistant", "content": reply})
        sess["history"] = sess["history"][-MAX_HISTORY:]
        crm.log_message(sess, "assistant", reply)
        if new_contact:
            background.add_task(crm.send_lead, crm.build_lead(sess["contact"], sess["history"], code))
        background.add_task(crm.send_chat_session, sess, code)
        return ChatOut(reply=reply, suggestions=[], session_code=code)

    sess["history"] = sess["history"][-MAX_HISTORY:]
    while sess["history"] and sess["history"][0]["role"] != "user":
        sess["history"].pop(0)
    try:
        eng = engine()
        if getattr(eng, "billable", False) and not _ai_quota_left():
            result = Reply(AI_LIMIT_TEXT, [], "limit")
        else:
            result = eng.reply(sess["history"])
    except Exception:
        result = Reply(FALLBACK, DEFAULT_SUGGESTIONS, "error")
    reply = result.text
    sess["history"].append({"role": "assistant", "content": reply})
    crm.log_message(sess, "assistant", reply)

    # Khách vừa để lại SĐT / email mới -> gửi sang CRM kèm đoạn chat để tư vấn viên gọi lại
    if new_contact:
        background.add_task(crm.send_lead, crm.build_lead(sess["contact"], sess["history"], code))
    # Lưu toàn bộ phiên chat vào CRM (trang "Hội thoại chatbot"); gửi sau lead để CRM gắn được vào hồ sơ
    background.add_task(crm.send_chat_session, sess, code)
    return ChatOut(reply=reply, suggestions=result.suggestions, session_code=code)


class UpdatesOut(BaseModel):
    mode: str = "bot"
    agent: str | None = None
    messages: list[dict] = []
    bot: list[str] = []             # câu bot tự nói (hết chờ tư vấn viên), khung chat hiện 1 lần


def _handoff_timeout(code: str, sess: dict, background: BackgroundTasks) -> list[str]:
    """Khách chờ quá HANDOFF_WAIT mà chưa ai nhận: bot xin SĐT, báo CRM bỏ khỏi hàng chờ."""
    started = sess.get("handoff_at")
    if not started or time.time() - started < HANDOFF_WAIT:
        return []
    sess.pop("handoff_at", None)
    sess["needs_agent"] = False
    text = TIMEOUT_TEXT_HAS_PHONE if sess["contact"].get("phone") else TIMEOUT_TEXT
    sess["history"].append({"role": "assistant", "content": text})
    crm.log_message(sess, "assistant", text)
    background.add_task(crm.send_chat_session, sess, code)
    return [text]


@app.get("/chat/updates", response_model=UpdatesOut)
def chat_updates(request: Request, background: BackgroundTasks, session_code: str = "", after_id: int = 0):
    """Khung chat hỏi vài giây một lần: phiên có đang do tư vấn viên trả lời không, có tin mới không."""
    ip = _client_ip(request)
    if _rate_limited(ip, _poll_hits, POLL_PER_MIN):
        raise HTTPException(429, "Hỏi quá nhanh.")
    sess = _sessions.get(session_code)
    if sess is None:
        return UpdatesOut()
    st = _agent_state(session_code, sess)
    msgs = [m for m in sess.get("agent_msgs", []) if m["id"] > after_id]
    bot = _handoff_timeout(session_code, sess, background) if st["mode"] == "bot" else []
    return UpdatesOut(mode=st["mode"], agent=st["name"], messages=msgs, bot=bot)
