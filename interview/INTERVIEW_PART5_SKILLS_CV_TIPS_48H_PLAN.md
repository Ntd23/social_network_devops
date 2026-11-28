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
