# PHẦN 1: GIỚI THIỆU BẢN THÂN & KINH NGHIỆM VẬN HÀNH SERVER (HISOTECH)
> **Cách học nhanh nhất:** Tuyệt đối không cần nhớ tên file, tên hàm hay thư mục. Khi đi phỏng vấn, bạn chỉ cần hiểu **Bức tranh luồng đi (Từ đầu đến cuối nó chạy qua những trạm nào)** rồi dùng lời của mình kể lại theo đúng thứ tự Bước 1 -> Bước 2 -> Bước 3.

---

## 1. Luồng câu chuyện bản thân: Tại sao từ Fullstack chuyển sang DevOps?
**Trong CV ghi:**
- Vị trí cũ: `Fresher Fullstack Engineer (12/2024 - 09/2026)` tại `HISOTECH`
- Vị trí ứng tuyển: `DevOps Engineer`

### 🔄 Luồng tư duy 3 bước để trả lời:
- **Bước 1 (Xuất phát điểm):** Bắt đầu làm Fullstack (code cả giao diện lẫn API/Database) giúp mình hiểu rất rõ một ứng dụng web vận hành bên trong như thế nào.
- **Bước 2 (Cơ duyên đụng vào Hạ tầng):** Ở công ty, mình không chỉ dừng ở việc viết code xong là hết việc, mà được giao phụ trách luôn cả chặng đường **đưa code đó lên server thật cho người dùng sử dụng**: từ trỏ tên miền, cài bảo mật SSL, cấu hình Nginx, tự dựng máy chủ gọi video, máy chủ gửi mail, cho tới tự động hóa việc deploy bằng CI/CD.
- **Bước 3 (Quyết định chuyển hướng & Lợi thế cạnh tranh):** Càng làm càng thấy thích bài toán hạ tầng, tối ưu hiệu năng và tự động hóa nên mình học sâu thêm về cụm Docker Swarm, lưu trữ chia sẻ NFS và giám sát hệ thống (Prometheus/Grafana) để chuyển hẳn sang DevOps. **Điểm mạnh nhất của mình** so với người chỉ thuần làm mạng/hạ tầng là: **mình hiểu code**, nên khi hệ thống bị chậm hay lỗi, mình khoanh vùng được ngay là lỗi do code/truy vấn DB hay lỗi do cấu hình server.

### 🗣️ Lời thoại trả lời trôi chảy:
> *"Dạ em tốt nghiệp ĐH Công nghiệp Hà Nội năm 2024 và làm Fullstack tại HISOTECH gần 2 năm. Trong quá trình làm việc, ngoài việc phát triển tính năng ứng dụng, em là người trực tiếp phụ trách toàn bộ khâu đưa sản phẩm từ code lên môi trường Production: từ cấu hình DNS, SSL, tối ưu Nginx, tự dựng các hệ thống như máy chủ gọi video LiveKit, Mail Server cho đến xây dựng luồng CI/CD tự động bằng GitHub Actions.*
>
> *Chính vì trực tiếp giải quyết các bài toán vận hành đó, em nhận ra mình cực kỳ yêu thích mảng hạ tầng và tự động hóa. Vì vậy thời gian gần đây em tập trung nâng cấp kiến trúc hệ thống lên mô hình cụm nhiều máy chủ với Docker Swarm, lưu trữ phân tán NFS và giám sát tập trung bằng Prometheus/Grafana để theo đuổi vị trí DevOps Engineer. Em tin lợi thế lớn của em là hiểu rõ ứng dụng chạy gì ở bên trong, nên khi thiết kế hạ tầng hay xử lý sự cố sẽ rất sát với thực tế."*

---

## 2. Luồng DNS & Đưa một tên miền tới đúng dịch vụ trên Server
**Trong CV ghi:**
- `Configured domain DNS records, ensured domain name routing to server`

### 🔄 Hiểu bản chất Luồng đi từ lúc người dùng gõ tên miền vào trình duyệt:
```text
Người dùng gõ domain.com
   │
   ▼
[Trạm 1: DNS (Cloudflare)] ──► Đọc bản ghi A để đổi tên miền thành địa chỉ IP của Server
   │
   ▼
[Trạm 2: Cổng mạng trên Server] ──► Nginx đang trực ở cổng 80 (HTTP) và 443 (HTTPS) đón gói tin
   │
   ▼
[Trạm 3: Nginx phân luồng] ──► Nhìn xem người dùng muốn vào Web, gọi API hay kết nối Realtime để đẩy vào dịch vụ bên trong.
```

### 🧠 2 điều cốt lõi cần nắm chắc để trả lời mọi câu hỏi về DNS:
1. **4 loại bản ghi DNS bạn dùng trong dự án:**
   - **Bản ghi A:** Nối thẳng một tên miền (hoặc tên miền phụ) về **địa chỉ IP** của máy chủ.
   - **Bản ghi CNAME:** Tạo bí danh, trỏ tên miền phụ này sang một tên miền khác (ví dụ gõ `www.domain.com` thì dẫn về `domain.com`).
   - **Bản ghi MX:** Chỉ đường cho các hệ thống email trên thế giới biết máy chủ nào là nơi nhận thư của tên miền này.
   - **Bản ghi TXT:** Chứa các đoạn mã chữ dùng để chứng minh mình là chủ tên miền, hoặc dùng để chống giả mạo email (SPF, DKIM).
2. **Sự khác nhau khi bật và tắt Proxy (Đám mây cam vs Đám mây xám) trên Cloudflare:**
   - **Khi bật Đám mây cam (Proxied):** Người ngoài nhìn vào chỉ thấy IP của Cloudflare chứ không thấy IP thật của server mình (giúp chống lộ IP gốc, chống DDoS cơ bản và tăng tốc tải ảnh/file tĩnh). **NHƯNG** Cloudflare mặc định chỉ cho phép lưu lượng Web (HTTP/HTTPS) đi qua.
   - **Khi tắt sang Đám mây xám (DNS Only):** Tên miền phân giải thẳng ra IP thật của server. **Bắt buộc phải dùng đám mây xám** cho các tên miền phụ chạy **Mail Server** (cổng gửi/nhận mail) hoặc **máy chủ gọi video WebRTC/LiveKit** (cổng truyền âm thanh/hình ảnh UDP) hay khi SSH vào server, vì nếu bật mây cam sẽ bị Cloudflare chặn mất các cổng này.

### 🗣️ Lời thoại trả lời trôi chảy:
> *"Khi đưa hệ thống lên mạng, em quản lý tên miền qua Cloudflare. Em cấu hình bản ghi **A** để trỏ tên miền chính và các tên miền phụ về địa chỉ IP của server, dùng **CNAME** cho các tên miền bí danh như `www`, và dùng thêm bản ghi **MX**, **TXT** cho hệ thống Mail.*
>
> *Điểm quan trọng nhất khi cấu hình luồng DNS trên Cloudflare là phân biệt chế độ Proxy: với trang web HTTP/HTTPS thì em bật **Proxy (đám mây cam)** để giấu IP thật của server và tận dụng lớp bảo vệ của Cloudflare; nhưng với các tên miền phụ dành cho Mail Server hoặc truyền hình ảnh/âm thanh WebRTC, em bắt buộc phải để chế độ **DNS Only (đám mây xám)** để luồng dữ liệu đi thẳng về IP của server, không bị Cloudflare chặn các cổng ngoài luồng web."*

---

## 3. Luồng cấp phát & tự động gia hạn SSL/TLS (Let's Encrypt)
**Trong CV ghi:**
- `setup SSL/TLS certificates (Let's Encrypt)`

### 🔄 Hiểu bản chất Luồng xin cấp SSL (Chỉ gồm 3 bước hỏi - đáp):
Nhà tuyển dụng rất hay hỏi: *"Tại sao Let's Encrypt lại dám cấp chứng chỉ bảo mật cho em? Làm sao nó biết em không phải kẻ giả mạo đi xin SSL cho tên miền của người khác?"*

```text
[Bước 1: Gửi yêu cầu]
Công cụ Certbot trên Server của mình bảo Let's Encrypt:
"Hãy cấp chứng chỉ HTTPS cho tên miền domain.com!"
       │
       ▼
[Bước 2: Thử thách xác minh chủ quyền (Challenge)]
Let's Encrypt đưa cho Certbot một đoạn mã ngẫu nhiên (Token) và ra điều kiện:
"Nếu anh thực sự nắm quyền điều khiển server của domain.com, hãy đặt đoạn mã này lên địa chỉ http://domain.com/.well-known/..."
       │
       ▼
[Bước 3: Kiểm tra & Cấp chứng chỉ]
Máy chủ của Let's Encrypt từ ngoài Internet truy cập vào đúng địa chỉ đó qua cổng 80.
Vì tên miền đã trỏ bản ghi A về đúng server của mình nên nó đọc được đoạn mã khớp 100%
──► Xác nhận đúng chủ ──► Trả về cặp file Chứng chỉ (Certificate) và Khóa bí mật (Private Key) để mình gắn vào Nginx cổng 443.
```
*(Lưu ý phụ: Nếu muốn xin chứng chỉ gộp cho toàn bộ tên miền phụ dạng `*.domain.com` - gọi là Wildcard SSL - thì thay vì đặt file ở cổng 80, nó yêu cầu mình gắn đoạn mã đó vào bản ghi **TXT** trên DNS).*

### 🔄 Luồng tự động gia hạn (Auto-renew) không gây gián đoạn:
- Chứng chỉ của Let's Encrypt chỉ có hiệu lực **90 ngày**.
- Trên Linux sẽ có một bộ hẹn giờ tự động (**Cronjob / Systemd Timer**) chạy kiểm tra mỗi ngày. Khi thấy chứng chỉ còn hạn dưới **30 ngày**, nó tự động thực hiện lại 3 bước trên để lấy chứng chỉ mới, rồi gọi lệnh **`reload` Nginx** (chỉ đọc lại cấu hình và chứng chỉ mới trong tích tắc chứ không tắt bật lại Nginx, nên người dùng đang lướt web không hề bị văng ra).

### 🗣️ Lời thoại trả lời trôi chảy:
> *"Để cài đặt HTTPS miễn phí từ Let's Encrypt, em sử dụng công cụ Certbot trên server. Luồng hoạt động của nó dựa trên việc xác minh quyền sở hữu tên miền: khi mình yêu cầu cấp SSL, Let's Encrypt sẽ sinh ra một mã xác thực và yêu cầu Certbot đặt mã đó lên web server qua cổng 80. Sau đó hệ thống của Let's Encrypt từ bên ngoài sẽ gọi vào đúng tên miền của mình để kiểm tra; nếu đọc được đúng mã đó thì chứng tỏ tên miền đã trỏ về đúng server mình đang nắm quyền, và nó sẽ cấp file chứng chỉ cùng khóa bí mật để cấu hình vào Nginx ở cổng 443.*
>
> *Vì chứng chỉ này có thời hạn 90 ngày, nên trên server luôn có bộ hẹn giờ tự động kiểm tra và gia hạn khi thời hạn còn dưới 30 ngày, sau đó tự động `reload` lại Nginx để áp dụng chứng chỉ mới mà không gây downtime cho hệ thống."*

---

## 4. Luồng quản trị Linux: Kết hợp Control Panel & Dòng lệnh (CLI)
**Trong CV ghi:**
- `using control panels to configure services while actively monitoring server health and analyzing logs via the command line.`

### 🔄 Tư duy phân vai: Khi nào dùng Giao diện (Control Panel), khi nào dùng Dòng lệnh (CLI)?
- **Control Panel (như Virtualmin / Webmin / aaPanel):** Chỉ dùng như một công cụ hỗ trợ nhanh lúc ban đầu để quản lý danh sách tên miền, tạo nhanh hộp thư email hoặc cấp SSL cơ bản cho đỡ tốn thời gian gõ tay lặp đi lặp lại.
- **Command Line (SSH vào gõ lệnh trực tiếp):** Dùng cho toàn bộ các công việc cốt lõi của DevOps:
  1. Cấu hình nâng cao cho Nginx (phân luồng proxy, tối ưu bộ đệm, mở kết nối WebSocket).
  2. Quản lý các tiến trình ứng dụng chạy ngầm (như quản lý Node.js/Frontend bằng **PM2**, quản lý các tiến trình đẩy thông báo nền của PHP bằng **Systemd**).
  3. Giám sát tài nguyên máy chủ và đọc log truy tìm nguyên nhân khi hệ thống báo lỗi.

### 🔄 Luồng 4 bước khi bạn SSH vào Server để kiểm tra sức khỏe hoặc tìm lỗi:
Hãy nhớ theo đúng phản xạ từ ngoài vào trong khi một server có vấn đề:
1. **Bước 1 - Kiểm tra CPU và RAM có bị quá tải không:** Gõ `htop` (hoặc `top`) và `free -h` để xem có tiến trình nào đang ngốn 100% CPU hoặc ăn hết sạch RAM không.
2. **Bước 2 - Kiểm tra ổ cứng có bị đầy không:** Gõ `df -h` (xem dung lượng ổ đĩa) và `df -i` (xem có bị hết số lượng file tối đa - inodes - không), nếu đầy thì dùng `du -sh` để tìm xem thư mục nào đang phình to.
3. **Bước 3 - Kiểm tra dịch vụ và cổng mạng có đang sống không:** Gõ `systemctl status` (xem Nginx, PHP-FPM, MySQL có đang chạy không), `pm2 status` (xem các dịch vụ Node.js có bị khởi động lại liên tục không) và `ss -tulpn` (xem các cổng mạng tương ứng đã mở chưa).
4. **Bước 4 - Đọc log để bắt tận tay dòng báo lỗi:** Dùng `journalctl` hoặc `tail -f` kết hợp `grep` để lọc các dòng báo lỗi (như lỗi `500`, `502`, `504`) trong log của Nginx và ứng dụng.

---

## 5. Luồng xử lý 2 sự cố thực tế trên Production (Hỏi là kể được ngay)
**Trong CV ghi:**
- `Maintained and monitored production servers and application health to ensure high availability, optimal performance, and prevent service disruptions.`

### 🚨 Sự cố 1: Người dùng vào web bị báo lỗi `502 Bad Gateway` lúc cao điểm
- **Bản chất luồng lỗi:**
  `Người dùng -> Nginx (Vẫn sống) -> Gọi sang PHP-FPM hoặc Node.js bên dưới (Bị quá tải / Không phản hồi) -> Nginx trả về lỗi 502 cho người dùng.`
- **Luồng xử lý của bạn:**
  1. **Phát hiện:** Mở error log của Nginx lên đọc thì thấy thông báo Nginx không kết nối được vào tiến trình xử lý PHP (PHP-FPM) vì toàn bộ các tiến trình con của PHP đều đang bận hết (chạm ngưỡng giới hạn số lượng tiến trình con tối đa).
  2. **Khắc phục ngay:** Reload lại dịch vụ PHP-FPM để giải phóng hàng đợi đang bị nghẽn.
  3. **Xử lý tận gốc:** Tính toán lại lượng RAM trống trên server để tăng giới hạn số tiến trình con (`max_children`) của PHP-FPM lên cho tương xứng với cấu hình máy; đồng thời tối ưu các câu truy vấn Database bị chậm và tách các việc nặng (như gửi mail, gửi thông báo) sang tiến trình chạy ngầm để PHP xử lý mỗi request nhanh hơn, trả lại tiến trình rảnh sớm hơn.

### 🚨 Sự cố 2: Web báo lỗi 500, không đăng nhập được, Database tự tắt do Đầy 100% ổ cứng
- **Bản chất luồng lỗi:**
  `File log ghi tích tụ lâu ngày làm ổ cứng đầy 100% -> Hệ điều hành không thể tạo thêm bất kỳ byte dữ liệu mới nào -> MySQL không ghi được dữ liệu nên tự ngắt để bảo vệ, người dùng đăng nhập cũng không tạo được phiên (session).`
- **Luồng xử lý của bạn:**
  1. **Phát hiện:** SSH vào gõ `df -h` thấy ổ cứng báo đầy `100%`. Kiểm tra dung lượng các thư mục bằng `du -sh` thì tìm ra thủ phạm là các file log truy cập và log lỗi của hệ thống ghi suốt nhiều tháng không được dọn nên nặng hàng chục GB.
  2. **Khắc phục ngay:** Dùng lệnh làm rỗng nội dung file log đang chạy (`truncate -s 0`) để lấy lại hàng chục GB ổ trống ngay lập tức, sau đó khởi động lại MySQL là hệ thống hoạt động bình thường trở lại.
  3. **Xử lý tận gốc:** Thiết lập cơ chế tự động cắt và xoay vòng log (**Logrotate**) trên Linux để cứ mỗi tuần hệ thống tự động nén file log cũ lại và xóa các bản log đã quá 2 tuần, không bao giờ để ổ cứng bị đầy vì log nữa.
