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
# PHẦN 2: DỰ ÁN SOCIAL NETWORK - HIỂU BẢN CHẤT LIVEKIT, REDIS, SOCKET.IO & NGINX
> **Cách học để nhớ ngay trong 1 lần đọc:**
> Trong file này đã **bỏ sạch 100% tên biến, đường dẫn URL hay lệnh cấu hình phức tạp**. Đi phỏng vấn là **nói chuyện bằng lời**, người ta chỉ cần xem bạn có hiểu **nguyên lý hoạt động** của hệ thống không. Hãy đọc từng mục như đọc một câu chuyện!

---

## 1. Kiến trúc tổng thể của Mạng xã hội (Chia làm 4 bộ phận đứng sau Nginx)
**Trong CV ghi:**
- `Built and maintained fullstack web architectures, implementing UI and business logic.`

### 🔄 Hình dung kiến trúc trong 30 giây:
Hãy tưởng tượng hệ thống mạng xã hội của bạn giống như một tòa nhà có **1 anh Bảo vệ đứng ở cổng chính (Nginx)** và **4 phòng ban bên trong**, mỗi phòng chuyên làm 1 việc để không dẫm chân lên nhau:

1. **Anh Bảo vệ ở cổng chính (Nginx Reverse Proxy):** Đón toàn bộ người dùng truy cập vào trang web, lo phần giải mã bảo mật HTTPS rồi nhìn xem người dùng cần gì để chỉ vào đúng phòng bên trong.
2. **Phòng Giao diện (Frontend Server):** Chuyên dựng giao diện trang web trả về cho người dùng nhìn thấy nhanh nhất.
3. **Phòng Nghiệp vụ & Lưu trữ chính (Backend PHP + MySQL):** Là nơi quyết định và lưu trữ mọi dữ liệu quan trọng lâu dài: tài khoản, bạn bè, bài viết, nội dung tin nhắn, lịch sử cuộc gọi.
4. **Phòng Tín hiệu Tức thời (Socket.io + Redis):** Giữ một sợi dây kết nối liên tục với điện thoại/máy tính của người dùng để hễ có việc gì xảy ra (có tin nhắn mới, có người đang gõ phím, có cuộc gọi đến) là báo ngay lập tức lên màn hình mà người dùng không cần tải lại trang.
5. **Phòng Truyền tải Hình ảnh & Âm thanh (Máy chủ LiveKit WebRTC):** Khi người dùng gọi video cho nhau, luồng hình ảnh và âm thanh rất nặng sẽ đi riêng qua máy chủ này để không làm nghẽn trang web chính.

### 🗣️ Khi phỏng vấn hỏi: *"Em hãy mô tả kiến trúc dự án Social Network của em?"* -> Trả lời đúng 4 ý này:
> *"Dạ, hệ thống mạng xã hội của bên em được chia thành 4 tầng xử lý tách biệt đứng phía sau **Nginx Reverse Proxy**:*
> - *Một là **tầng Giao diện** phụ trách hiển thị trang web cho người dùng.*
> - *Hai là **tầng Backend (PHP và MySQL)** đóng vai trò là nơi xử lý nghiệp vụ và lưu trữ dữ liệu gốc như tài khoản, bài viết, tin nhắn, phân quyền và lịch sử cuộc gọi.*
> - *Ba là **tầng Realtime (Socket.io kết hợp với Redis)**, chuyên giữ kết nối hai chiều để đẩy các tín hiệu tức thời như thông báo mới, trạng thái đang gõ phím, trạng thái đang online và báo chuông khi có cuộc gọi đến.*
> - *Bốn là **tầng Truyền tải Media dùng máy chủ LiveKit (WebRTC)** tự dựng riêng, chuyên xử lý luồng âm thanh và hình ảnh cho gọi 1-1 và gọi nhóm để không làm nặng máy chủ web chính."*

---

## 2. Tính năng Gọi Video / Audio (LiveKit WebRTC + Socket.io + Webhook)
**Trong CV ghi:**
- `Designed a real-time communication platform: deployed and integrated a self-hosted LiveKit (WebRTC) server for 1-on-1 and group video/audio calls, processing call lifecycle events via webhooks and Socket.io.`

Người phỏng vấn nhìn vào dòng này sẽ hỏi **4 câu hỏi bản chất** dưới đây:

---

### ❓ Câu hỏi 1: "Tại sao đã dùng LiveKit (WebRTC) để gọi video rồi mà em lại phải dùng thêm cả Socket.io nữa?"
- **Hiểu bản chất (Ví dụ đời thường):**
  - Máy chủ **LiveKit** giống như một **Căn phòng họp video**. Hai người chỉ nhìn thấy và nói chuyện được với nhau **sau khi cả hai đã bước vào trong căn phòng đó**.
  - Nhưng lúc Người A mới bấm nút "Gọi" cho Người B, thì Người B đang lướt bảng tin mạng xã hội, **Người B chưa hề bước vào căn phòng LiveKit!** Vậy ai sẽ là người gõ cửa báo cho Người B biết là có cuộc gọi đến? Chính là **Socket.io**!
- **Luồng diễn ra từ lúc bấm gọi đến lúc thấy hình nhau (4 bước):**
  1. **Người A bấm gọi:** Gửi yêu cầu lên Backend. Backend kiểm tra quyền rồi tạo một cuộc gọi mới trong Database.
  2. **Đổ chuông qua Socket.io:** Backend bảo Socket.io bắn ngay tín hiệu xuống màn hình của Người B -> Màn hình Người B hiện lên bảng đổ chuông *"Người A đang gọi cho bạn..."*.
  3. **Người B bấm Nghe máy:** Báo lên Backend. Lúc này Backend mới tạo ra 2 **"Tấm vé vào phòng" (Access Token)** đưa cho A và B, đồng thời qua Socket.io báo cho máy của A biết là *"B đã nghe máy rồi"*.
  4. **Vào phòng LiveKit truyền hình ảnh/âm thanh:** Máy của A và B cầm tấm vé đó kết nối thẳng vào máy chủ LiveKit. Từ lúc này hình ảnh Camera và tiếng Micro truyền trực tiếp qua LiveKit!

### 🗣️ Đi phỏng vấn trả lời như thế nào?
> *"Vì LiveKit chỉ đảm nhận phần truyền tải âm thanh và hình ảnh sau khi người dùng đã vào phòng gọi, còn lúc bắt đầu gọi thì người nhận đang lướt web chứ chưa kết nối vào LiveKit. Nên em phải tách làm 2 luồng:*
> - ***Socket.io lo luồng Báo hiệu (Signaling):*** *Khi người A bấm gọi, Backend lưu cuộc gọi vào Database rồi nhờ Socket.io đẩy tín hiệu làm đổ chuông trên màn hình người B. Nếu người B từ chối hoặc đồng ý nghe máy, Socket.io cũng báo lại ngay cho người A biết.*
> - ***LiveKit lo luồng Truyền hình ảnh và âm thanh (Media):*** *Chỉ khi người B bấm nghe máy, Backend mới cấp vé (Token) cho cả hai bên dùng để kết nối vào cùng một phòng trên máy chủ LiveKit và bắt đầu truyền video/audio."*

---

### ❓ Câu hỏi 2: "Tại sao gọi nhóm (Group Call) em lại dùng máy chủ LiveKit (kiến trúc SFU) mà không cho các máy tự kết nối trực tiếp với nhau (P2P)?"
- **Hiểu bản chất:**
  - Nếu cho các máy **tự nối trực tiếp với nhau (P2P)**: Trong cuộc gọi nhóm 6 người, điện thoại của bạn phải tự quay và **gửi đi 5 luồng video riêng biệt** cho 5 người kia, đồng thời tải về 5 luồng. Điện thoại và mạng gia đình không thể chịu nổi băng thông upload gấp 5 lần như vậy -> Máy nóng ran, video giật lag rồi văng khỏi cuộc gọi!
  - Khi có **Máy chủ LiveKit ở giữa (gọi là trạm trung chuyển SFU)**: Dù phòng họp có 6 người hay 20 người, máy của bạn **chỉ cần gửi duy nhất 1 luồng video lên máy chủ LiveKit**. Máy chủ LiveKit (đặt ở trung tâm dữ liệu mạng cực khỏe) sẽ nhận 1 luồng đó rồi tự chia xuống cho tất cả những người còn lại trong phòng. Nhờ vậy máy người dùng cực kỳ nhẹ và mượt!

### 🗣️ Đi phỏng vấn trả lời như thế nào?
> *"Nếu dùng WebRTC nối trực tiếp giữa các máy (P2P) thì chỉ gọi 1-1 là ổn, còn khi gọi nhóm nhiều người, thiết bị của mỗi người phải gửi đồng thời nhiều luồng video lên cho từng người còn lại khiến băng thông upload bị quá tải và gây giật lag.*
> *Vì vậy em dùng LiveKit theo kiến trúc **SFU (trạm trung chuyển thông minh)**: mỗi người trong cuộc gọi nhóm chỉ cần đẩy 1 luồng video duy nhất lên LiveKit, và LiveKit sẽ tự phân phối luồng đó xuống cho những người khác trong phòng, giúp tiết kiệm băng thông và hỗ trợ gọi nhóm mượt mà."*

---

### ❓ Câu hỏi 3: "Trong CV em có ghi xử lý sự kiện qua Webhook của LiveKit. Vậy Webhook ở đây dùng để giải quyết vấn đề gì?"
- **Hiểu bản chất:**
  - **Vấn đề:** Đang gọi video thì điện thoại của 1 người bị **sập nguồn hết pin** hoặc **mất sóng đột ngột** (hoặc tắt ngang trình duyệt). Vì máy bị tắt đột ngột nên nó không kịp báo lên hệ thống là *"Tôi đã kết thúc cuộc gọi"*, làm cho cuộc gọi trong Database cứ bị treo ở trạng thái *"Đang gọi"* mãi.
  - **Cách Webhook giải quyết:** Máy chủ LiveKit đang truyền video trực tiếp nên hễ 1 người bị đứt mạng rớt khỏi phòng, hoặc cả phòng không còn ai, LiveKit biết ngay lập tức. Khi đó, máy chủ LiveKit sẽ tự động gửi một tin báo ngầm (**gọi là Webhook**) về cho Backend của mình. Backend nhận được tin báo đó sẽ tự động đóng cuộc gọi trong Database, tính thời gian cuộc gọi và báo cho người kia biết để tắt màn hình gọi!
  - *(Ý cộng điểm: Để đề phòng mạng lag làm LiveKit gửi tin báo Webhook bị lặp lại 2 lần, mỗi tin báo đều có một Mã số riêng; Backend kiểm tra nếu mã số đó đã xử lý rồi thì bỏ qua để không bị ghi trùng dữ liệu).*

### 🗣️ Đi phỏng vấn trả lời như thế nào?
> *"Webhook của LiveKit dùng để xử lý các tình huống bất thường mà phía trình duyệt người dùng không tự báo lên được. Ví dụ khi hai người đang gọi mà một bên bị mất mạng đột ngột, sập nguồn hoặc đóng tab trình duyệt, client sẽ không kịp gửi lệnh kết thúc cuộc gọi lên server.*
> *Nhờ cấu hình Webhook, ngay khi LiveKit phát hiện người dùng bị ngắt kết nối khỏi phòng hoặc phòng gọi đã trống, LiveKit sẽ chủ động bắn Webhook về cho Backend của em. Backend nhận được sẽ tự động cập nhật trạng thái kết thúc cuộc gọi vào Database và báo qua Socket.io để giải phóng màn hình cho những người còn lại. Em cũng kiểm tra mã định danh của từng sự kiện Webhook để đảm bảo nếu LiveKit có gửi lặp lại thì hệ thống cũng chỉ xử lý đúng một lần."*

---

### ❓ Câu hỏi 4: "Khi tự dựng (Self-host) máy chủ LiveKit trên Linux, về mặt mạng và hạ tầng em cần cấu hình những gì?"
Chỉ cần nhớ **3 gạch đầu dòng** này:
1. **Bắt buộc phải có HTTPS:** Trình duyệt quy định trang web phải chạy giao thức bảo mật HTTPS thì mới cho phép mở Camera và Micro.
2. **Mở cổng truyền dữ liệu UDP trên tường lửa:** Gọi video thời gian thực cần tốc độ nhanh nhất nên phải mở dải cổng **UDP** trên firewall của server để truyền âm thanh và hình ảnh với độ trễ thấp nhất.
3. **Bật dịch vụ xuyên tường lửa (STUN / TURN):** Nhiều người dùng sử dụng mạng 4G hoặc ngồi trong mạng công ty có tường lửa chặn kết nối trực tiếp; dịch vụ TURN đi kèm với LiveKit sẽ làm trạm trung chuyển giúp họ vẫn kết nối âm thanh/hình ảnh thành công trong mọi loại mạng.

---

## 3. Tính năng Realtime độ trễ thấp với Redis & Socket.io (Báo đang gõ phím & Trạng thái Online)
**Trong CV ghi:**
- `Implemented low-latency realtime features (typing indicators, user presence tracking) using Redis and Socket.io.`

### ❓ Câu hỏi 1: "Tại sao tính năng 'Đang gõ phím' (Typing) và 'Đang Online' (Presence) phải dùng Redis và Socket.io mà không lưu thẳng vào MySQL?"
- **Hiểu bản chất:**
  - Khi hàng nghìn người cùng chat, mỗi giây họ gõ mấy chữ cái và ứng dụng liên tục báo trạng thái đang hoạt động.
  - Nếu cứ mỗi giây lại bắt **MySQL** ghi xuống ổ cứng hàng nghìn lần cho những thông tin tạm thời đó thì ổ cứng và Database sẽ bị treo cứng ngay lập tức!
  - Vì vậy: **MySQL chỉ dùng để lưu những gì cần giữ vĩnh viễn** (như nội dung tin nhắn sau khi đã bấm Gửi). Còn những trạng thái **tạm thời, thay đổi liên tục từng giây** như "đang gõ phím" hay "đang online" thì phải chạy trên **RAM bằng Socket.io và Redis**!

---

### ❓ Câu hỏi 2: "Luồng báo 'Đang gõ phím' và 'Đang Online' cụ thể chạy như thế nào?"
- **Luồng 1 - Báo "Đang gõ phím..." (Typing):**
  - Khi người A gõ chữ trong ô chat với người B -> Trình duyệt bắn tín hiệu qua **Socket.io** -> Máy chủ Socket.io chuyển thẳng tín hiệu đó sang cho màn hình của người B hiện dòng chữ *"Đang nhập..."* (không hề đụng vào Database).
  - *Xử lý tinh tế:* Nếu người A đang gõ dở mà bị rớt mạng hoặc tắt máy, phía người B có bộ đếm tự động: hễ sau **khoảng 5 giây** không thấy tín hiệu gõ phím mới gửi sang thì tự tắt dòng chữ *"Đang nhập..."* để không bị treo mãi trên màn hình.
- **Luồng 2 - Theo dõi ai đang Online (User Presence) bằng thời gian tự hủy (TTL) của Redis:**
  - Khi một người đang mở web, cứ mỗi **30 giây** trình duyệt sẽ gửi một tín hiệu nhỏ ("nhịp tim") lên báo là mình vẫn đang mở máy.
  - Server lưu trạng thái người đó *"Đang Online"* vào **Redis** kèm theo **thời gian tự động xóa là khoảng 75 giây (gọi là TTL)**. Cứ mỗi 30 giây nhận được nhịp tim thì hạn 75 giây lại được gia hạn mới.
  - Khi người dùng tắt máy hoặc đứt mạng đột ngột -> Không còn nhịp tim gửi lên nữa -> Đợi đúng 75 giây sau, dữ liệu trong Redis **tự động biến mất** -> Hệ thống tự chuyển người đó sang trạng thái **Offline** một cách cực kỳ chính xác!
- **Luồng 3 - Dùng Redis để đồng bộ khi chạy nhiều máy chủ Socket.io (Redis Pub/Sub):**
  - Khi hệ thống mở rộng chạy từ 2 máy chủ Socket.io trở lên: Người A có thể đang kết nối vào Máy 1, còn Người B lại kết nối vào Máy 2.
  - Nhờ đặt **Redis làm trạm phát thanh chung ở giữa (Pub/Sub)**, khi Máy 1 muốn gửi tin nhắn cho Người B, nó báo qua Redis để Máy 2 nhận được và đẩy xuống màn hình của Người B!

### 🗣️ Đi phỏng vấn trả lời như thế nào?
> *"Đối với hai tính năng là báo đang gõ phím (Typing) và theo dõi trạng thái hoạt động (Online Presence), vì đây là các trạng thái tạm thời thay đổi liên tục mỗi giây nên em không ghi vào MySQL để tránh làm quá tải Database, mà xử lý hoàn toàn trên RAM qua **Socket.io và Redis**.*
>
> *Cụ thể, với luồng **Typing**, khi người dùng gõ phím, sự kiện được truyền trực tiếp qua Socket.io tới người nhận để hiển thị ngay lập tức, kèm theo cơ chế tự tắt sau vài giây ở phía nhận nếu không có tín hiệu mới để tránh bị treo trạng thái khi người gõ mất mạng.*
>
> *Với luồng **Online Presence**, em lưu trạng thái online của người dùng vào **Redis kèm thời gian tự hết hạn (TTL khoảng 75 giây)**. Khi người dùng đang mở ứng dụng, định kỳ mỗi 30 giây client sẽ gửi tín hiệu heartbeat lên để làm mới thời hạn đó. Ngay khi người dùng đóng ứng dụng hoặc mất mạng, sau 75 giây bản ghi trong Redis tự động hết hạn và biến mất, giúp hệ thống chuyển trạng thái sang Offline rất chuẩn xác.*
>
> *Ngoài ra, Redis còn đóng vai trò làm cầu nối **Pub/Sub** ở giữa, giúp đồng bộ sự kiện giữa nhiều máy chủ Socket.io khi hệ thống chạy nhiều node."*

---

## 4. Tối ưu Nginx làm Trạm Điều Phối Trung Tâm (High-Performance Reverse Proxy)
**Trong CV ghi:**
- `Optimized Nginx as a high-performance Reverse Proxy.`

### ❓ Câu hỏi: "Em viết trong CV là đã tối ưu Nginx làm Reverse Proxy hiệu năng cao. Cụ thể em đã tối ưu những gì trên Nginx?"
Đừng đọc tên file cấu hình, hãy kể dõng dạc **5 việc thực tế** bạn đã làm trên Nginx theo đúng luồng gói tin đi từ ngoài vào trong:

1. **Thứ nhất - Phân luồng giao thông thông minh (Routing):**
   - Toàn bộ người dùng đi vào cổng HTTPS (443) của Nginx. Nginx sẽ nhìn vào yêu cầu để chia việc:
   - Nếu yêu cầu tải giao diện trang web -> đẩy sang dịch vụ **Frontend**.
   - Nếu là kết nối thời gian thực -> đẩy sang dịch vụ **Node.js Socket.io**.
   - Nếu là xử lý nghiệp vụ Backend -> đẩy sang **PHP-FPM** thông qua đường ống nội bộ trên Linux (**Unix Socket** — giúp giao tiếp trên cùng máy chủ nhanh hơn và ít độ trễ hơn so với đi qua cổng mạng TCP).
2. **Thứ hai - Giữ kết nối mở lâu dài cho WebSocket / Socket.io:**
   - Mặc định Nginx chỉ giữ kết nối 60 giây rồi tự cắt. Để Socket.io hoạt động mượt, bạn đã cấu hình cho phép **Nâng cấp kết nối từ HTTP lên WebSocket**, **Tắt bộ đệm gom dữ liệu (Buffering)** để có tin nhắn realtime nào là Nginx đẩy thẳng xuống người dùng ngay lập tức, và **Nâng thời gian chờ (Timeout) lên 24 tiếng** để kết nối không bị Nginx cắt ngang.
3. **Thứ ba - Chống lỗi 502 Bad Gateway cho PHP & Mở dung lượng tải Video:**
   - Khi Backend PHP trả về nhiều dữ liệu cookie/header, bộ đệm mặc định rất nhỏ của Nginx sẽ bị tràn và gây lỗi `502 Bad Gateway`. Bạn đã **tăng kích thước bộ đệm (FastCGI Buffer)** lên lớn hơn để triệt tiêu lỗi 502 này.
   - Đồng thời vì mạng xã hội có tính năng đăng video, bạn đã **mở rộng giới hạn dung lượng file tải lên** từ 1MB mặc định lên **512MB**.
4. **Thứ tư - Tăng tốc tải file tĩnh (Ảnh, CSS, JS) & Giảm tải ổ cứng:**
   - Đối với ảnh, video và giao diện tĩnh, Nginx trực tiếp lấy từ ổ cứng trả về luôn mà không làm phiền đến PHP hay Node.js.
   - Bạn gắn thêm nhãn **Cache trình duyệt dài hạn** để máy người dùng tự lưu lại ảnh/giao diện cho những lần vào sau, đồng thời **tắt việc ghi log truy cập đối với các file ảnh tĩnh** để ổ cứng server không bị tốn tài nguyên ghi hàng triệu dòng log ảnh mỗi ngày.
5. **Thứ năm - Bảo mật & Chuyển tiếp đúng địa chỉ IP thật của khách:**
   - Bạn đính kèm **địa chỉ IP thật của người dùng** vào gói tin trước khi chuyển vào cho PHP/Node.js bên trong (để bên trong biết đúng IP của từng khách mà chống spam và giới hạn tần suất gọi API).
   - Đồng thời **chặn hoàn toàn truy cập từ bên ngoài** vào các file cấu hình nhạy cảm (như file chứa mật khẩu `.env`, thư mục `.git`) và các thư mục mã nguồn nội bộ.

### 🗣️ Đi phỏng vấn trả lời như thế nào?
> *"Trong hệ thống của em, Nginx đứng ở đầu đón toàn bộ truy cập nên em tối ưu theo 5 điểm chính:*
> 1. **Một là phân luồng dịch vụ (Routing):** *Nginx chia tách rõ request giao diện về tầng Frontend, request `/socket.io` về tầng Node.js Realtime, còn request xử lý nghiệp vụ thì truyền qua **Unix Socket** xuống thẳng PHP-FPM để có tốc độ giao tiếp nội bộ nhanh nhất.*
> 2. **Hai là tối ưu riêng cho WebSocket:** *Em bật cơ chế nâng cấp kết nối lên WebSocket, tắt bộ đệm (`proxy_buffering off`) để các sự kiện realtime như chat và gọi video được đẩy đi tức thì không bị giữ lại, và tăng thời gian timeout lên để Nginx không tự ngắt kết nối của người dùng sau 60 giây mặc định.*
> 3. **Ba là tối ưu bộ đệm cho PHP và Upload:** *Em tăng dung lượng bộ đệm FastCGI để tránh lỗi `502 Bad Gateway` khi backend trả về header hoặc cookie lớn, đồng thời mở giới hạn dung lượng upload lên 512MB để người dùng đăng được video lên mạng xã hội.*
> 4. **Bốn là tự phục vụ File tĩnh và giảm tải Disk I/O:** *Các file ảnh, CSS, JS được Nginx trả trực tiếp kèm header Cache dài hạn cho trình duyệt, và em tắt ghi access log đối với các thư mục file tĩnh này để giảm tải việc đọc ghi ổ cứng.*
> 5. **Năm là Bảo mật hệ thống:** *Em cấu hình chuyển tiếp đúng IP gốc của khách hàng xuống cho backend để làm chống spam/rate-limit, và khóa truy cập hoàn toàn đối với các file ẩn nhạy cảm như `.env`, `.git` cũng như các thư mục mã nguồn nội bộ."*
# PHẦN 3: DỰ ÁN SOCIAL NETWORK - HIỂU BẢN CHẤT MAIL SERVER TỰ DỰNG & CI/CD TỰ ĐỘNG
> **Cách học để nhớ ngay:**
> Đã bỏ sạch toàn bộ tên file, tên biến, cờ lệnh rắc rối. Ở phần này chỉ có đúng **2 câu chuyện thực tế**:
> 1. Làm sao tự dựng một **Máy chủ gửi/nhận Email** mà khi gửi thư sang **Gmail** thì thư vào thẳng hộp thư chính (Inbox) chứ không bị ném vào mục Thư rác (Spam)?
> 2. Làm sao thiết kế một **Dây chuyền tự động đưa code mới lên Server (CI/CD)** để nếu code mới có bị lỗi thì trang web chính đang chạy vẫn an toàn 100% và tự quay về bản cũ?

---

## 1. Luồng Mail Server Tự Dựng (MX, SPF, DKIM, SSL/TLS, SMTP/IMAP)
**Trong CV ghi:**
- `Deployed and administered an self-hosted mail server: configured MX routing, SPF spam prevention, DKIM authentication, and SSL/TLS encryption for secure SMTP/IMAP communications.`

### 🔄 Hiểu bản chất: Tại sao tự dựng Mail Server gửi thư rất hay bị Gmail cho vào mục Spam?
Trên Internet, bất kỳ kẻ lừa đảo nào cũng có thể thuê một máy chủ rồi tự viết một lá thư ghi người gửi là `@ten-mien-cua-ban.com`.
Vì vậy, khi máy chủ Mail của bạn gửi một bức thư (ví dụ: thư báo mã OTP kích hoạt tài khoản hoặc đặt lại mật khẩu) sang cho người dùng **Gmail**, cổng bảo vệ của Gmail sẽ kiểm tra tên miền của bạn trên **DNS** qua **3 cửa kiểm tra danh tính** sau:

```text
[Máy chủ Mail của bạn] ──(Gửi bức thư đi qua đường truyền mã hóa SSL/TLS)──► [Cổng kiểm soát của GMAIL]
                                                                                       │
   ┌───────────────────────────────────────────────────────────────────────────────────┘
   ▼
[Cửa số 1: Kiểm tra địa chỉ IP gửi thư (Bản ghi SPF)]
Gmail tra cứu trên DNS của bạn: "Tôi vừa nhận được lá thư gửi ra từ địa chỉ IP này, IP này có đúng là máy chủ của anh không?"
──► Vì bạn đã khai báo bản ghi SPF ghi rõ địa chỉ IP server của mình, Gmail xác nhận: "Đúng máy chủ chính chủ rồi!".
   │
   ▼
[Cửa số 2: Kiểm tra con dấu chữ ký số niêm phong (Bản ghi DKIM)]
Gmail kiểm tra tiếp: "Nhưng làm sao chắc chắn bức thư này là thật và trên đường đi không bị ai sửa nội dung?"
──► Trước khi gửi thư đi, Mail Server của bạn đã dùng một Khóa Bí Mật để đóng một "Con dấu chữ ký số" (DKIM) lên bức thư.
──► Gmail lên DNS của bạn lấy Khóa Công Khai trong bản ghi DKIM để soi con dấu đó. Khớp 100% ──► "Thư thật và còn nguyên vẹn!".
   │
   ▼
[Cửa số 3: Kiểm tra chiều nhận thư ngược lại (Bản ghi MX)]
Gmail kiểm tra xem tên miền của bạn có khai báo máy chủ nhận thư (MX) đàng hoàng không.
──► Vượt qua cả 3 cửa ──► Bức thư được Gmail đưa thẳng vào Hộp thư chính (INBOX) của người dùng!
```

### 🧠 Giải thích 4 từ khóa bạn viết trong CV bằng 1 câu cực dễ nhớ:
1. **MX (Mail Exchanger):** Bản ghi trên DNS dùng cho **chiều nhận thư** — chỉ đường cho các hãng mail khác biết khi muốn gửi thư tới tên miền của mình thì phải chuyển về máy chủ nào.
2. **SPF (Sender Policy Framework):** Bản ghi trên DNS dùng để **chống giả mạo địa chỉ IP gửi thư** — liệt kê rõ chỉ có địa chỉ IP server của mình mới được phép gửi thư đi nhân danh tên miền này.
3. **DKIM (DomainKeys Identified Mail):** **Chữ ký số mật mã** đóng lên từng bức thư gửi đi (Server giữ khóa bí mật để ký, DNS công khai khóa công khai để người nhận kiểm tra), giúp chứng minh thư xuất phát từ đúng server của mình và không bị chỉnh sửa dọc đường.
4. **SMTP và IMAP có mã hóa SSL/TLS:**
   - **SMTP (Dịch vụ Postfix trên Linux):** Là giao thức dùng để **Gửi thư đi** (chạy trên cổng bảo mật 587 hoặc 465).
   - **IMAP (Dịch vụ Dovecot trên Linux):** Là giao thức dùng để **Mở hộp thư ra đọc và đồng bộ thư** về điện thoại/máy tính/webmail (chạy trên cổng bảo mật 993).
   - Bạn gắn chứng chỉ **SSL/TLS (Let's Encrypt)** vào cả hai dịch vụ này để toàn bộ mật khẩu và nội dung email khi truyền qua mạng đều được mã hóa an toàn.

### 🗣️ Khi đi phỏng vấn hỏi về Mail Server -> Trả lời đúng như sau:
> *"Trong dự án mạng xã hội của em, hệ thống cần gửi các email tự động như mã xác thực OTP, kích hoạt tài khoản, quên mật khẩu và cần hộp thư riêng theo tên miền. Để chủ động và tiết kiệm chi phí thuê dịch vụ bên ngoài, em đã tự dựng và quản trị một **Mail Server** trên Linux (dùng **Postfix** cho chiều gửi SMTP và **Dovecot** cho chiều nhận/đọc thư IMAP).*
>
> *Bài toán quan trọng nhất khi tự dựng Mail Server là làm sao để thư gửi đi vào thẳng hộp thư chính (Inbox) của Gmail chứ không bị rơi vào Spam. Em giải quyết qua 4 cấu hình:*
> - *Một là cấu hình bản ghi **MX** trên DNS trỏ thẳng về IP của máy chủ mail (để chế độ DNS Only trên Cloudflare để không bị chặn cổng mail).*
> - *Hai là cấu hình bản ghi **SPF** để khai báo rõ chỉ có địa chỉ IP server của mình mới có quyền gửi thư dưới tên miền này, chống kẻ khác giả mạo IP.*
> - *Ba là thiết lập **DKIM**: máy chủ mail sẽ dùng khóa bí mật để đóng một chữ ký số vào mỗi bức thư trước khi gửi đi, và Gmail ở đầu nhận sẽ đối chiếu với khóa công khai trên DNS để xác nhận bức thư là thật và không bị thay đổi nội dung.*
> - *Bốn là tích hợp chứng chỉ **SSL/TLS** vào cả chiều gửi SMTP và chiều nhận IMAP để mã hóa toàn bộ đường truyền email."*

---

## 2. Luồng CI/CD Tự Động Hóa Hoàn Toàn (Testing, Building & Deploying với GitHub Actions)
**Trong CV ghi:**
- `Fully automated CI/CD pipeline (testing, building, and deploying) to production.`

### 🔄 Hiểu bản chất: Tại sao luồng CI/CD của bạn được thiết kế thành 2 Giai Đoạn?
Hãy nghĩ đơn giản:
- Nếu lập trình viên vừa đẩy code mới lên GitHub mà hệ thống **đè thẳng code mới đó vào trang web chính đang có khách dùng ngay lập tức**, thì nhỡ code mới bị lỗi hoặc quá trình build bị thất bại giữa chừng -> **Trang web chính sẽ bị sập ngay lập tức!**
- Vì vậy, trong dự án này bạn thiết kế một **Dây chuyền CI/CD 2 Giai Đoạn cực kỳ an toàn**:
  - **Giai đoạn 1 (Thử nghiệm ở bản Tiền trạm / Staging trước):** Đưa code mới vào một bản chạy thử trên server để chạy Test tự động, Build thử và Kiểm tra sức khỏe trước.
  - **Giai đoạn 2 (Đưa sang Trang chính thức + Tự động quay lui nếu lỗi):** Chỉ khi bản Tiền trạm ở Giai đoạn 1 chạy ngon lành 100%, hệ thống mới tự động cập nhật bản code đó sang Trang chính thức. Và ở bất kỳ bước nào nếu có lỗi, hệ thống sẽ **tự động khôi phục (Auto-Rollback)** về phiên bản cũ ngay lập tức!

---

### 🔄 Sơ đồ Luồng CI/CD 5 Bước (Hiểu 5 bước này là bạn trả lời cực kỳ trôi chảy):

```text
[Bước 1: Đẩy Code lên nhánh chính & Xếp hàng tuần tự]
Khi code mới được gộp vào nhánh chính trên GitHub, GitHub Actions tự động kích hoạt.
Nó có cơ chế Xếp hàng đợi: nếu đang có 1 lượt deploy trước đó chạy chưa xong thì lượt mới phải đứng chờ, tuyệt đối không chạy đè lên nhau làm hỏng file trên server.
       │
       ▼
[Bước 2: Cập nhật & Chạy Test ở Môi trường Tiền trạm (Giai đoạn 1)]
GitHub Actions kết nối SSH vào Server và đưa code mới vào môi trường Tiền trạm trước:
  1. Ghi nhớ lại mã phiên bản cũ đang chạy tốt (để làm mốc khôi phục nếu cần).
  2. Chạy bộ Kiểm thử tự động (Unit Test) để kiểm tra các luồng xử lý sự kiện.
  3. Tải thư viện và tiến hành Build giao diện (trước khi build bản mới luôn cất bản build cũ sang một chỗ dự phòng).
       │
       ▼
[Bước 3: Chạy 3 bài Kiểm tra sức khỏe thực tế (Smoke Tests)]
Sau khi build xong ở môi trường Tiền trạm, hệ thống tự động gọi kiểm tra 3 bộ phận chính của web:
  - Một là gọi vào Trang chủ xem giao diện Web có hiển thị bình thường không?
  - Hai là gọi thử vào một API xem Backend PHP và Database MySQL có trả về dữ liệu chuẩn không?
  - Ba là gọi thử vào cổng Socket.io xem máy chủ Realtime có phản hồi kết nối không?
  ──► NẾU 1 TRONG 3 BỘ PHẬN NÀY LỖI: Dây chuyền dừng lại ngay lập tức, tự khôi phục bản Tiền trạm về như cũ và TUYỆT ĐỐI KHÔNG ĐỤNG VÀO TRANG CHÍNH!
       │
       ▼
[Bước 4: Chuyển code đã đạt chuẩn sang Trang Chính Thức (Giai đoạn 2)]
Khi cả 3 bài kiểm tra ở Bước 3 đều thành công 100%:
Dây chuyền mới tự động chuyển sang Giai đoạn 2 để đồng bộ bản code đã kiểm chứng đó sang thư mục Trang Chính Thức.
*(Khi đồng bộ code sang trang chính, hệ thống tự động bỏ qua/bảo vệ các file cấu hình mật khẩu và toàn bộ thư mục chứa ảnh, video mà người dùng đã đăng lên mạng xã hội).*
       │
       ▼
[Bước 5: Cập nhật dịch vụ ở Trang Chính & Tự động Rollback nếu có sự cố]
Tại Trang Chính Thức, hệ thống build lại giao diện, làm mới lại dịch vụ PHP, khởi động lại các tiến trình Node.js và chạy lại 3 bài Kiểm tra sức khỏe một lần nữa.
──► Nếu phát hiện bất kỳ lỗi nào: Hệ thống lập tức kích hoạt cơ chế Tự khôi phục (Rollback), lấy lại ngay bản build dự phòng và mã nguồn ổn định trước đó để người dùng không bị ảnh hưởng!
```

---

### 🧠 2 Câu hỏi phụ người phỏng vấn rất thích hỏi thêm về luồng CI/CD này:

#### Câu hỏi 1: "Làm thế nào mà khi bản mới bị lỗi, hệ thống của em lại khôi phục (Rollback) về bản cũ nhanh ngay lập tức được?"
- **Trả lời theo đúng nguyên lý:**
  > *"Vì trước khi chạy lệnh build bản mới, em không bao giờ xóa thẳng thư mục chứa bản build đang chạy cũ đi, mà chỉ đổi tên nó thành một bản dự phòng. Nếu quá trình build bản mới thất bại hoặc sau khi bật lên mà kiểm tra sức khỏe (Smoke Test) không đạt, hệ thống không cần mất hàng chục phút để tải lại hay build lại từ đầu, mà chỉ mất đúng 1 giây để đổi tên thư mục dự phòng đó quay trở lại làm bản chính thức và bật lại dịch vụ!"*

#### Câu hỏi 2: "Làm sao em bảo mật thông tin máy chủ và không làm mất dữ liệu ảnh/video của người dùng trong mỗi lần tự động deploy?"
- **Trả lời theo đúng nguyên lý:**
  > *"Về bảo mật, toàn bộ thông tin đăng nhập server và khóa kết nối SSH đều được lưu mã hóa trong mục **Secrets của GitHub Actions**, không lưu trong code. Còn ở trên server, khi đồng bộ code mới sang thư mục chạy chính bằng công cụ `rsync`, em luôn cấu hình danh sách loại trừ (exclude) để giữ nguyên các file cấu hình mật khẩu Database tại chỗ và giữ nguyên toàn bộ thư mục chứa ảnh/video do người dùng tải lên."*

---

### 🗣️ Khi đi phỏng vấn hỏi: *"Hãy mô tả luồng CI/CD pipeline mà em đã làm?"* -> Trả lời đúng như sau:
> *"Trong dự án này, em xây dựng dây chuyền CI/CD tự động hóa hoàn toàn bằng **GitHub Actions kết hợp với kịch bản Bash trên server**, thiết kế theo mô hình **Triển khai 2 giai đoạn có kiểm thử tự động và tự động Rollback**:*
>
> *Khi code mới được đẩy vào nhánh chính trên GitHub, đầu tiên pipeline sẽ xếp hàng đợi để đảm bảo các lượt deploy chạy tuần tự, không đè lên nhau.*
>
> *Ở **Giai đoạn 1**, GitHub Actions kết nối SSH vào server và triển khai code mới lên một môi trường Tiền trạm (Staging) trước. Tại đây nó tự động chạy Unit Test, cài đặt thư viện và build giao diện. Ngay sau khi build xong, kịch bản sẽ tự động bắn **3 bài kiểm tra sức khỏe (Smoke Tests)** vào cả 3 tầng của hệ thống: một là kiểm tra giao diện trang chủ có lên bình thường không, hai là kiểm tra API của PHP và MySQL có trả dữ liệu chuẩn không, và ba là kiểm tra kết nối tới máy chủ Realtime Socket.io.*
>
> *Chỉ khi môi trường Tiền trạm vượt qua toàn bộ 3 bài kiểm tra này, pipeline mới tự động bước sang **Giai đoạn 2** để đồng bộ bản code sạch đó sang môi trường Production chính thức (trong quá trình đồng bộ luôn bảo vệ các file cấu hình mật khẩu và thư mục chứa ảnh/video của người dùng). Sau đó hệ thống build giao diện, khởi động lại các tiến trình dịch vụ và chạy lại bộ kiểm tra sức khỏe một lần nữa.*
>
> *Điểm em tâm đắc nhất ở luồng này là cơ chế **Tự động khôi phục (Auto-Rollback)**: trước mỗi lần build em luôn giữ lại bản build cũ làm bản dự phòng. Nếu ở bất kỳ bước nào mà quá trình build hoặc bài kiểm tra sức khỏe bị thất bại, kịch bản sẽ tự động hoàn trả lại ngay bản build dự phòng và mã nguồn của phiên bản ổn định trước đó để hệ thống không bị gián đoạn."*
# PHẦN 4: PERSONAL PROJECT - HIỂU BẢN CHẤT CỤM DOCKER SWARM, LƯU TRỮ NFS & GIÁM SÁT PROMETHEUS/GRAFANA
> **Cách học để nhớ ngay:**
> Đã bỏ sạch mọi tên biến, cú pháp file hay các thông số rắc rối. Ở phần này bạn chỉ cần nắm đúng **1 câu chuyện nâng cấp hệ thống gồm 3 bước**:
> 1. **Bước 1 (Chia tải ra nhiều máy chủ):** Đưa mạng xã hội từ 1 máy chủ đơn lẻ lên chạy trên **một cụm nhiều máy chủ (Docker Swarm)** để không bao giờ bị sập toàn bộ khi 1 máy hỏng.
> 2. **Bước 2 (Dùng chung kho lưu trữ file):** Khi chạy nhiều máy chủ thì làm sao người dùng đăng bức ảnh ở Máy 1 mà Máy 2 vẫn mở xem được bức ảnh đó? -> Dùng ổ đĩa mạng dùng chung **NFS**.
> 3. **Bước 3 (Giám sát tự động & Báo động qua Telegram):** Khi có nhiều máy chủ thì làm sao biết máy nào sắp hết RAM, đầy ổ cứng hay bị sập để xử lý kịp thời? -> Dùng **Prometheus + Grafana + Node Exporter** và bắn tin nhắn cảnh báo về **Telegram Bot**!

---

## 1. Luồng Cụm Nhiều Máy Chủ Với Docker Swarm
**Trong CV ghi:**
- `Architected and deployed a multi-node production cluster using Docker Swarm.`

### 🔄 Hình dung cụm Docker Swarm trong 30 giây:
Trước đây toàn bộ trang web của bạn đặt trên **1 máy chủ duy nhất**. Nếu máy đó bị hỏng ổ cứng, đứt mạng hoặc quá tải RAM là cả trang web sập hoàn toàn.
Khi bạn dùng **Docker Swarm**, bạn gom nhiều máy chủ lại thành **1 đội (Cluster)** gồm 2 vai trò:
- **Máy Quản lý (Manager Node - Bộ não của cả cụm):** Đứng chỉ huy, nắm danh sách tất cả các máy trong cụm, phân chia công việc xuống cho các máy con, và liên tục kiểm tra xem các máy con có còn sống không.
- **Các Máy Thực thi (Worker Nodes - Tay chân chạy ứng dụng):** Nhận lệnh từ Máy Quản lý để chạy các bản sao (Replicas) của trang web, PHP, Node.js.

---

### ❓ 4 Câu hỏi người phỏng vấn chắc chắn sẽ hỏi về Docker Swarm & Cách trả lời dễ hiểu nhất:

#### Câu hỏi 1: "Tại sao em lại đưa dự án lên cụm Docker Swarm, và tại sao chọn Docker Swarm mà không phải Kubernetes (K8s)?"
- **Hiểu bản chất:**
  - Nếu dùng **Kubernetes (K8s)** cho một cụm vừa và nhỏ (vài máy chủ VPS), thì riêng bộ máy quản lý của K8s đã ngốn mất gần **2GB RAM và 2 nhân CPU** trước khi kịp chạy ứng dụng của mình, và cấu hình rất cồng kềnh.
  - Còn **Docker Swarm** thì có sẵn ngay bên trong Docker, **nhẹ hơn rất nhiều (hầu như không tốn thêm RAM cho bộ máy quản lý)**, nhưng vẫn có đủ mọi tính năng quan trọng nhất cho môi trường thật: tự động chia tải giữa các máy, tự động cứu hộ khi 1 máy chết, và cập nhật phiên bản mới không gây gián đoạn.
- **🗣️ Trả lời phỏng vấn:**
  > *"Em đưa dự án lên cụm nhiều máy chủ là để giải quyết điểm yếu khi chạy trên 1 server đơn lẻ: nếu server đó gặp sự cố thì toàn bộ hệ thống bị sập. Khi chuyển sang cụm **Docker Swarm**, các dịch vụ Web, Backend và Realtime được đóng gói thành container và chạy nhiều bản sao (replicas) rải trên nhiều máy chủ khác nhau.*
  > *Lý do em chọn Docker Swarm thay vì Kubernetes cho quy mô này là vì Docker Swarm được tích hợp sẵn ngay trong Docker, cực kỳ nhẹ, không tốn hàng GB RAM cho bộ máy quản lý như K8s nhưng vẫn giải quyết trọn vẹn các bài toán cốt lõi: cân bằng tải tự động, tự chuyển container sang máy khác khi một máy bị sập, và cập nhật phiên bản mới mà không gây downtime."*

---

#### Câu hỏi 2: "Trong Docker Swarm, khi 1 máy Worker bị sập nguồn đột ngột hoặc khi cập nhật phiên bản mới thì luồng tự xử lý của nó diễn ra thế nào?"
- **Luồng 1 - Tự động cứu hộ khi 1 máy bị sập (Self-healing):**
  - Giả sử bạn cài đặt cho dịch vụ Web phải luôn duy trì **3 bản sao (3 Replicas)** chạy trên các máy Worker.
  - Đột nhiên **Máy Worker số 2** bị mất điện sập nguồn (làm chết mất 1 bản sao đang nằm trên máy đó, chỉ còn lại 2 bản sao).
  - Ngay lập tức, **Máy Quản lý (Manager Node)** không thấy Máy Worker 2 báo cáo tín hiệu sống nữa -> Nó tự động ra lệnh cho **Máy Worker số 1 hoặc số 3** còn sống khởi động thêm 1 bản sao mới bù vào cho đủ 3 bản sao như cũ! Người dùng đang lướt web không hề biết có 1 máy chủ vừa bị hỏng!
- **Luồng 2 - Cập nhật phiên bản mới không làm sập web (Rolling Update):**
  - Khi bạn có bản code mới cần cập nhật cho 3 bản sao đang chạy: Swarm không tắt cả 3 cái cùng lúc, mà nó **tắt từng cái một**.
  - Nó tắt bản sao số 1 -> bật bản mới lên -> kiểm tra xem bản mới chạy tốt chưa (trong lúc đó bản sao số 2 và số 3 vẫn đang tiếp khách bình thường). Khi bản số 1 chạy tốt rồi nó mới nâng cấp tiếp bản số 2, số 3. Nếu bản mới bị lỗi không chạy được, nó **tự động dừng lại và quay về bản cũ (Rollback)**!

---

#### Câu hỏi 3: "Làm sao các container nằm ở các máy chủ vật lý khác nhau lại nói chuyện được với nhau, và người dùng gọi vào máy nào trong cụm?" (Luồng Mạng trong Swarm)
Chỉ cần hiểu **2 cơ chế mạng tự động** của Docker Swarm:
1. **Mạng ảo xuyên máy chủ (Overlay Network):** Swarm tự tạo một mạng nội bộ ảo nối tất cả các máy chủ trong cụm lại với nhau. Nhờ đó, container Nginx nằm ở **Máy số 1** có thể gọi thẳng sang container PHP hay Node.js nằm ở **Máy số 2** chỉ bằng tên dịch vụ, y hệt như đang nằm chung trên một máy!
2. **Cân bằng tải ở mọi cửa vào (Ingress Routing Mesh):** Khi bạn mở cổng Web trên cụm Swarm, người dùng truy cập vào địa chỉ IP của **bất kỳ máy nào trong cụm**, lớp mạng của Swarm cũng tự động đón nhận và chia đều lượt truy cập đó đến các container đang chạy trên khắp các máy trong cụm.

---

#### Câu hỏi 4: "Nếu muốn có nhiều Máy Quản lý (Manager Nodes) để dự phòng thì tại sao số lượng Máy Quản lý luôn phải là SỐ LẺ (1, 3, hoặc 5 máy)?"
- **Hiểu bản chất (Luật bầu cử quá bán > 50%):**
  - Các Máy Quản lý dùng cơ chế bỏ phiếu theo số đông (**thuật toán Raft**) — phải có **hơn một nửa số máy (> 50%)** đồng ý thì cả cụm mới ra quyết định được.
  - Nếu có **3 Máy Quản lý**: 1 máy bị hỏng, còn lại 2 máy sống (chiếm 2/3, tức 66% > 50%) -> Cụm vẫn đủ phiếu quá bán để hoạt động bình thường!
  - Nhưng nếu để số chẵn là **2 Máy Quản lý**: Khi 1 máy hỏng, chỉ còn 1 máy (chiếm 1/2, tức đúng 50%, **không lớn hơn 50%**) -> Không đủ phiếu quá bán nên cả cụm dừng điều khiển luôn! Vì vậy luôn phải đặt số lượng Manager là số lẻ (1, 3 hoặc 5).

---

## 2. Luồng Lưu Trữ Dùng Chung Với NFS (Network File System)
**Trong CV ghi:**
- `Configured shared persistent storage using NFS (Network File System) mounted across Manager and Worker nodes.`

### 🔄 Hiểu bản chất: Tại sao chạy cụm nhiều máy chủ Docker Swarm lại BẮT BUỘC phải có ổ đĩa mạng NFS?
Hãy kể cho người phỏng vấn nghe **tình huống đăng ảnh lên mạng xã hội** này:
1. **Nếu KHÔNG có NFS (Mỗi máy chủ tự lưu vào ổ cứng riêng của máy đó):**
   - Người dùng A đăng một bức ảnh lên mạng xã hội -> Cụm Swarm đẩy lượt đăng đó vào **Máy số 1** -> Bức ảnh được lưu nằm trên ổ cứng của **Máy số 1**.
   - Ngay sau đó, Người dùng B lướt trang web để xem bức ảnh đó -> Cụm Swarm lại chia lượt xem của B sang **Máy số 2** -> **Máy số 2** tìm trong ổ cứng của nó thì không hề có bức ảnh kia -> **Báo lỗi mất ảnh (404 Not Found)!**
2. **Khi CÓ NFS (Một kho lưu trữ chung gắn cho tất cả các máy trong cụm):**
   - Bạn chọn một máy chủ trung tâm để dựng **Kho lưu trữ NFS (NFS Server)** và chia sẻ thư mục chứa dữ liệu qua mạng nội bộ (Private LAN) cho tất cả các máy Manager và Worker trong cụm.
   - Các máy con trong cụm đều gắn (mount) thư mục mạng đó vào máy mình và nối vào cho các Docker Container sử dụng.
   - **Kết quả:** Container ở **Máy số 1** vừa lưu bức ảnh xuống là ngay lập tức Container ở **Máy số 2, Máy số 3** đều nhìn thấy và mở được bức ảnh đó luôn! Kể cả khi một container ở Máy 1 bị tắt và chuyển sang Máy 2, toàn bộ file dữ liệu của nó vẫn còn nguyên vẹn 100%!

### 💡 Câu hỏi phụ hay gặp: "Vậy có nên đặt cả dữ liệu gốc của Database MySQL cho nhiều máy cùng ghi chung vào ổ mạng NFS không?"
- **Cách trả lời cực kỳ ghi điểm:**
  > *"Dạ không nên ạ! Ổ mạng NFS rất tuyệt vời để dùng chung cho các **file ảnh, video người dùng tải lên (Media files)**, file cấu hình chung hoặc dùng làm nơi chứa các **bản sao lưu (Backup)**. Còn đối với Database như **MySQL**, nó đòi hỏi tốc độ đọc/ghi ổ cứng cực nhanh và cơ chế khóa dữ liệu rất khắt khe; nếu ghi trực tiếp qua mạng NFS sẽ bị độ trễ mạng làm chậm và dễ gây lỗi dữ liệu. Vì vậy với MySQL, em cấu hình cố định cho nó chạy trên ổ cứng SSD cục bộ của một máy chủ chuyên trách trong cụm, còn ổ NFS dùng để đồng bộ thư mục ảnh/video của các máy Web và lưu các bản sao lưu Database hàng ngày."*

### 🗣️ Khi đi phỏng vấn hỏi về NFS -> Trả lời đúng như sau:
> *"Khi em chuyển dự án mạng xã hội lên chạy trên nhiều máy chủ bằng Docker Swarm, vấn đề lớn nhất phát sinh là đồng bộ file: nếu người dùng đăng một bức ảnh mà request rơi vào Máy Worker 1 thì file ảnh đó chỉ nằm trên ổ cứng của Máy 1; khi người khác tải trang xem ảnh mà request rơi sang Máy Worker 2 thì sẽ bị lỗi không tìm thấy ảnh.*
>
> *Để giải quyết triệt để, em triển khai hệ thống lưu trữ mạng **NFS (Network File System)** giữa Manager và các Worker nodes:*
> - *Em dựng **NFS Server** tại máy chủ trung tâm, chia sẻ thư mục lưu trữ qua mạng nội bộ với chế độ đọc/ghi đồng bộ và khóa tường lửa chỉ cho phép đúng địa chỉ IP của các máy trong cụm Swarm được phép kết nối.*
> - *Trên tất cả các máy Worker, em cấu hình **NFS Client** tự động gắn (mount) thư mục mạng đó ngay khi máy khởi động và kết nối vào Volume của các container Web/Backend.*
> - *Nhờ vậy, dù container chạy ở bất kỳ máy chủ nào trong cụm thì tất cả đều đọc và ghi chung vào một kho lưu trữ duy nhất, đảm bảo dữ liệu luôn đồng nhất và không bị mất khi container di chuyển giữa các node."*

---

## 3. Luồng Giám Sát Tập Trung & Cảnh Báo Qua Telegram Bot (Prometheus, Grafana, Node Exporter)
**Trong CV ghi:**
- `Implemented a centralized observability stack using Prometheus, Grafana, and Node Exporter, configured automated real-time incident alerting via a Telegram Bot`

### 🔄 Hình dung luồng giám sát 4 bước (Giống như hệ thống khám sức khỏe & báo động tự động):

```text
[Bước 1: Gắn "Nhiệt kế" lên từng máy chủ] ──► NODE EXPORTER
Trên tất cả các máy trong cụm (cả Manager lẫn các Worker), mỗi máy đều chạy 1 công cụ nhẹ tên là Node Exporter.
Nhiệm vụ của nó là liên tục đo: CPU đang dùng bao nhiêu %, RAM còn trống bao nhiêu, Ổ cứng & ổ NFS còn bao nhiêu GB, Mạng nhanh hay chậm.
       │
       ▲ (Cứ mỗi 15 giây, Prometheus chủ động đi "Thu gom / PULL" số liệu về)
       │
[Bước 2: Thu gom, Lưu trữ & Kiểm tra ngưỡng nguy hiểm] ──► PROMETHEUS
Máy chủ Prometheus cứ đều đặn 15 giây một lần sẽ tự đi hỏi từng máy để lấy số liệu về cất vào kho lưu trữ theo thời gian.
Đồng thời Prometheus liên tục so sánh số liệu đó với các Luật Cảnh Báo xem có máy nào đang gặp nguy hiểm không.
       │
       ├────────────────────────────────────────────────┐
       ▼ (Nhánh hiển thị)                               ▼ (Nhánh báo động khi vượt ngưỡng!)
[Bước 3: Vẽ biểu đồ trực quan] ──► GRAFANA        [Bước 4: Bắn tin nhắn báo động] ──► TELEGRAM BOT
Grafana lấy số liệu từ Prometheus để vẽ thành     Khi phát hiện 1 máy bị sập hoặc CPU / RAM / Ổ cứng
các bảng biểu đồ trực quan theo thời gian thực    vượt mức nguy hiểm (> 85%) ──► Lập tức bắn tin nhắn
giúp kỹ sư nhìn thấy toàn cảnh sức khỏe cả cụm.   cảnh báo vào nhóm Telegram trên điện thoại!
```

### 🧠 3 Câu hỏi người phỏng vấn hay hỏi xoáy vào luồng Giám sát này:

#### Câu hỏi 1: "Làm sao để khi cụm Docker Swarm có 3 máy, hay sau này thêm máy thứ 4, thứ 5 thì máy nào cũng tự động có công cụ đo Node Exporter?"
- **Cách trả lời ăn điểm:**
  > *"Trong Docker Swarm có hai chế độ chạy container: một là chạy theo số lượng bản sao cố định, hai là **chế độ phủ toàn cụm (Global Mode)**. Đối với **Node Exporter**, em cấu hình cho nó chạy ở chế độ **Global Mode**: nhờ đó Docker Swarm tự động đảm bảo cứ mỗi máy chủ trong cụm là luôn có đúng 1 container Node Exporter chạy trên máy đó. Ngay cả khi sau này em ghép thêm một máy chủ Worker mới vào cụm, Swarm cũng tự động cài luôn 1 Node Exporter lên máy mới đó mà không cần cài tay!"*

#### Câu hỏi 2: "Prometheus lấy dữ liệu từ các máy về theo cơ chế Đẩy lên (PUSH) hay Kéo về (PULL)?"
- **Cách trả lời:**
  > *"Prometheus hoạt động theo cơ chế **PULL (Chủ động kéo về)**: các máy con chạy Node Exporter chỉ việc đo thông số của máy mình rồi mở sẵn ở một cổng nội bộ, còn máy chủ **Prometheus** cứ định kỳ mỗi 15 giây sẽ chủ động gọi tới từng máy con để kéo bảng số liệu đó về lưu trữ."*

#### Câu hỏi 3: "Em cài đặt những ngưỡng cảnh báo (Alerts) cụ thể nào để bắn về Telegram Bot, và làm sao để không bị báo động giả làm phiền?"
Hãy kể rành mạch **4 cảnh báo quan trọng nhất** này:
1. **Một là Cảnh báo Sập máy chủ (Node Down):** Khi Prometheus gọi vào một máy chủ mà không thấy phản hồi liên tục trong **1 phút** -> Bắn tin nhắn báo ngay máy đó đã mất kết nối.
2. **Hai là Cảnh báo Quá tải CPU:** Khi CPU của một máy vượt quá **85%**.
   - **Cách chống báo động giả:** Không bao giờ cài kiểu *"vừa chạm 85% trong 1 giây là báo ngay"* (vì lúc hệ thống xử lý tác vụ nặng hoặc build code thì CPU vọt lên vài giây rồi tự hạ xuống là bình thường). Bạn cài điều kiện **"phải vượt quá 85% kéo dài liên tục trong hơn 2 đến 5 phút"** thì mới bắn tin nhắn Telegram!
3. **Ba là Cảnh báo Sắp hết RAM:** Khi lượng **RAM thực tế còn dùng được** của máy chủ tụt xuống dưới **15%** (tức đã dùng trên 85%) kéo dài trên **2 phút**.
4. **Bốn là Cảnh báo Sắp đầy Ổ cứng hoặc Ổ mạng NFS:** Khi dung lượng trống còn dưới **15%** -> Báo sớm về Telegram để kỹ sư vào dọn log hoặc mở rộng ổ đĩa trước khi ổ đầy 100% gây sập Database.
- *(Khi sự cố đã được xử lý xong và chỉ số hạ xuống mức an toàn, Telegram Bot cũng tự động gửi thêm 1 tin nhắn báo **"Đã khôi phục bình thường - RESOLVED"** vào nhóm chat).*

### 🗣️ Khi đi phỏng vấn hỏi về Prometheus, Grafana & Telegram Alerting -> Trả lời đúng như sau:
> *"Khi hệ thống chạy trên một cụm nhiều máy chủ Docker Swarm, em không thể ngồi SSH vào từng máy để kiểm tra thủ công được nên đã dựng hệ thống giám sát tập trung bằng **Prometheus, Grafana, Node Exporter và cảnh báo qua Telegram Bot**:*
>
> *Luồng hoạt động của hệ thống đi qua 3 chặng:*
> - *Chặng đầu tiên là **Thu thập thông số ở từng máy**: Em triển khai **Node Exporter** trên cụm Swarm ở chế độ **Global Mode**, đảm bảo mọi máy chủ trong cụm (cả Manager và các Worker) đều tự động chạy 1 agent đo thông số CPU, RAM, ổ cứng và lưu lượng mạng của máy đó.*
> - *Chặng thứ hai là **Lưu trữ và Hiển thị**: Máy chủ **Prometheus** hoạt động theo cơ chế **PULL**, cứ mỗi 15 giây sẽ chủ động đi thu gom số liệu từ tất cả các Node Exporter về lưu theo chuỗi thời gian. Phía trên, em dùng **Grafana** kết nối vào Prometheus để vẽ bảng điều khiển theo dõi sức khỏe của toàn bộ cụm theo thời gian thực.*
> - *Chặng thứ ba là **Cảnh báo tự động qua Telegram**: Em thiết lập các luật cảnh báo cho 4 trường hợp nguy hiểm: khi một máy chủ mất kết nối quá 1 phút, khi CPU hoặc RAM thực dùng vượt quá 85% kéo dài liên tục trên 2 phút (đặt độ trễ 2 phút để chống báo động giả khi tài nguyên chỉ tăng đột biến trong vài giây), và khi dung lượng ổ cứng hoặc ổ NFS còn trống dưới 15%. Khi vi phạm các ngưỡng này, hệ thống sẽ tự động gọi API của **Telegram Bot** để bắn tin nhắn cảnh báo ngay lập tức vào nhóm chat vận hành, ghi rõ máy nào đang bị lỗi gì, và tự động báo lại khi sự cố đã được khắc phục."*
# PHẦN 5: TỔNG HỢP LUỒNG KIẾN THỨC NỀN TẢNG (SKILLS) & CHIẾN THUẬT ÔN 48 GIỜ
> **Mục tiêu Phần 5:**
> Nắm gọn bản chất các câu hỏi kiến thức nền tảng (Docker cơ bản, cách vận hành PHP/Node.js trên Linux) mà không cần học vẹt, cùng với bản tóm tắt **"10 Luồng Cốt Lõi Trong Toàn Bộ CV"** để đọc nhẩm trong 5 phút trước khi bước vào phòng phỏng vấn!

---

## 1. Luồng kiến thức nền tảng về Docker (Chắc chắn sẽ bị hỏi trong mục `SKILLS`)

### 🐳 Câu 1: "Khi viết Dockerfile để đóng gói ứng dụng, làm thế nào để Image nhẹ nhất và build nhanh nhất?"
Không cần đọc code, chỉ cần hiểu **3 nguyên tắc luồng đóng gói**:
1. **Chọn nhân hệ điều hành tối giản (Alpine Linux):** Thay vì dùng bản Ubuntu đầy đủ nặng gần 1GB làm nền, mình chọn bản rút gọn **Alpine** (chỉ nặng vài chục MB, chỉ chứa đúng những gì cần để chạy PHP hoặc Node.js).
2. **Đóng gói 2 bước (Multi-stage Build — Bước xây dựng riêng, Bước chạy thật riêng):**
   - *Bước 1 (Phòng Chế tạo):* Đưa toàn bộ mã nguồn và các công cụ biên dịch nặng nề vào để chạy lệnh `build`, tạo ra thư mục sản phẩm cuối cùng đã nén gọn.
   - *Bước 2 (Đóng hộp đem chạy):* Lấy một cái hộp (Image) mới tinh và sạch sẽ, **chỉ nhặt đúng thư mục sản phẩm vừa tạo ra ở Bước 1 bỏ vào**, vứt bỏ toàn bộ rác và bộ công cụ biên dịch ở Bước 1 đi. Nhờ vậy dung lượng Image giảm từ hơn 1GB xuống chỉ còn hơn 100MB!
3. **Tận dụng bộ nhớ đệm từng lớp (Layer Caching) để build nhanh:**
   - Docker đóng gói theo từng lớp từ trên xuống dưới; lớp nào không thay đổi thì lần sau nó dùng lại luôn chứ không chạy lại.
   - Vì file danh sách thư viện (`package.json` / `composer.json`) rất ít khi thay đổi, còn code của mình thì sửa hàng ngày -> Mình luôn **đưa file danh sách thư viện vào cài đặt ở lớp bên trên trước**, rồi mới **đưa code ứng dụng vào ở lớp bên dưới sau**. Nhờ đó những lần sửa code sau không phải chờ tải lại thư viện từ đầu, tốc độ build giảm từ 5 phút xuống chỉ còn 15-20 giây!

---

### 🐳 Câu 2: "Làm sao các Container nói chuyện được với nhau và làm sao giữ lại dữ liệu khi xóa Container?"
1. **Luồng giao tiếp mạng giữa các Container:**
   - Khi đặt các container vào cùng một **Mạng nội bộ ảo của Docker (Docker Network / Overlay Network)**, Docker cung cấp sẵn một danh bạ tên miền nội bộ. Container Nginx chỉ cần gọi thẳng theo **tên dịch vụ** (ví dụ gọi sang `php-fpm` hoặc `redis`) mà không cần quan tâm địa chỉ IP của container đó đang là bao nhiêu.
2. **Luồng giữ dữ liệu bền vững (Docker Volume vs Bind Mount):**
   - Bản chất một Container giống như một căn phòng thuê tạm: khi xóa hoặc nâng cấp Container lên bản mới, mọi file ghi tạm bên trong nó sẽ biến mất.
   - Vì vậy, mọi dữ liệu cần giữ lâu dài (như dữ liệu Database, file ảnh/video người dùng tải lên) phải được dẫn ra ngoài thông qua **Volume** (hoặc gắn vào ổ đĩa mạng **NFS** khi chạy cụm nhiều máy chủ Docker Swarm). Khi Container cũ bị xóa đi và Container mới bật lên, nó chỉ việc cắm lại vào đúng cái Volume đó là toàn bộ dữ liệu cũ vẫn còn nguyên!

---

## 2. Luồng vận hành ứng dụng PHP & Node.js trên Server Production

### 🐘 Câu 3: "Luồng chạy của một ứng dụng PHP + Node.js trên Linux Production khác gì so với lúc chạy thử trên máy cá nhân?"
Hãy nhớ **3 điểm khác biệt về luồng vận hành**:
1. **Nginx không trực tiếp chạy PHP, mà chuyển cho PHP-FPM:**
   - Nginx chỉ giỏi đón khách và trả file tĩnh (ảnh, CSS, JS). Khi gặp yêu cầu xử lý logic PHP, Nginx chuyển qua đường ống nội bộ cho dịch vụ **PHP-FPM** (một đội ngũ các tiến trình PHP luôn đứng chờ sẵn để xử lý rồi trả kết quả lại cho Nginx).
   - Để PHP chạy nhanh trên Production, mình bật bộ nhớ đệm mã máy (**OPcache**): giúp PHP dịch code ra mã máy 1 lần rồi cất luôn trên RAM, các lượt truy cập sau lấy thẳng từ RAM ra chạy chứ không phải đọc lại file code từ ổ cứng nữa.
2. **Các dịch vụ Node.js (Frontend SSR & Socket.io) phải có người trông coi (PM2 / Docker):**
   - Không ai chạy lệnh `node` trần trên cửa sổ dòng lệnh cả (vì tắt cửa sổ hoặc gặp lỗi là nó tắt luôn).
   - Trên máy chủ đơn, mình dùng trình quản lý **PM2** (hoặc khi lên cụm thì dùng **Docker Swarm**) để luôn canh chừng: nếu tiến trình Node.js bị sập hoặc ngốn quá giới hạn RAM, nó sẽ tự động khởi động lại ngay trong 1 giây, và tự động bật lại khi máy chủ khởi động lại.
3. **Các công việc nặng phải đẩy sang Tiến trình chạy ngầm (Background Worker):**
   - Những việc tốn thời gian như gửi thông báo đẩy (Push Notification) hay gửi hàng loạt Email không bao giờ bắt người dùng phải đứng chờ trên trình duyệt.
   - Khi người dùng bấm nút, PHP chỉ ghi nhận vào hàng đợi rồi trả lời *"Thành công"* ngay lập tức cho người dùng mượt mà; còn ở phía sau sẽ có một **Tiến trình chạy ngầm (Systemd Worker)** âm thầm lấy công việc đó ra xử lý.

---

## 3. 🎯 BẢNG TÓM TẮT "10 LUỒNG CỐT LÕI TRONG TOÀN BỘ CV"
*(Đọc bảng này trên điện thoại 15 phút trước giờ phỏng vấn — đây là toàn bộ tấm bản đồ trong đầu bạn!)*

| STT | Mục trong CV | Chỉ cần nhớ đúng Luồng 3 Bước này để kể |
| :--- | :--- | :--- |
| **1** | **Từ Fullstack sang DevOps** | **1.** Làm Fullstack hiểu rõ code chạy thế nào ──► **2.** Ở công ty trực tiếp gánh luôn việc đưa code lên server thật (DNS, SSL, Nginx, LiveKit, Mail, CI/CD) ──► **3.** Đam mê hạ tầng nên học sâu thêm Docker Swarm, NFS, Monitoring để chuyển hẳn sang DevOps (lợi thế: hiểu cả code lẫn hệ thống nên tìm lỗi cực nhanh). |
| **2** | **Luồng DNS & Cloudflare** | **1.** Trỏ tên miền về IP server bằng bản ghi **A**, bí danh dùng **CNAME**, mail dùng **MX & TXT** ──► **2.** Với Web HTTP/HTTPS: bật **Proxy (mây cam)** để giấu IP thật và chống DDoS ──► **3.** Với Mail Server và gọi video LiveKit (UDP): bắt buộc tắt sang **DNS Only (mây xám)** để không bị Cloudflare chặn cổng. |
| **3** | **Luồng SSL Let's Encrypt** | **1.** Certbot trên server xin cấp SSL ──► **2.** Let's Encrypt đặt 1 mã kiểm tra vào cổng 80 của web rồi từ ngoài gọi vào tên miền xem có đọc đúng mã đó không (xác minh đúng chủ) ──► **3.** Cấp chứng chỉ 90 ngày, có hẹn giờ tự động gia hạn khi còn dưới 30 ngày và `reload` Nginx không gây gián đoạn. |
| **4** | **Luồng Gọi Video LiveKit + Socket.io + Webhook** | **1. Báo hiệu (Signaling):** A bấm gọi -> PHP lưu DB -> nhờ **Socket.io** rung chuông màn hình B -> B nghe máy -> PHP cấp vé **JWT Token**.<br>**2. Truyền hình/tiếng (Media):** A và B cầm vé vào máy chủ **LiveKit (kiến trúc SFU)** — mỗi người chỉ gửi 1 luồng lên để SFU chia cho cả nhóm.<br>**3. Đứt mạng đột ngột:** LiveKit bắn **Webhook** ngược về PHP để tự đóng cuộc gọi (có kiểm tra mã sự kiện chống xử lý trùng lặp). |
| **5** | **Luồng Typing & Online Presence (Redis + Socket.io)** | **1. Nguyên tắc:** Không ghi trạng thái tạm thời mỗi giây vào MySQL kẻo sập DB.<br>**2. Đang gõ phím (Typing):** Truyền thẳng qua phòng **Socket.io**, phía nhận tự tắt sau 5 giây nếu không thấy gõ tiếp.<br>**3. Trạng thái Online:** Lưu vào **Redis trên RAM với hạn tự hủy (TTL ~ 75s)**, máy khách gửi nhịp tim mỗi 30s để gia hạn; khi mất mạng 75s sau Redis tự xóa là thành Offline. Dùng thêm **Redis Pub/Sub** để đồng bộ khi chạy nhiều máy chủ Socket.io. |
| **6** | **Luồng Tối ưu Nginx Reverse Proxy** | **1. Chia đường:** Web đẩy về Nuxt, `/socket.io/` đẩy về Node.js, PHP đẩy qua đường ống nội bộ **Unix Socket** về PHP-FPM, file ảnh tĩnh Nginx tự trả kèm Cache dài hạn.<br>**2. Giữ ống WebSocket:** Bật `Upgrade` kết nối, tắt bộ đệm (`proxy_buffering off`), nâng thời gian chờ lên 24h.<br>**3. Chống lỗi 502 & Bảo mật:** Nâng bộ đệm FastCGI (`64KB`) cho PHP, mở giới hạn tải video `512MB`, đính kèm IP thật của khách và chặn truy cập file ẩn `.env`, `.git`. |
| **7** | **Luồng Mail Server tự dựng không vào Spam** | **1.** Dùng **Postfix** (gửi thư SMTP cổng 587/465) và **Dovecot** (đọc thư IMAP cổng 993) có bọc mã hóa **SSL/TLS**.<br>**2.** Khai báo **SPF** trên DNS: xác nhận IP server của mình là người gửi hợp pháp.<br>**3.** Khai báo **DKIM**: đóng dấu chữ ký số mật mã vào từng bức thư để Gmail kiểm tra thư chính chủ và nguyên vẹn 100% -> Vào thẳng Inbox! |
| **8** | **Luồng CI/CD 2 Giai đoạn & Tự động Rollback** | **1. Giai đoạn 1 (Tiền trạm):** Đẩy code lên nhánh `main` -> Xếp hàng tuần tự -> SSH vào server cập nhật môi trường Tiền trạm -> Chạy Test tự động -> Build giao diện -> Bắn **3 bài kiểm tra sức khỏe (Smoke Test)** vào Giao diện, API PHP/MySQL và Socket.io.<br>**2. Giai đoạn 2 (Trang chính):** Chỉ khi Tiền trạm qua hết 3 bài test mới đồng bộ code sang Trang chính (bảo vệ file cấu hình & thư mục ảnh người dùng).<br>**3. Tự khôi phục:** Luôn giữ bản build dự phòng; nếu bất kỳ bước nào lỗi, bẫy lỗi tự động (`trap`) sẽ quay ngược về bản ổn định trước đó ngay lập tức! |
| **9** | **Luồng Cụm Docker Swarm & Ổ mạng NFS** | **1. Docker Swarm:** Kết nối nhiều máy chủ thành 1 cụm (**Manager** điều phối theo bầu cử số lẻ Raft, các **Worker** chạy nhiều bản sao ứng dụng). Có mạng ảo xuyên máy chủ (**Overlay Network**), tự cân bằng tải và tự chuyển container sang máy sống khi 1 máy chết.<br>**2. Lưu trữ NFS:** Để ảnh người dùng đăng ở Máy 1 mà Máy 2 vẫn mở xem được ngay, dùng **NFS** gắn chung 1 thư mục lưu trữ qua mạng nội bộ cho toàn bộ Manager và Worker nodes. |
| **10** | **Luồng Giám sát Prometheus, Grafana & Telegram Bot** | **1. Đo đạc:** Cài **Node Exporter** ở chế độ phủ toàn cụm (`Global Mode` — máy nào trong Swarm cũng tự có 1 cái) để đo CPU, RAM, Ổ cứng.<br>**2. Thu gom & Vẽ biểu đồ:** Cứ 15 giây **Prometheus** chủ động đi kéo (**PULL**) số liệu về lưu trữ; **Grafana** lấy ra vẽ biểu đồ.<br>**3. Báo động:** Khi 1 máy mất kết nối > 1 phút, hoặc CPU / RAM khả dụng / Ổ cứng vượt ngưỡng **85%** kéo dài trên **2 phút** -> Tự động bắn cảnh báo qua **Telegram Bot** về điện thoại và báo lại khi đã khắc phục xong! |

---

## 4. 💬 3 Câu Hỏi Ngược Lại Cho Nhà Tuyển Dụng Ở Cuối Buổi (Ghi điểm chủ động)
Khi kết thúc buổi phỏng vấn, người phỏng vấn luôn hỏi: *"Em có câu hỏi nào cho anh/chị không?"*. Hãy chọn 2 câu dưới đây để hỏi:
1. *"Dạ, anh/chị có thể chia sẻ thêm hiện tại hạ tầng của các dự án trong team mình đang vận hành trên Cloud hay máy chủ On-premise, và công cụ CI/CD cũng như quản lý Container chính mà team đang dùng là gì ạ?"*
2. *"Nếu em được nhận vào vị trí DevOps Engineer này, đâu sẽ là công việc hoặc bài toán ưu tiên nhất trong 1 - 2 tháng đầu tiên mà team muốn em tập trung giải quyết ạ?"*
3. *"Hiện tại quy trình giám sát hệ thống (Monitoring) và nhận cảnh báo xử lý sự cố của team mình đang được tổ chức như thế nào ạ?"*
