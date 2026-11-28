# BỘ CÂU HỎI PHỎNG VẤN NETWORK (MỨC FRESHER DEVOPS)
> **Cách học không cần học thuộc:**
> Toàn bộ 12 câu hỏi kinh điển nhất về Mạng (Network) cho Fresher DevOps đều được giải thích theo **bản chất đời thường + luồng đi thực tế**, kèm câu trả lời tự nhiên để bạn đọc hiểu 1 lần là tự kể lại mượt mà ngay!

---

## Câu 1: Chuyện gì xảy ra từ lúc gõ một tên miền (ví dụ `google.com`) vào trình duyệt cho đến khi trang web hiện ra?
*(Câu hỏi kinh điển nhất — 90% buổi phỏng vấn Fresher DevOps đều hỏi câu này!)*

### 🧠 Hiểu bản chất theo 5 trạm từ ngoài vào trong:
1. **Tra danh bạ tìm địa chỉ (DNS):** Trình duyệt không hiểu chữ `google.com`, nó hỏi máy chủ **DNS** để đổi tên miền thành **địa chỉ IP** của server.
2. **Mở đường kết nối (Bắt tay 3 bước TCP):** Trình duyệt gửi tín hiệu đến địa chỉ IP đó (cổng 80 hoặc 443) để thiết lập một đường truyền ổn định.
3. **Khóa bảo mật đường truyền (Bắt tay TLS/HTTPS):** Nếu là `https://`, hai bên kiểm tra chứng chỉ SSL của server và thỏa thuận một chiếc chìa khóa chung để mã hóa toàn bộ dữ liệu sắp truyền.
4. **Gửi yêu cầu và nhận kết quả (HTTP Request / Response):** Trình duyệt gửi yêu cầu *"Cho tôi xin trang chủ"* -> Web Server (như Nginx) xử lý và trả về mã HTML, CSS, JS, hình ảnh.
5. **Hiển thị lên màn hình:** Trình duyệt đọc mã HTML/CSS/JS đó và vẽ thành trang web cho bạn xem.

### 🗣️ Cách trả lời mượt:
> *"Khi em gõ một tên miền vào trình duyệt, luồng sẽ đi qua 5 bước: đầu tiên trình duyệt tra cứu **DNS** để đổi tên miền thành địa chỉ IP của server; tiếp theo nó mở kết nối mạng bằng **bắt tay 3 bước TCP**; nếu web chạy HTTPS thì có thêm bước **bắt tay SSL/TLS** để kiểm tra chứng chỉ và mã hóa đường truyền; sau đó trình duyệt gửi yêu cầu **HTTP** lên server để lấy dữ liệu HTML/CSS/JS về; và cuối cùng là trình duyệt vẽ giao diện lên màn hình."*

---

## Câu 2: Phân biệt TCP và UDP? Khi nào dùng TCP, khi nào dùng UDP?

### 🧠 Ví dụ đời thường nhớ ngay lập tức:
- **TCP (Chắc chắn, không mất gói tin — giống Gửi thư bảo đảm có ký nhận):**
  - Trước khi gửi phải **bắt tay 3 bước** để chắc chắn bên kia đang online.
  - Gửi từng gói tin có đánh số thứ tự, mất gói nào thì **gửi lại bằng được** gói đó.
  - *Dùng khi cần dữ liệu chính xác 100%:* Tải trang web (HTTP/HTTPS), gửi Email (SMTP), kết nối SSH, truyền file.
- **UDP (Nhanh nhất có thể, chấp nhận rơi rớt — giống Gọi bộ đàm / Phát sóng trực tiếp):**
  - Không cần bắt tay, cứ thế bắn gói tin liên tục đi. Rơi mất gói nào thì bỏ qua luôn, không gửi lại.
  - *Dùng khi cần tốc độ tức thời, độ trễ cực thấp:* **Gọi Video / Audio thời gian thực (WebRTC / LiveKit)**, chơi game online, livestream, tra cứu DNS. *(Gọi video mà bị rớt 1 khung hình thì bỏ qua luôn để hiện khung hình tiếp theo, chứ bắt dừng lại tải lại khung hình cũ thì bị giật lag ngay!).*

### 🗣️ Cách trả lời mượt:
> *"Điểm khác nhau cốt lõi là **TCP ưu tiên độ chính xác**, còn **UDP ưu tiên tốc độ và độ trễ thấp**. TCP có bước bắt tay 3 bước trước khi truyền và đảm bảo gói tin đến đủ, đúng thứ tự, mất thì gửi lại — nên dùng cho Web (HTTP/HTTPS), SSH hay Email. Còn UDP không cần bắt tay, cứ bắn dữ liệu đi liên tục, chấp nhận mất gói nhỏ để đổi lấy độ trễ cực thấp — giống như trong dự án của em, luồng truyền hình ảnh/âm thanh của **LiveKit WebRTC** hay tra cứu **DNS** đều chạy trên UDP."*

---

## Câu 3: Quá trình Bắt tay 3 bước (TCP 3-Way Handshake) diễn ra như thế nào?

### 🧠 Ví dụ như 2 người gọi điện thoại:
1. **Bước 1 (`SYN`):** Máy khách gọi sang Server: *"Alo, anh nghe tôi nói không? Tôi muốn kết nối!"*
2. **Bước 2 (`SYN-ACK`):** Server trả lời: *"Tôi nghe rõ rồi! Còn anh có nghe tôi nói không?"*
3. **Bước 3 (`ACK`):** Máy khách chốt lại: *"Ok tôi cũng nghe rõ! Bắt đầu truyền dữ liệu nhé!"*

*(Mục đích là để cả hai chiều gửi và nhận đều xác nhận thông suốt trước khi truyền dữ liệu thật).*

---

## Câu 4: Phân biệt HTTP và HTTPS? HTTPS bảo mật bằng cách nào?

### 🧠 Hiểu bản chất:
- **HTTP (Cổng 80):** Truyền dữ liệu dạng **văn bản trần (Plain text)**. Nếu ai đó đứng giữa mạng Wi-Fi công cộng nghe lén, họ đọc được hết mật khẩu, cookie của bạn.
- **HTTPS (Cổng 443):** Chính là **HTTP được bọc thêm lớp mã hóa SSL/TLS**. Kẻ nghe lén ở giữa chỉ thấy các ký tự mã hóa vô nghĩa.
- **Cơ chế bảo mật của HTTPS (Hiểu đơn giản 2 ý):**
  1. **Xác thực danh tính:** Nhờ **Chứng chỉ SSL** (như Let's Encrypt cấp), trình duyệt biết chắc chắn mình đang nói chuyện với đúng server thật chứ không phải server giả mạo.
  2. **Mã hóa dữ liệu:** Lúc mới kết nối, hai bên dùng mã hóa bất đối xứng để trao đổi an toàn một chiếc chìa khóa bí mật; sau đó dùng chiếc chìa khóa đó để mã hóa siêu nhanh toàn bộ dữ liệu trao đổi trong suốt phiên làm việc.

---

## Câu 5: Các mã trạng thái HTTP (HTTP Status Codes) hay gặp nhất khi vận hành hệ thống?

### 🧠 Chỉ cần nhớ đúng 5 nhóm đầu số + 5 lỗi DevOps hay gặp nhất:
- **Đầu `2xx` (Thành công):** `200 OK` (Thành công).
- **Đầu `3xx` (Chuyển hướng - Redirect):** `301` (Chuyển hướng vĩnh viễn, ví dụ tự đẩy từ `http://` sang `https://`).
- **Đầu `4xx` (Lỗi do phía Người dùng / Client):**
  - `401 Unauthorized`: Chưa đăng nhập / sai token.
  - `403 Forbidden`: Đã đăng nhập nhưng không có quyền truy cập (hoặc bị Nginx chặn `deny all`).
  - `404 Not Found`: Không tìm thấy đường dẫn hoặc file ảnh.
  - `413 Payload Too Large`: Upload file nặng quá giới hạn Nginx cho phép.
  - `429 Too Many Requests`: Gửi quá nhiều request bị chặn Rate Limit.
- **Đầu `5xx` (Lỗi do phía Server — DevOps phải nhảy vào cứu ngay!):**
  - `500 Internal Server Error`: Lỗi từ trong code ứng dụng hoặc Database bị lỗi.
  - `502 Bad Gateway`: Nginx vẫn sống, nhưng gọi xuống dịch vụ bên dưới (PHP-FPM hoặc Node.js) thì bên dưới bị chết, bị tràn buffer hoặc quá tải không trả lời được.
  - `503 Service Unavailable`: Server đang quá tải hoặc đang bảo trì.
  - `504 Gateway Timeout`: Nginx gọi xuống bên dưới nhưng chờ lâu quá (hết thời gian timeout) mà bên dưới vẫn chưa xử lý xong (thường do câu truy vấn Database quá chậm hoặc bị treo).

---

## Câu 6: Phân biệt Public IP và Private IP? NAT là gì?

### 🧠 Ví dụ đời thường (Tòa chung cư):
- **Public IP (IP Công cộng):** Là địa chỉ **tòa nhà ngoài mặt đường** — duy nhất trên toàn cầu, ai trên Internet cũng nhìn thấy và gọi tới được.
- **Private IP (IP Nội bộ):** Là **số phòng bên trong tòa nhà** (như `192.168.x.x`, `10.x.x.x`, `172.16.x.x`). Chỉ dùng để các máy trong cùng một mạng LAN (hoặc các máy trong cùng cụm Docker Swarm / mạng nối ổ NFS) nói chuyện nội bộ với nhau; người ngoài Internet không gọi thẳng vào IP này được.
- **NAT (Network Address Translation):** Giống như **bảo vệ lễ tân tòa nhà**. Khi nhiều máy tính dùng IP nội bộ ở nhà/công ty cùng muốn ra Internet, bộ định tuyến (Router) dùng NAT để gom tất cả đi chung ra ngoài bằng **1 địa chỉ Public IP duy nhất**, rồi khi dữ liệu quay về nó tự chia lại cho đúng từng máy bên trong.

---

## Câu 7: Phân biệt Forward Proxy và Reverse Proxy? (Nginx thuộc loại nào?)

### 🧠 Nhìn vị trí đứng để phân biệt trong 5 giây:
- **Forward Proxy (Đứng bảo vệ phía NGƯỜI DÙNG):** Thay mặt máy người dùng đi ra ngoài Internet lấy dữ liệu về -> Giúp **giấu IP của người dùng**, vượt tường lửa hoặc lọc web trong công ty (giống như VPN/Proxy).
- **Reverse Proxy (Đứng bảo vệ phía SERVER — chính là Nginx):** Đứng chắn trước mặt các máy chủ Backend. Người dùng chỉ nói chuyện với Nginx, không biết đằng sau có bao nhiêu máy chủ PHP hay Node.js -> Giúp **giấu hạ tầng bên trong, chia tải (Load Balancing), gánh phần mã hóa SSL, trả file tĩnh và cache cho nhanh**.

---

## Câu 8: Load Balancer (Cân bằng tải) là gì? Phân biệt Load Balancer tầng 4 (L4) và tầng 7 (L7)?

### 🧠 Hiểu bản chất:
- **Load Balancer** là bộ chia việc đứng trước nhiều máy chủ giống nhau để chia đều lượng người dùng vào các máy, tránh việc 1 máy quá tải còn máy kia ngồi chơi, và tự loại bỏ máy nào bị chết ra khỏi danh sách chia tải.
- **L4 Load Balancer (Tầng Mạng - TCP/UDP):** Chỉ nhìn vào **địa chỉ IP và Cổng (Port)** rồi đẩy thẳng gói tin đi, không thèm mở ra đọc nội dung bên trong là gì -> **Rất nhanh**, nhưng không chia đường theo đường dẫn URL được.
- **L7 Load Balancer (Tầng Ứng dụng - HTTP/HTTPS, ví dụ Nginx):** Mở hẳn gói tin ra **đọc đường dẫn URL, Header, Cookie** -> Có thể chia thông minh: đường dẫn `/api` đẩy sang máy chủ PHP, đường dẫn `/socket.io` đẩy sang máy chủ Node.js, còn ảnh tĩnh tự trả về!

---

## Câu 9: Các Cổng mạng (Ports) mặc định mà Fresher DevOps bắt buộc phải biết?

| Dịch vụ / Giao thức | Cổng mặc định | Ghi chú thực tế |
| :--- | :--- | :--- |
| **HTTP / HTTPS** | `80` / `443` | Web thường và Web có SSL |
| **SSH** | `22` | Điều khiển server Linux từ xa |
| **DNS** | `53` | Phân giải tên miền (chủ yếu UDP) |
| **MySQL / PostgreSQL** | `3306` / `5432` | Database (tuyệt đối không mở ra ngoài Internet!) |
| **Redis** | `6379` | Cache & Pub/Sub trên RAM |
| **Mail SMTP (Gửi thư)** | `25` / `465` / `587` | Dùng `587` (STARTTLS) hoặc `465` (SSL) để gửi bảo mật |
| **Mail IMAP (Đọc thư)** | `143` / `993` | Dùng `993` (IMAPS có SSL) |
| **NFS (Ổ đĩa mạng)** | `2049` | Chia sẻ file giữa các node trong cụm |
| **Prometheus / Grafana / Node Exporter** | `9090` / `3000` / `9100` | Bộ giám sát hệ thống trong CV của bạn |

---

## Câu 10: Phân biệt Firewall (Tường lửa) và Security Group? Quy tắc mở cổng an toàn trên Production?

### 🧠 Hiểu bản chất:
- **Firewall trên Linux (như `UFW`, `iptables`):** Là cánh cửa bảo vệ nằm ngay bên trong hệ điều hành Linux của máy chủ, quy định cổng nào được phép cho gói tin đi vào (Inbound) hoặc đi ra (Outbound).
- **Security Group (trên Cloud như AWS/GCP):** Là tường lửa ảo nằm ở lớp ngoài trước khi gói tin kịp chạm vào máy ảo.
- **Nguyên tắc vàng khi mở Firewall trên Production:** **Chặn tất cả theo mặc định (Deny All), chỉ mở đúng cổng cần thiết!**
  - Công khai ra Internet: Chỉ mở cổng Web (`80`, `443`) và các cổng dịch vụ bắt buộc (như cổng Mail hoặc cổng gọi video UDP của LiveKit).
  - Tuyệt đối **KHÔNG mở công khai** cổng Database (`3306`), Redis (`6379`), NFS (`2049`), Prometheus (`9090`) ra ngoài Internet — chỉ cho phép giao tiếp trong **mạng nội bộ (Private IP / Localhost)**!

---

## Câu 11: Các bản ghi DNS cơ bản là gì? (A, AAAA, CNAME, MX, TXT, NS)

- **A:** Trỏ tên miền về địa chỉ **IPv4** (ví dụ `103.x.x.x`).
- **AAAA:** Trỏ tên miền về địa chỉ **IPv6**.
- **CNAME:** Trỏ tên miền phụ sang một tên miền khác (tạo bí danh, ví dụ `www` trỏ sang tên miền chính).
- **MX:** Chỉ định máy chủ nhận Email cho tên miền đó.
- **TXT:** Chứa văn bản để xác thực chủ sở hữu tên miền, cấu hình chống spam Mail (**SPF, DKIM, DMARC**) hoặc xin Wildcard SSL.
- **NS (Name Server):** Chỉ định xem ai đang là nơi quản lý bản đồ DNS cho tên miền này (ví dụ đang trỏ về Name Server của Cloudflare).

---

## Câu 12: Khi một máy chủ không truy cập được (hoặc không gọi được sang dịch vụ khác), em dùng những lệnh mạng nào trên Linux để kiểm tra?

### 🛠️ Chỉ cần nhớ đúng 5 lệnh theo thứ tự từ cơ bản đến chi tiết:
1. **`ping <ip/domain>`:** Kiểm tra xem máy bên kia có sống và mạng giữa 2 máy có thông nhau không (dùng giao thức ICMP).
2. **`dig <domain>` (hoặc `nslookup`):** Kiểm tra xem tên miền đã phân giải ra đúng địa chỉ IP mong muốn chưa (kiểm tra lỗi DNS).
3. **`ss -tulpn` (hoặc `netstat -tulpn`):** Đứng trên chính máy chủ đó xem dịch vụ (Nginx, MySQL, Node...) có thực sự đang mở cổng và lắng nghe (`LISTEN`) ở đúng port không.
4. **`telnet <ip> <port>` (hoặc `nc -zv <ip> <port>`):** Từ máy A gõ cửa thử vào đúng cổng của máy B xem có bị **Firewall chặn port** ở giữa không.
5. **`curl -I <url>` (hoặc `curl -v <url>`):** Giả lập gọi thử HTTP/HTTPS ngay trên dòng lệnh để xem mã trả về (`200`, `301`, `502`, `504`), kiểm tra chứng chỉ SSL và xem các header trả về.

### 🗣️ Cách trả lời mượt khi bị hỏi *"Server không vào được web, em kiểm tra mạng theo thứ tự nào?"*:
> *"Em kiểm tra theo thứ tự từ ngoài vào trong bằng 5 bước: đầu tiên dùng `dig` hoặc `nslookup` xem tên miền có trỏ đúng IP chưa; tiếp theo dùng `ping` kiểm tra máy chủ có phản hồi mạng không; sau đó dùng `nc` hoặc `telnet` thử gõ vào cổng 80/443 xem có bị tường lửa chặn không; tiếp nữa SSH vào server gõ `ss -tulpn` xem Nginx và dịch vụ bên dưới có đang bật và nghe đúng port không; cuối cùng dùng `curl -v` gọi thử để xem chính xác mã lỗi HTTP và chứng chỉ SSL trả về là gì."*
