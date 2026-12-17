#!/usr/bin/env bash
# Khoá máy chủ gốc sau khi Cloudflare Tunnel đã chạy ỔN (kiểm tra web mở được qua Tunnel trước!).
# Chạy: sudo ADMIN_IP=<IP văn phòng> bash ufw-origin.sh
#
# Kết quả: không cổng nào mở ra Internet ngoài SSH từ IP văn phòng.
# cloudflared kết nối ra ngoài nên không cần cổng vào.
set -euo pipefail

: "${ADMIN_IP:?Đặt ADMIN_IP=<IP tĩnh văn phòng> để không tự khoá mình ngoài SSH}"
SSH_PORT="${SSH_PORT:-22}"

ufw --force reset
ufw default deny incoming
ufw default allow outgoing
ufw allow from "$ADMIN_IP" to any port "$SSH_PORT" proto tcp comment 'SSH tu van phong'
ufw --force enable
ufw status verbose

# Lưu ý:
# - Docker bỏ qua ufw: nếu có container publish cổng, đổi sang 127.0.0.1:<port>:<port>.
# - Nhà cung cấp VPS có firewall riêng (Security Group): đóng 80/443 ở đó nữa.
# - MySQL/Redis phải nghe 127.0.0.1 (bind-address), không mở ra ngoài.
