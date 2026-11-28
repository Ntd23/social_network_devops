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
