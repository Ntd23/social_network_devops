Giai đoạn 1 — Chuẩn hóa Dockerfile & docker-compose.yaml (Không Swarm):
Chuyển file docker-compose.yaml sang chuẩn Docker Compose thuần (driver: bridge, restart: unless-stopped, build: trực tiếp không qua Registry :5000).
Giai đoạn 2 — Khởi chạy Web demo.vnseea trên Máy chủ 1 (192.168.1.223):
Đưa code lên Máy chủ 1, chạy đúng 1 lệnh docker compose up -d --build, nạp Database vnseea.sql và kiểm tra đăng nhập, đăng bài, upload ảnh hoạt động trơn tru.
Giai đoạn 3 — Bảo mật Cổng Web (Tên miền DuckDNS + SSL HTTPS + Chống DDoS):
Cấu hình https://vnseea-docker.duckdns.org và kiểm thử tường lửa Nginx Rate Limit chặn tấn công DDoS (429).
Giai đoạn 4 — Dựng Giám sát Phần cứng (Prometheus + Grafana + Alertmanager + Telegram):
Theo dõi CPU, RAM, Disk của Máy chủ Web và cảnh báo về Telegram khi quá tải hoặc khi Máy chủ Web bị sập.
Giai đoạn 5 — Dựng Giám sát Nhật ký (ELK Stack + Telegram):
Thu thập toàn bộ Log từ các container nginx, nuxt, php-fpm về Kibana và bắn cảnh báo Telegram ngay khi phát hiện tấn công DDoS hoặc lỗi code 500/ERROR.