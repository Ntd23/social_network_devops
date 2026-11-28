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
