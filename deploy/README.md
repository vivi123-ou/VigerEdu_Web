# Bước 3: Ẩn máy chủ gốc (Invisible Origin)

Mục tiêu: máy chủ không mở cổng web ra Internet; mọi truy cập đi qua Cloudflare Tunnel.
Làm theo thứ tự, ngoài giờ cao điểm. Mỗi mục có cách kiểm tra trước khi sang mục sau.

| File | Dùng để |
| --- | --- |
| `cloudflared/config.yml` | Cấu hình Tunnel: tên miền nào vào dịch vụ nào |
| `nginx/viger-origin.conf` | Nginx chỉ nghe 127.0.0.1, lấy IP thật, chặn truy cập bằng IP |
| `firewall/ufw-origin.sh` | Đóng mọi cổng vào, chỉ chừa SSH từ IP văn phòng |
| `check-origin-leak.sh` | Kiểm tra từ bên ngoài: còn lộ IP gốc không |

## 1. Cài và tạo Tunnel (máy chủ vẫn chạy bình thường)

```bash
# Ubuntu/Debian
curl -L https://pkg.cloudflare.com/cloudflare-main.gpg | sudo tee /usr/share/keyrings/cloudflare-main.gpg >/dev/null
echo "deb [signed-by=/usr/share/keyrings/cloudflare-main.gpg] https://pkg.cloudflare.com/cloudflared any main" | sudo tee /etc/apt/sources.list.d/cloudflared.list
sudo apt update && sudo apt install cloudflared

cloudflared tunnel login                 # mở link, chọn zone viger.edu.vn
cloudflared tunnel create viger          # ghi lại TUNNEL_ID
sudo mkdir -p /etc/cloudflared && sudo cp ~/.cloudflared/<TUNNEL_ID>.json /etc/cloudflared/
# Chép deploy/cloudflared/config.yml vào /etc/cloudflared/config.yml, thay <TUNNEL_ID>
cloudflared tunnel ingress validate
```

## 2. Chuyển DNS sang Tunnel

Với từng tên miền trong `config.yml`:

```bash
cloudflared tunnel route dns viger viger.edu.vn
cloudflared tunnel route dns viger www.viger.edu.vn
cloudflared tunnel route dns viger crm.viger.edu.vn
cloudflared tunnel route dns viger holland.viger.edu.vn
cloudflared tunnel route dns viger chat.viger.edu.vn
```

Lệnh này thay bản ghi A (trỏ IP) bằng CNAME tới `<TUNNEL_ID>.cfargotunnel.com`. Nếu báo trùng bản ghi, xoá bản ghi A cũ trên Cloudflare Dashboard rồi chạy lại.

```bash
sudo cloudflared service install && sudo systemctl enable --now cloudflared
```

Kiểm tra: mở cả 5 tên miền trên trình duyệt; Zero Trust > Networks > Tunnels báo **Healthy**.

## 3. Nginx chỉ nghe trong máy

Áp `nginx/viger-origin.conf` vào cấu hình hiện có: đổi các `listen 80/443` thành `listen 127.0.0.1:80`, thêm khối `default_server` trả 444 và phần `real_ip`. Chatbot (uvicorn) giữ `--host 127.0.0.1`.

```bash
sudo nginx -t && sudo systemctl reload nginx
```

Kiểm tra: các tên miền vẫn mở được; `tail /var/log/nginx/access.log` thấy IP thật của khách, không phải 127.0.0.1.

## 4. Cấu hình ứng dụng

| App | `.env` |
| --- | --- |
| viger_web | `APP_URL=https://viger.edu.vn` (TRUSTED_PROXIES để trống: đã gồm 127.0.0.1) |
| viger_holland | `TRUSTED_PROXIES=127.0.0.1`, `APP_URL=https://holland.viger.edu.vn` |
| viger_chatbot | `CHATBOT_TRUSTED_PROXIES=127.0.0.1,::1` |
| viger_web | `CHATBOT_API_URL=https://chat.viger.edu.vn` (nếu đổi tên miền chatbot) |

Chạy `php artisan config:cache` ở hai app Laravel, khởi động lại chatbot.

## 5. Đóng cổng

```bash
sudo ADMIN_IP=<IP văn phòng> bash deploy/firewall/ufw-origin.sh
```

Đóng thêm 80/443 ở firewall của nhà cung cấp VPS (Security Group) nếu có.
Kiểm tra: web vẫn mở được (qua Tunnel); SSH từ văn phòng vẫn vào được.

## 6. Bịt các đường lộ IP

1. **Email**: không gửi mail bằng máy chủ web (Postfix) hay SMTP thường, vì tiêu đề `Received` của thư chứa IP máy gửi. Dùng mailer qua API trong Laravel (`MAIL_MAILER=ses`, `postmark`, `resend` hoặc `mailgun`). MX trỏ về Google Workspace / nhà cung cấp mail, không trỏ về máy chủ web.
2. **Subdomain**: mọi bản ghi còn lại trên Cloudflare DNS phải là đám mây cam hoặc không trỏ về IP gốc (xoá `ftp`, `cpanel`, `direct` nếu còn).
3. **Đổi IP máy chủ**: IP cũ đã nằm trong các trang lưu lịch sử DNS. Xin nhà cung cấp VPS IP mới (hoặc tạo máy mới từ snapshot), không cập nhật IP mới vào bất kỳ bản ghi DNS nào. Với Tunnel thì không cần biết IP máy chủ.

## 7. Kiểm tra cuối (từ laptop, không phải máy chủ)

```bash
ORIGIN_IP=<IP máy chủ mới> bash deploy/check-origin-leak.sh
```

Mọi dòng phải là `OK`.

## Lưu ý với lớp lọc ở bước 4

Các app gọi nhau qua tên miền công khai (chatbot → viger.edu.vn lấy tri thức, web/Holland/chatbot → crm.viger.edu.vn), nên các lời gọi này cũng đi qua Cloudflare:

- **Không bật Bot Fight Mode** của gói Free: nó chặn cả lời gọi máy-với-máy (httpx, Guzzle) và gói Free không cho đặt ngoại lệ. Chống bot cho form đã có Turnstile (bước 2).
- Khi tạo luật WAF / rate limit ở bước 4, thêm luật **Skip** cho đường dẫn `/api/v1/*` (các API này đã có token và giới hạn tần suất riêng).

## Quay lui khi lỗi

- Web không vào được sau mục 2: trên Cloudflare DNS, đổi CNAME về lại bản ghi A trỏ IP cũ (đám mây cam).
- Sau mục 5: `sudo ufw disable` (từ SSH hoặc console của nhà cung cấp VPS).
