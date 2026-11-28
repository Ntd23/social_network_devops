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
