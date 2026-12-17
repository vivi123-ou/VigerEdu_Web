#!/usr/bin/env bash
# Kiểm tra máy chủ gốc đã "vô hình" chưa. Chạy từ MÁY BÊN NGOÀI (laptop), không chạy trên máy chủ.
# Dùng: ORIGIN_IP=<IP máy chủ> bash check-origin-leak.sh
set -uo pipefail

: "${ORIGIN_IP:?Đặt ORIGIN_IP=<IP máy chủ gốc>}"
DOMAINS=(viger.edu.vn www.viger.edu.vn crm.viger.edu.vn holland.viger.edu.vn chat.viger.edu.vn)
fail=0
ok()  { echo "  OK   $*"; }
bad() { echo "  LỖI  $*"; fail=1; }

echo "1) Truy cập thẳng IP gốc phải thất bại"
for port in 80 443 8100 3306; do
  if timeout 5 bash -c "</dev/tcp/$ORIGIN_IP/$port" 2>/dev/null; then
    bad "cổng $port đang mở ra Internet"
  else
    ok "cổng $port đóng"
  fi
done

echo "2) Bản ghi DNS không được trỏ về IP gốc (phải là IP Cloudflare)"
for d in "${DOMAINS[@]}"; do
  ips=$(dig +short A "$d" | tr '\n' ' ')
  if [[ " $ips " == *" $ORIGIN_IP "* ]]; then bad "$d -> $ips (lộ IP gốc, bật proxy đám mây cam)"; else ok "$d -> ${ips:-không có bản ghi}"; fi
done

echo "3) Email không làm lộ IP gốc (MX / SPF)"
mx=$(dig +short MX viger.edu.vn | awk '{print $2}')
for h in $mx; do
  if [[ " $(dig +short A "$h" | tr '\n' ' ') " == *" $ORIGIN_IP "* ]]; then bad "MX $h trỏ về IP gốc"; else ok "MX $h"; fi
done
if dig +short TXT viger.edu.vn | grep -q "$ORIGIN_IP"; then bad "SPF chứa IP gốc"; else ok "SPF không chứa IP gốc"; fi

echo "4) Subdomain hay gặp chưa proxy"
for s in mail ftp cpanel webmail dev staging direct origin; do
  ips=$(dig +short A "$s.viger.edu.vn" | tr '\n' ' ')
  [[ -z "$ips" ]] && continue
  if [[ " $ips " == *" $ORIGIN_IP "* ]]; then bad "$s.viger.edu.vn -> $ips"; else ok "$s.viger.edu.vn -> $ips"; fi
done

echo
if [[ $fail -eq 0 ]]; then echo "Không thấy lộ IP gốc."; else echo "Còn chỗ lộ IP gốc: sửa các dòng LỖI ở trên."; fi
exit $fail
