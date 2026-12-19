# Hướng dẫn soạn Tri thức Chatbot

Dành cho người quản trị nội dung chatbot trên website VIGER EDU.

Chatbot **không tự hiểu nghĩa câu hỏi**. Nó dò **từ khóa** trong câu khách gõ. Câu nào không chứa từ khóa của mục nào thì bot trả lời *"Xin lỗi, mình chưa hiểu rõ câu hỏi…"*. Vì vậy bot trả lời tốt hay không phụ thuộc gần như hoàn toàn vào **cách đặt từ khóa**.

---

## 1. Vào đâu để sửa

**Admin → Chatbot AI → Tri thức Chatbot** (đường dẫn `/admin/tri-thuc-chatbot`).

- Bấm **Tạo mục tri thức** để thêm câu hỏi mới.
- Bấm vào một dòng để sửa.
- Bật hoặc tắt nhanh ở cột **Đang dùng**.

Sau khi lưu, **chờ khoảng 1 phút** rồi mới thử trên web: chatbot chỉ đọc lại tri thức mỗi phút một lần. Thử ngay sau khi lưu có thể vẫn ra câu trả lời cũ.

---

## 2. Bot chọn câu trả lời thế nào

Trước khi so, bot đổi câu khách gõ và từ khóa về **chữ thường, không dấu, bỏ dấu câu**. "Học phí ở Đức?" và "hoc phi o duc" là như nhau.

Bot thử khớp theo hai cách, cách 1 được ưu tiên:

**Cách 1: khớp nguyên cụm.** Câu khách gõ có chứa nguyên văn từ khóa, đúng thứ tự.

| Từ khóa | Khách gõ | Khớp? |
|---|---|---|
| `hoc phi` | "Học phí ở Đức bao nhiêu?" | Có |
| `hoc phi` | "phí học bao nhiêu" | Không (sai thứ tự) |

**Cách 2: khớp theo chữ, không cần đúng thứ tự.** Cách này chỉ dùng khi không mục nào khớp nguyên cụm, và chỉ áp dụng cho từ khóa có **từ 2 chữ mang nghĩa trở lên**.

- **Chữ mang nghĩa** là chữ nói lên chủ đề, như *phí, bổng, visa, lợi, ích, sao, chọn*.
- Những chữ quá phổ biến **không được tính**: *ở, là, gì, có, không, du, học, Đức, cần, nên, bao, nhiêu, đi, cho, mình…*
- Câu khách gõ phải có **đủ** các chữ mang nghĩa của từ khóa. Từ khóa có từ 3 chữ mang nghĩa trở lên thì được thiếu 1 chữ.

| Từ khóa | Chữ mang nghĩa | Khách gõ | Khớp? |
|---|---|---|---|
| `loi ich du hoc duc` | lợi, ích | "Du học Đức có **lợi ích** gì" | Có |
| `tai sao chon du hoc duc` | tại, sao, chọn | "**Tại sao** nên đi du học ở Đức" | Có (thiếu "chọn", được phép) |
| `hoc phi o duc` | phí (chỉ 1 chữ) | "du học thạc sĩ ở Đức" | Không, chỉ khớp nguyên cụm |
| `du bi` | (từ khóa 2 chữ) | "cần chuẩn **bị** gì" | Không, chỉ khớp nguyên cụm |

**Nhiều mục cùng khớp:** bot chọn mục khớp được **nhiều chữ hơn**. Ví dụ "Giới thiệu SPN" khớp `gioi thieu spn` của mục SPN, nhiều chữ hơn `gioi thieu` của mục VIGER EDU, nên bot ra mục SPN.

**Câu hỏi tiêu biểu cũng là một từ khóa.** Khách gõ đúng câu đó là khớp, không cần chép lại vào ô Từ khóa.

---

## 3. Có những câu bot không dùng tri thức

Các loại câu dưới đây đã có luồng xử lý riêng, nên **không tạo mục tri thức cho chúng**:

| Khách gõ | Bot làm gì | Sửa ở đâu |
|---|---|---|
| Có số điện thoại hoặc email | Ghi nhận để tư vấn viên gọi lại | Không cần sửa |
| Tên trường, bang, thành phố, loại trường ("trường ở Berlin", "ĐH ứng dụng ở Bayern") | Tra danh sách trường | Admin → **Dữ liệu bang & trường** (file Excel) |
| "Gặp tư vấn viên", "người thật", "tư vấn trực tiếp" | Chuyển sang tư vấn viên trên CRM | Giờ trực: CRM → **Cấu hình CRM** |

Lưu ý: câu có chữ "**học ở**", "**trường**", "**đại học**" thường bị hiểu là đang tìm trường. Ví dụ "học ở Đức mấy năm" sẽ được bot hỏi lại "Bạn muốn tìm trường ở bang nào?". Muốn bot trả lời câu như vậy bằng tri thức thì thêm từ khóa nguyên cụm, ví dụ `hoc may nam`.

---

## 4. Năm quy tắc đặt từ khóa

**1. Mỗi cách nói là một từ khóa ngắn, 2–4 chữ.**
Tốt: `hoc phi`, `tien hoc`, `ton bao nhieu`, `tuition`.
Không tốt: một từ khóa dài `hoc phi du hoc duc la bao nhieu`, vì chỉ khớp khi khách gõ gần y hệt.

**2. Mỗi mục nên có 5–10 từ khóa**, nghĩ theo cách khách thật sự hỏi, gồm cả tiếng lóng, viết tắt và tiếng Anh. Ví dụ mục "Vì sao nên du học Đức":
`vi sao`, `tai sao`, `loi ich`, `uu diem`, `co tot khong`, `nen du hoc duc`, `why germany`

**3. Từ khóa phải chứa chữ mang nghĩa.** Từ khóa chỉ toàn chữ phổ biến như `du hoc duc`, `hoc o duc`, `bao nhieu` sẽ khớp với gần như mọi câu, làm bot trả lời sai. **Không dùng một mình** các chữ: *du học, Đức, học, trường, bao nhiêu, là gì, cần gì*.

**4. Hai mục gần nhau thì dùng chữ phân biệt.**

| Mục | Nên dùng | Tránh |
|---|---|---|
| Học phí | `hoc phi`, `tien hoc` | `chi phi` (trùng mục chi phí sinh hoạt) |
| Chi phí sinh hoạt | `chi phi sinh hoat`, `tien nha`, `song o duc ton` | `bao nhieu tien` |
| Visa du học | `visa du hoc`, `xin visa` | `visa` (nếu có thêm mục visa du lịch) |
| Giới thiệu VIGER EDU | `viger edu la gi`, `ve viger` | `gioi thieu` (trùng mục SPN) |

**5. Viết có dấu hay không dấu đều được.** Hệ thống tự đổi về không dấu, chữ thường khi lưu.

---

## 5. Viết câu trả lời

- Ngắn gọn, 3–6 câu. Khách đọc trên khung chat nhỏ.
- `**chữ**` để **in đậm** ý chính.
- Link bắt đầu bằng `https://` tự thành link bấm được.
- Xuống dòng được giữ nguyên.
- Thêm 1–3 **nút gợi ý** (ô "Nút gợi ý hiện kèm câu trả lời") dẫn sang câu hỏi liên quan. Mỗi nút phải là câu bot **trả lời được**, tức là có từ khóa ở một mục khác. Không cần thêm nút "Tư vấn trực tiếp", nút này luôn hiện sẵn.

---

## 6. Quy trình 4 bước khi thêm một mục

1. **Viết câu hỏi tiêu biểu**, là câu khách hay hỏi nhất. Ví dụ: "Học bổng du học Đức".
2. **Liệt kê 5–10 cách hỏi** của khách thật, rồi rút mỗi cách thành một từ khóa ngắn có chữ mang nghĩa: `hoc bong`, `scholarship`, `daad`, `mien phi hoc`, `tai tro`.
3. **Lưu, chờ 1 phút.**
4. **Thử trên khung chat trang tiếng Việt** với ít nhất 3 cách hỏi khác nhau, cả cách hỏi **không nên khớp**, để chắc mục mới không cướp câu trả lời của mục khác.

---

## 7. Bot trả lời sai: tra theo bảng này

| Hiện tượng | Nguyên nhân thường gặp | Cách sửa |
|---|---|---|
| "Xin lỗi, mình chưa hiểu…" | Câu khách gõ không chứa từ khóa nào | Thêm từ khóa theo đúng cách khách vừa hỏi |
| Vừa tạo mục mà bot chưa biết | Chưa đủ 1 phút | Chờ 1 phút rồi thử lại |
| Ra câu trả lời của mục khác | Mục kia có từ khóa chung chung, khớp nhiều chữ hơn | Xóa từ khóa chung chung ở mục kia; thêm cụm cụ thể hơn cho mục đúng |
| Hỏi về trường/bang mà ra tri thức | Từ khóa tri thức có tên thành phố hay bang | Bỏ tên bang/thành phố khỏi từ khóa |
| Bot hỏi lại "bang hay thành phố nào?" | Câu có "học ở", "trường", "đại học" | Thêm từ khóa nguyên cụm cho câu đó |
| Mọi mục mới đều không có tác dụng trên web thật | Chatbot trên server không đọc được Admin | Báo Team IT xem `/health` của chatbot: phải là `"knowledge":"web"` |
| Trang tiếng Anh không dùng tri thức | Bình thường: trang tiếng Anh dùng câu trả lời soạn sẵn | |

---

## 8. Tìm câu khách hỏi mà bot chưa trả lời được

Cách nhanh nhất là **dạy bot từ hội thoại thật**:

1. Vào **CRM → Hội thoại chatbot**, tìm chữ "chưa hiểu" trong ô tìm kiếm.
2. Mở phiên, bấm **Dạy bot** ngay dưới câu trả lời sai. Form điền sẵn câu khách hỏi.
3. Chọn **Tạo mục mới**, hoặc **Bổ sung cho** một mục có sẵn nếu chỉ thiếu từ khóa.
4. **Rút gọn từ khóa** còn cụm chính có chữ mang nghĩa (xem mục 4) rồi lưu.

Làm việc này mỗi tuần là bot sẽ khôn dần theo đúng câu khách thật hỏi.

---

## 9. Các chủ đề khách hay hỏi mà hiện chưa có mục

Danh sách kiểm tra ngày 19/12/2026. Mỗi chủ đề nên có một mục:

- Học bổng (`hoc bong`, `scholarship`, `daad`)
- Du học nghề / Ausbildung (`du hoc nghe`, `ausbildung`, `hoc nghe`)
- IELTS / học bằng tiếng Anh (`ielts`, `tieng anh`, `chuong trinh tieng anh`)
- Điều kiện du học (`dieu kien`, `yeu cau dau vao`)
- Du học thạc sĩ (`thac si`, `master`, `cao hoc`)
- Chuẩn bị trước khi đi (`chuan bi gi`, `can chuan bi`)
- Du học Đức có tốt không (`co tot khong`, `co nen di`)
- Văn phòng VIGER ở đâu (`o dau`, `dia chi`, `van phong`)
