# BỘ CÂU HỎI PHỎNG VẤN BASH SCRIPTING & TỰ ĐỘNG HÓA NETWORK (MỨC FRESHER DEVOPS)
> **Mục tiêu đọc nhanh trong 10 phút:**
> Khi người phỏng vấn yêu cầu **"Viết một kịch bản (Bash Script) để kiểm tra mạng / kiểm tra dịch vụ / xử lý log / backup"**, họ KHÔNG bắt bạn nhớ từng dấu chấm phẩy phức tạp. Bạn chỉ cần nắm **5 Kịch bản thực tế hay bị hỏi nhất** dưới đây — kể được **Luồng kịch bản chạy từng bước như thế nào** và đọc ra được **3-4 lệnh chính** là ăn điểm tuyệt đối!

---

## 1. Cấu trúc "Khung Xương Chuẩn" của mọi file Bash Script trong DevOps
Khi bị hỏi: *"Khi viết một Bash Script chạy tự động trên Production (hoặc trong CI/CD), em cần lưu ý những gì ở đầu file?"*

### 🧠 Chỉ cần nhớ 3 dòng "Thần chú" ở đầu mọi file Script:
1. **`#!/usr/bin/env bash` (hoặc `#!/bin/bash` - gọi là dòng Shebang):** Báo cho hệ điều hành Linux biết file này phải được chạy bằng trình thông dịch Bash.
2. **`set -euo pipefail` (Chốt chặn an toàn):**
   - `-e`: Hễ có **1 lệnh bị lỗi** là **dừng ngay lập tức** toàn bộ script (không chạy bừa các lệnh xóa hay copy bên dưới nữa).
   - `-u`: Nếu dùng một **biến chưa được gán giá trị** (biến rỗng) thì báo lỗi dừng ngay (tránh thảm họa gõ `rm -rf /$BIEN_RONG/*` biến thành xóa sạch ổ cứng `rm -rf /*`).
   - `-o pipefail`: Nếu nối nhiều lệnh bằng dấu gạch đứng (`lệnh_1 | lệnh_2`), chỉ cần 1 lệnh ở giữa bị lỗi là báo lỗi ngay.
3. **Kiểm tra mã thoát (`$?`):** Trong Bash, sau khi chạy 1 lệnh, biến **`$?`** lưu kết quả: bằng **`0` là Thành công**, khác `0` (1, 2, 127...) là **Thất bại**.

---

## 2. Năm (05) Bài Toán Viết Script Kết Hợp Network Hay Bị Hỏi Nhất Khi Phỏng Vấn

### 📌 Bài toán 1: "Viết script kiểm tra một trang web (hoặc API) có đang sống không? Nếu sập (lỗi 502/504 hoặc không kết nối được) thì tự động khởi động lại dịch vụ và bắn cảnh báo về Telegram!"
*(Bài này cực kỳ sát với CV của bạn!)*

- **🔄 Luồng nói bằng miệng với người phỏng vấn:**
  1. Dùng lệnh **`curl`** lấy **Mã trạng thái HTTP (HTTP Status Code)** của trang web (có đặt `--max-time 5` để quá 5 giây không phản hồi là coi như lỗi).
  2. Dùng câu lệnh điều kiện **`if`**: Kiểm tra nếu mã trả về **khác `200`** (ví dụ trả về `502`, `504` hoặc `000` do sập mạng).
  3. Tự động chạy lệnh **`systemctl restart`** (hoặc `pm2 restart`) để cứu dịch vụ sống lại, đồng thời gọi `curl` bắn tin nhắn cảnh báo vào **Telegram Bot API**.

- **💻 Code ngắn gọn dễ nhớ nhất (8 dòng):**
```bash
#!/bin/bash
URL="https://vnseea.vn/home"

# Lấy mã HTTP trả về (200, 502, 504...), chờ tối đa 5 giây
STATUS=$(curl -s -o /dev/null -w "%{http_code}" --max-time 5 "$URL")

if [ "$STATUS" -ne 200 ]; then
    echo "CẢNH BÁO: Web lỗi (Mã: $STATUS). Đang khởi động lại dịch vụ..."
    systemctl restart php8.3-fpm
    # Gửi tin nhắn báo động qua Telegram Bot
    curl -s -X POST "https://api.telegram.org/bot<TOKEN>/sendMessage" \
         -d chat_id="<CHAT_ID>" -d text="ALERT: $URL bị lỗi HTTP $STATUS!"
fi
```

---

### 📌 Bài toán 2: "Viết script đọc file Log của Nginx để tìm ra Top 10 địa chỉ IP đang gọi nhiều request nhất (nghi ngờ spam / DDoS) và chặn IP đó bằng Firewall!"
*(Câu hỏi kinh điển giao thoa giữa Network, Log Analysis và Scripting!)*

- **🔄 Luồng nói bằng miệng (Chuỗi 5 lệnh nối nhau bằng dấu gạch đứng `|`):**
  1. Trong file `access.log` của Nginx, **cột đầu tiên (`$1`)** luôn là địa chỉ IP của người dùng.
  2. Dùng **`awk '{print $1}'`** để cắt lấy riêng cột địa chỉ IP ra.
  3. Dùng **`sort`** để xếp các IP giống nhau nằm cạnh nhau.
  4. Dùng **`uniq -c`** để đếm xem mỗi IP xuất hiện bao nhiêu lần.
  5. Dùng **`sort -nr | head -n 10`** để sắp xếp từ lớn xuống nhỏ và lấy ra **10 IP gọi nhiều nhất**. Nếu IP nào vượt quá ngưỡng (ví dụ > 5000 request) thì dùng lệnh tường lửa **`ufw deny from <IP>`** (hoặc `iptables`) để chặn!

- **💻 Câu lệnh 1 dòng "Ăn điểm tuyệt đối" (Rất dễ thuộc):**
```bash
# Tìm Top 10 IP truy cập nhiều nhất trong file access.log của Nginx:
awk '{print $1}' /var/log/nginx/access.log | sort | uniq -c | sort -nr | head -n 10
```
*(Cách đọc nhẩm 5 bước: **`awk` lấy cột 1** -> **`sort` gom nhóm** -> **`uniq -c` đếm số lượng** -> **`sort -nr` xếp giảm dần** -> **`head -n 10` lấy 10 thằng đầu**).*

---

### 📌 Bài toán 3: "Viết script kiểm tra một danh sách các máy chủ (hoặc các Cổng/Port mạng quan trọng như 80, 443, 3306, 6379) xem cổng nào đang bị sập?"
*(Bài toán kiểm tra kết nối mạng giữa các node trong cụm của bạn)*

- **🔄 Luồng nói bằng miệng:**
  1. Tạo một danh sách các cổng (hoặc các địa chỉ IP của các Worker Node) cần kiểm tra.
  2. Dùng vòng lặp **`for`** duyệt qua từng cổng/máy.
  3. Trong vòng lặp, dùng công cụ **`nc -zv <IP> <PORT>`** (Netcat) với thời gian chờ 2 giây (`-w 2`) để gõ cửa từng cổng.
  4. Nếu lệnh `nc` thất bại -> In ra cảnh báo cổng đó trên máy đó đang bị đóng hoặc bị Firewall chặn!

- **💻 Code ngắn gọn dễ nhớ nhất:**
```bash
#!/bin/bash
SERVER_IP="10.0.0.10"
PORTS=(80 443 3306 6379 2049)

for PORT in "${PORTS[@]}"; do
    if nc -zv -w 2 "$SERVER_IP" "$PORT" >/dev/null 2>&1; then
        echo "Port $PORT: ĐANG MỞ (OK)"
    else
        echo "CẢNH BÁO: Port $PORT trên máy $SERVER_IP KHÔNG KẾT NỐI ĐƯỢC!"
    fi
done
```

---

### 📌 Bài toán 4: "Viết script kiểm tra dung lượng ổ cứng (hoặc RAM), nếu đầy quá 85% thì tự động xóa các file log cũ quá 7 ngày và báo cảnh báo!"

- **🔄 Luồng nói bằng miệng:**
  1. Dùng lệnh **`df -h /`** kết hợp `awk` để lấy ra con số % ổ cứng đang sử dụng.
  2. Dùng **`if`** so sánh: nếu con số này **lớn hơn hoặc bằng 85%**.
  3. Chạy lệnh **`find /var/log -name "*.log" -mtime +7 -delete`** để tìm và xóa các file log cũ quá 7 ngày, sau đó bắn cảnh báo về Telegram.

- **💻 Code ngắn gọn dễ nhớ nhất:**
```bash
#!/bin/bash
# Lấy số % ổ cứng gốc '/' đang dùng (bỏ ký tự %)
DISK_USAGE=$(df -h / | awk 'NR==2 {sub(/%/,"",$5); print $5}')

if [ "$DISK_USAGE" -ge 85 ]; then
    echo "Ổ cứng đã dùng ${DISK_USAGE}%! Đang dọn log cũ quá 7 ngày..."
    find /var/log -type f -name "*.gz" -mtime +7 -delete
fi
```

---

### 📌 Bài toán 5: "Viết script tự động Backup Database MySQL hàng đêm, nén lại, đẩy sang ổ mạng NFS và xóa bản backup cũ quá 14 ngày (Cronjob)!"

- **🔄 Luồng nói bằng miệng (4 bước):**
  1. Lấy ngày giờ hiện tại gắn vào tên file (ví dụ `backup_2026-11-27.sql.gz`).
  2. Dùng lệnh **`mysqldump`** xuất dữ liệu MySQL rồi đi qua ống **`| gzip`** để nén nhỏ lại luôn, lưu thẳng vào thư mục ổ mạng **NFS** (`/mnt/nfs_backup/`).
  3. Dùng lệnh **`find ... -mtime +14 -delete`** để tự động xóa các file backup đã cũ hơn 14 ngày cho đỡ đầy ổ.
  4. Đặt lịch chạy tự động lúc **2 giờ sáng mỗi ngày** trong **Crontab**: `0 2 * * * /path/to/backup.sh`.
     *(Mẹo nhớ 5 ngôi sao của Crontab từ trái qua phải: **Phút - Giờ - Ngày trong tháng - Tháng - Thứ trong tuần** -> `0 2 * * *` là Phút 0, Giờ 2, mỗi ngày!).*

- **💻 Code ngắn gọn dễ nhớ nhất:**
```bash
#!/bin/bash
set -euo pipefail

DATE=$(date +%F)
BACKUP_DIR="/mnt/nfs_backup"

# 1. Xuất DB và nén thành file .sql.gz lưu vào ổ NFS
mysqldump -u root -p"$DB_PASS" vnseea_db | gzip > "$BACKUP_DIR/db_$DATE.sql.gz"

# 2. Xóa các bản backup cũ hơn 14 ngày
find "$BACKUP_DIR" -type f -name "*.sql.gz" -mtime +14 -delete
```

---

## 3. Bảng "Cứu Nguy Nhanh" 8 Lệnh Xử Lý Văn Bản & Mạng Trong Bash
*(Nếu người phỏng vấn hỏi rời từng lệnh nhỏ thì dùng bảng này trả lời trong 1 câu)*

| Tên lệnh | Dùng để làm gì? (Nói trong 1 câu ngắn) | Ví dụ thực tế hay dùng nhất |
| :--- | :--- | :--- |
| **`grep`** | **Tìm kiếm dòng** có chứa từ khóa trong file log | `grep "502" /var/log/nginx/error.log` (Lọc các dòng lỗi 502) |
| **`awk`** | **Cắt lấy cột** dữ liệu trong một bảng hoặc dòng log | `awk '{print $1}' access.log` (Lấy cột 1 là địa chỉ IP khách) |
| **`sed`** | **Tìm và thay thế chữ** trực tiếp trong file cấu hình | `sed -i 's/8080/3001/g' config.conf` (Đổi cổng 8080 thành 3001) |
| **`find`** | **Tìm kiếm file** theo tên, dung lượng hoặc ngày tạo để xóa | `find /var/log -mtime +7 -delete` (Xóa file cũ quá 7 ngày) |
| **`curl`** | **Gọi thử HTTP/API** để kiểm tra web hoặc bắn Webhook | `curl -I https://domain.com` (Kiểm tra mã HTTP và Header) |
| **`nc` (Netcat)** | **Kiểm tra cổng mạng (Port)** từ máy này sang máy kia có thông không | `nc -zv 10.0.0.10 3306` (Xem cổng MySQL 3306 có mở không) |
| **`ss -tulpn`** | **Xem các cổng đang mở** và tiến trình nào đang giữ cổng đó trên máy | `ss -tulpn \| grep 443` (Xem ai đang chiếm cổng 443) |
| **`crontab -e`** | **Hẹn giờ chạy Script tự động** định kỳ theo phút/giờ/ngày | `*/5 * * * * /check_health.sh` (Cứ 5 phút chạy kiểm tra web 1 lần) |
