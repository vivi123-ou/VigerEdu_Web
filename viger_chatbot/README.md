# viger_chatbot – AI chatbot tư vấn (Python)

Chatbot tư vấn du học Đức. Dữ liệu là 16 bang và 390 trường, lấy từ file đã chuẩn hóa
`data/DU_LIEU_16_BANG_390_TRUONG_DA_CHUAN_HOA.xlsx` (sheet `DM_KHU_VUC`, `DM_TRUONG`).
Claude chỉ trả lời dựa trên kết quả các công cụ tra cứu, không tự bịa tên trường hay số liệu.

## Quy tắc
- Không đưa file `.env`, khóa API hay token vào git. Các biến cần có ghi trong `.env.example`.
- Chatbot nối với Holland và CRM **chỉ qua API**, theo `viger_crm/docs/HOP_DONG_KET_NOI.md`:
  - đọc kết quả Holland: `GET {HOLLAND_API_URL}/results/{token}` (token `results:read`);
  - gửi khách sang CRM: khi khách nhập SĐT hoặc email trong khung chat, chatbot gửi `POST {CRM_API_URL}/leads` (gói `lead/2`, kênh `chatbot`, token `leads:write`) kèm 10 tin chat gần nhất. Tư vấn viên thấy khách trong CRM với nguồn "AI Chatbot". Mỗi SĐT hoặc email chỉ gửi một lần trong một phiên. CRM lỗi thì gửi lại 3 lần, cùng `event_id` nên không tạo trùng.

## Cài đặt và chạy
```bash
cd viger_chatbot
python -m venv .venv && .venv/Scripts/activate      # Linux: source .venv/bin/activate
pip install -r requirements.txt
cp .env.example .env                                # điền key / token nếu có
uvicorn app:app --host 127.0.0.1 --port 8100
```
Kiểm tra:
```bash
curl http://127.0.0.1:8100/health
curl -X POST http://127.0.0.1:8100/chat -H "Content-Type: application/json" \
     -d '{"message":"Trường ứng dụng công lập ở Bayern?"}'
```
Gói trả về có dạng `{"reply": "...", "session_code": "CB..."}`. Lần gửi sau gửi kèm `session_code` để giữ ngữ cảnh.

## Hai chế độ
| Chế độ | Bật bằng | Chi phí | Hành vi |
|---|---|---|---|
| **Từ khóa** (`RuleEngine`, mặc định) | `CHATBOT_ENGINE=rules` | 0đ | Nhận ra bang, thành phố, loại trường, công lập/tư thục, tên trường và câu hỏi thường gặp, rồi tra dữ liệu thật. Câu không hiểu thì mời khách để lại số điện thoại |
| Claude (`ClaudeEngine`) | `CHATBOT_ENGINE=claude` và `ANTHROPIC_API_KEY` | Tính theo lượt hỏi | Claude gọi các công cụ `tim_truong`, `thong_tin_bang`, `chi_tiet_truong`, `ket_qua_holland` |

`GET /health` cho biết đang chạy chế độ nào (`mode`).

## Câu hỏi thường gặp (FAQ)
Nội dung nằm trong `data/faq.json`. Mỗi mục gồm:
- `keywords`: từ khóa viết không dấu, chữ thường;
- `answer`: câu trả lời;
- `suggestions`: các nút gợi ý hiện kèm câu trả lời.

Nội dung hiện tại là **bản mẫu**, cần tư vấn viên duyệt lại (học phí, visa, tài khoản phong tỏa…). Sửa xong thì khởi động lại chatbot.

### Quản trị tri thức trên Admin (khuyên dùng)
Quản trị viên sửa câu hỏi thường gặp ở **Admin viger_web > Chatbot AI > Tri thức Chatbot** (thêm / sửa / tắt từng mục, từ khóa, câu trả lời, nút gợi ý).
Chatbot đọc qua `GET {CHATBOT_KNOWLEDGE_URL}` với `Authorization: Bearer {CHATBOT_KNOWLEDGE_TOKEN}` (web giữ bản băm SHA-256 ở `CHATBOT_KNOWLEDGE_TOKEN_HASH`),
đọc lại sau mỗi `CHATBOT_KNOWLEDGE_TTL` giây (mặc định 60) nên **không cần khởi động lại**.
Web lỗi thì dùng bản đọc được gần nhất; chưa đọc được lần nào thì dùng `data/faq.json`. `GET /health` cho biết nguồn đang dùng (`knowledge`: `web` / `file`).
Lưu ý: chế độ Claude (`CHATBOT_ENGINE=claude`) chưa dùng tri thức này.

API `/chat` trả về thêm `suggestions` để web hiện thành nút bấm.

## Lưu phiên chat vào CRM
Sau mỗi lượt hỏi – đáp, chatbot gửi nền các tin mới sang `POST {CRM_API_URL}/chat-sessions` (gói `chat-session/2`, token kênh chatbot cần scope `chat:write`):

```json
{ "schema_version": "chat-session/2", "event_id": "uuid", "channel": "chatbot", "session_code": "CB…",
  "started_at": "2026-12-04T09:00:00+07:00", "contact": { "phone": "0912345678" },
  "messages": [ { "seq": 1, "role": "user", "text": "Học phí ở Đức?", "at": "2026-12-04T09:00:05+07:00" } ] }
```

- `seq` tăng dần trong phiên; CRM bỏ qua seq đã có nên gửi lại không trùng. Gửi lỗi thì tin được gửi kèm ở lượt sau.
- CRM gắn phiên vào hồ sơ khách theo SĐT / email (cả khi hồ sơ được tạo sau), không tự tạo khách từ phiên chat.
- Nhân viên xem ở **CRM > Hội thoại chatbot** và khối "Hội thoại chatbot" trong hồ sơ khách.
- Phiên chat vẫn giữ trong bộ nhớ, tối đa 200 tin / phiên để gửi CRM; khởi động lại thì tin chưa gửi được sẽ mất.

## Tư vấn viên tiếp quản

Nhân viên CRM bấm **Tiếp quản** trên trang phiên chat => bot ngừng trả lời phiên đó, nhân viên nhắn trực tiếp.

- Chatbot hỏi CRM `GET {CRM_API_URL}/chat-sessions/{session_code}/agent?after_id=N` (cùng token, scope `chat:write`),
  đệm 3 giây mỗi phiên. Trả `{"mode": "bot"|"agent", "agent": "Lan", "messages": [{"id", "text", "at"}]}`.
- `POST /chat` khi đang ở chế độ tư vấn viên: không chạy bot, trả `{"reply": "", "mode": "agent", "agent": "Lan", ...}`;
  tin của khách vẫn gửi sang CRM như thường.
- `GET /chat/updates?session_code=...&after_id=N`: khung chat website hỏi ~4 giây/lần khi đang mở
  (giới hạn 40 lượt/phút/IP). CRM lỗi hoặc chưa cấu hình => luôn là bot.
- Tư vấn viên 15 phút không nhắn => CRM tự trả phiên về bot.
- Tin của tư vấn viên được nối vào lịch sử, để khi trả lại bot vẫn hiểu ngữ cảnh.

- **Khách xin gặp người thật** (`HANDOFF_RE`, ví dụ "gặp tư vấn viên", "người thật", "tư vấn trực tiếp"; chỉ khi đã cấu hình CRM):
  bot trả lời chờ, gửi `"needs_agent": true` kèm phiên => CRM đưa vào hàng chờ, báo nhân viên trên mọi trang.
  Quá 3 phút (`HANDOFF_WAIT`) chưa ai nhận => bot xin SĐT (trường `bot` trong `/chat/updates`), gửi `"needs_agent": false`.

- **Giờ làm việc**: sửa trên CRM → Cấu hình CRM → "Giờ tư vấn viên trực chat" (cả ngày nghỉ lễ, Tết); chatbot đọc
  `GET {CRM_API_URL}/chat-settings` mỗi 60 giây (`CHATBOT_HOURS_TTL`). CRM lỗi => giữ bản lấy được lần trước.
  Chưa nối CRM / chưa lấy được lần nào => dùng `CHATBOT_WORK_HOURS`, mặc định `T2-T6 08:00-17:30; T7 08:00-12:00`, múi giờ `CHATBOT_TIMEZONE`):
  ngoài giờ, khách xin gặp người thật => bot báo giờ làm việc và xin SĐT ngay, không đưa vào hàng chờ CRM.
  Cấu hình sai định dạng => dùng giờ mặc định (có cảnh báo trong log).

- **Nút gợi ý tìm trường / hỏi bang** ("Trường ở Berlin", "Bang Sachsen thế nào"...): đang **ẩn** vì danh sách trường được xây lại.
  Bot thử trả lời từng nút gợi ý; nút nào dẫn tới danh sách trường / thông tin bang thì bỏ (áp dụng cho cả nút trong Tri thức Admin).
  Bật lại: `CHATBOT_SCHOOL_SUGGESTIONS=1` trong `.env` rồi khởi động lại chatbot.

## Cập nhật dữ liệu bang + trường
**Cách khuyên dùng:** quản trị viên tải file Excel mới ở **Admin viger_web > Chatbot AI > Dữ liệu bang & trường**.
Web kiểm tra file (đủ sheet `DM_KHU_VUC`, `DM_TRUONG`, đủ cột, có dữ liệu) rồi mới dùng; có lịch sử để quay lại bản cũ.
Chatbot hỏi `GET {CHATBOT_CATALOG_URL}` (cùng token tri thức, gửi `If-None-Match`) sau mỗi `CHATBOT_KNOWLEDGE_TTL` giây,
có file mới thì tải về `data/cache/`, kiểm tra lại và dựng lại engine, **không cần khởi động lại**.
File lỗi / web lỗi thì giữ dữ liệu đang dùng. `GET /health` cho biết nguồn (`catalog`: `web` / `file`).

Chưa cấu hình `CHATBOT_CATALOG_URL`: thay file trong `data/` (giữ đúng tên sheet và tên cột) rồi khởi động lại dịch vụ.

## Test
```bash
python -m pytest -q
```
Test không gọi AI thật: API Claude được giả lập. `tests/test_rules.py` liệt kê các câu hỏi mẫu và ý định chatbot phải nhận ra. Khi gặp câu khách hỏi mà chatbot hiểu sai, thêm câu đó vào file này rồi sửa `chatbot/rules.py`.

## Còn mở
- Dữ liệu chưa có ngành, học phí và điều kiện đầu vào của từng trường, nên chatbot sẽ mời khách để lại số điện thoại khi được hỏi về những thông tin này.
- Phiên chat đang lưu trong bộ nhớ, nên chỉ chạy 1 tiến trình uvicorn. Muốn chạy nhiều tiến trình thì cần chuyển sang Redis.
