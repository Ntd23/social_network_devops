# Kiến Trúc Hạ Tầng DevOps: VNSEEA Social Network Platform

Tài liệu tổng quan kiến trúc hạ tầng, quy trình **CI/CD Monorepo tự động hóa**, **Bảo mật tầng biên (SSL/Anti-DDoS)** và hệ thống **Giám sát & Thu thập Log độc lập (Observability: Prometheus + Grafana + ELK Stack + Telegram Alerting)** cho nền tảng mạng xã hội Hybrid **VNSEEA** (`Nuxt 4 SSR/BFF` + `PHP 8.3 FPM` + `Socket.IO Realtime` + `Background Worker` + `MariaDB` + `Redis`).

---

## 1. Sơ Đồ Tổng Quan Toàn Hệ Thống (End-to-End Architecture)

Hệ thống được thiết kế theo mô hình **tách biệt hoàn toàn giữa Tầng Build (Cloud), Tầng Vận Hành Web (Server 1) và Tầng Quan Sát (Server 2)** nhằm đảm bảo hiệu năng, bảo mật và khả năng cảnh báo độc lập ngay cả khi máy chủ Web gặp sự cố.

```mermaid
flowchart TB
    subgraph DevCloud["1. TẦNG PHÁT TRIỂN & CI/CD (GitHub Cloud + Docker Hub)"]
        Dev["Developer (Git Push / Main)"]
        GHA["GitHub Actions (CI Lint + Contract Test + Path Filter + Buildx Cache)"]
        DHub[("Docker Hub Private Registry (dung23/vnseea :php-latest & :client-latest)")]
        Secrets["GitHub Secrets (CONFIG_PHP, CLIENT_ENV, DOCKERHUB_TOKEN)"]

        Dev -- "1. git push origin main" --> GHA
        GHA -- "2. Build Slim Images & Push" --> DHub
        Secrets -. "Bơm cấu hình bảo mật" .-> GHA
    end

    User["Người dùng Internet / LAN (https://vnseea-docker.duckdns.org)"]

    subgraph Server1["2. MÁY CHỦ 1: PRODUCTION APP SERVER (192.168.1.223)"]
        Runner["GitHub Self-Hosted Runner (docker compose pull & up -d)"]

        subgraph FrontNet["Mạng: frontend-net (Docker Bridge - Vùng Đón Khách)"]
            Nginx["nginx (:80, :443 SSL) | Let's Encrypt TLS + Rate Limit Anti-DDoS"]
        end

        subgraph AppTier["Tầng Ứng Dụng Trung Gian (Nối cả frontend-net & backend-net)"]
            Nuxt["nuxt (:3000) | Nuxt 4 SSR & BFF"]
            PHP["php-fpm (:9000) | PHP 8.3 FastCGI"]
            Realtime["realtime (:3015) | Socket.IO Server"]
        end

        subgraph BackNet["Mạng: backend-net (Docker Bridge - Vùng Cô Lập Dữ Liệu)"]
            PushWorker["push-worker | PHP CLI Delivery Worker"]
            MariaDB[("mariadb (:3306) | Volume: mysql-data")]
            Redis[("redis (:6379) | Volume: redis-data")]
            PMA["phpmyadmin (:8081) | Quản trị DB nội bộ"]
        end

        Storage["Persistent Host Storage (~/vnseea-storage/upload & ~/vnseea-storage/ssl)"]
        NodeExp1["node-exporter (:9100) | Cảm biến đọc phần cứng Host (/host:ro)"]

        Nginx -- "HTTP Proxy" --> Nuxt
        Nginx -- "FastCGI" --> PHP
        Nginx -- "WebSocket" --> Realtime
        Nuxt -- "Internal BFF (http://nginx)" --> Nginx
        Nuxt & Realtime -- "Cache & Pub/Sub" --> Redis
        PHP & PushWorker & PMA -- "SQL" --> MariaDB
        Nginx & PHP --- Storage
    end

    subgraph Server2["3. MÁY CHỦ 2: OBSERVABILITY SERVER (192.168.1.20 - Độc lập)"]
        subgraph MonStack["Nhánh Monitoring (Số liệu phần cứng - Cơ chế PULL)"]
            Prom["Prometheus (:9090) | TSDB (Lưu 15 ngày) & PromQL Rules"]
            Graf["Grafana (:3000) | Dashboard ID 1860"]
            AlertM["Alertmanager (:9093) | Gom nhóm & Chống Spam"]
            NodeExp2["mon-node-exporter (:9100)"]

            Prom -- "Quét nội bộ" --> NodeExp2
            Graf -- "http://prometheus:9090" --> Prom
            Prom -- "FIRING / RESOLVED" --> AlertM
        end

        subgraph LogStack["Nhánh Logging (Nhật ký ứng dụng - Cơ chế PUSH)"]
            Logstash["Logstash (UDP :5140) | Bóc tách Grok & Lọc sự kiện"]
            ES[("Elasticsearch (:9200) | Lưu trữ & Tìm kiếm Log")]
            Kibana["Kibana (:5601) | Tra cứu KQL & Phân tích Log"]

            Logstash -- "http://elasticsearch:9200" --> ES
            Kibana -- "http://elasticsearch:9200" --> ES
        end
    end

    Telegram["Telegram Bot (Cảnh báo tức thì về điện thoại)"]

    GHA -- "3. Kích hoạt Job CD" --> Runner
    DHub -- "4. Pull Slim Images" --> Runner
    User -- "HTTPS (443)" --> Nginx

    Prom -- "KÉO (Pull) mỗi 15s qua http://192.168.1.223:9100/metrics" --> NodeExp1
    Nginx & Nuxt & PHP & Realtime -. "ĐẨY (Push) Syslog Non-blocking qua udp://192.168.1.20:5140" .-> Logstash

    AlertM -- "Cảnh báo: Sập Server (up==0), CPU > 75%, RAM > 85%" --> Telegram
    Logstash -- "Cảnh báo: Tấn công DDoS (429), Lỗi App (5xx / ERROR)" --> Telegram
```

---

## 2. Sơ Đồ Quy Trình CI/CD Monorepo Thông Minh (Diamond Pipeline)

Pipeline trong [`.github/workflows/deploy.yml`](./.github/workflows/deploy.yml) sử dụng kỹ thuật **Path Filtering** và **Parallel Jobs** để chỉ biên dịch đúng thành phần có thay đổi trên máy chủ đám mây GitHub Cloud, giữ cho máy chủ Production tốn **0% CPU cho việc Build**.

```mermaid
flowchart LR
    Push["Git Push (nhánh main)"] --> Job1["Job 1: CI Lint, Contract Test & Path Filter (~20s)"]

    Job1 -- "Có sửa code PHP" --> Job2A["Job 2A: Build & Push PHP Image (Buildx GHA Cache)"]
    Job1 -- "Có sửa thư mục client/" --> Job2B["Job 2B: Build & Push Nuxt Slim Image (Chạy song song 2A)"]
    Job1 -. "Chỉ sửa docker-compose / nginx (Skip cả 2A & 2B)" .-> Job3

    Job2A --> Job3["Job 3: Self-Hosted CD (Pull Image, Gắn SSL/Upload & Up -d ~35s)"]
    Job2B --> Job3

    Job3 --> Smoke["HTTPS Smoke Test (curl -fkSsI https://127.0.0.1 | Tự in log Nginx nếu lỗi)"]
```

| Loại thay đổi khi `git push` | Hành vi của CI/CD Pipeline | Thời gian hoàn tất |
| :--- | :--- | :--- |
| Chỉ sửa hạ tầng (`docker-compose.yaml`, `nginx/default.conf`) | Tự động **Skip** cả `Job 2A` và `Job 2B`, nhảy thẳng sang `Job 3` | **~45 giây** |
| Chỉ sửa code Backend (`.php`, `Dockerfile`) | Chạy `Job 2A` (có Cache), **Skip** `Job 2B` | **~1.5 phút** |
| Chỉ sửa code Frontend (`client/**`) | Chạy `Job 2B` (có Cache), **Skip** `Job 2A` | **~2.5 – 3 phút** |
| Sửa đồng thời cả PHP và Nuxt | Chạy **song song** `Job 2A` và `Job 2B` trên 2 máy Cloud riêng | **~3 phút** |

---

## 3. Sơ Đồ Phân Luồng Request & Cô Lập Mạng Trên App Server

Cổng **Nginx** đóng vai trò **API Gateway / Reverse Proxy** duy nhất tiếp xúc với bên ngoài, phân tách lưu lượng theo đường dẫn URL và hoàn toàn bị cô lập khỏi mạng cơ sở dữ liệu (`backend-net`).

```mermaid
sequenceDiagram
    actor Client as Trình duyệt (HTTPS :443)
    participant Nginx as nginx (frontend-net)
    participant Nuxt as nuxt :3000 (frontend + backend)
    participant RT as realtime :3015 (frontend + backend)
    participant PHP as php-fpm :9000 (frontend + backend)
    participant Redis as redis :6379 (backend-net)
    participant DB as mariadb :3306 (backend-net)

    Client->>Nginx: GET /upload/*, /themes/*, /assets/*
    Nginx-->>Client: Trả trực tiếp file tĩnh từ ổ cứng (:ro) - Không tốn tải App

    Client->>Nginx: GET / hoặc POST /_api/* (Kiểm tra Rate Limit 10r/s)
    Nginx->>Nuxt: Proxy sang http://nuxt:3000
    Nuxt->>Redis: Đọc/Ghi Session & Cache (redis://redis:6379/0)
    Nuxt->>Nginx: Gọi BFF nội bộ (http://nginx/api/*)
    Nginx->>PHP: FastCGI tới php-fpm:9000 (api-v2.php / requests.php)
    PHP->>DB: Truy vấn SQL (mariadb:3306)
    PHP-->>Nuxt: JSON Response
    Nuxt-->>Client: HTML SSR / JSON

    Client->>Nginx: WebSocket /socket.io/*
    Nginx->>RT: Upgrade kết nối sang http://realtime:3015
    RT->>Redis: Đồng bộ sự kiện thông báo thời gian thực
```

---

## 4. Cơ Chế Liên Kết Giữa Máy Chủ Web Và Máy Chủ Giám Sát

Hai công cụ quan sát trên **Máy chủ 2 (`192.168.1.20`)** thu thập dữ liệu từ **Máy chủ 1 (`192.168.1.223`)** theo hai chiều ngược nhau để tối ưu độ tin cậy:

| Đặc điểm | Nhánh Monitoring (Prometheus + Grafana) | Nhánh Logging (ELK Stack) |
| :--- | :--- | :--- |
| **Loại dữ liệu** | **Metrics (Con số)**: `% CPU`, `RAM`, `Swap`, `Disk`, `Network`, trạng thái sống `up`. | **Logs (Văn bản)**: Lịch sử truy cập HTTP, lỗi chặn DDoS `429`, Stack Trace lỗi PHP/Nuxt. |
| **Chiều truyền dữ liệu** | **KÉO (`PULL`)**: Máy Giám sát (`.20`) chủ động gọi sang Máy Web (`.223`) mỗi 15 giây. | **ĐẨY (`PUSH`)**: Docker Engine trên Máy Web (`.223`) chủ động bắn gói tin sang Máy Giám sát (`.20`). |
| **Đầu nối tại Máy Web (`.223`)** | Container `node-exporter` gắn `/:/host:ro` và mở cổng TCP `9100`. | Cấu hình `logging: driver: syslog` (`udp://192.168.1.20:5140`, `mode: non-blocking`). |
| **Đầu nối tại Máy Giám sát (`.20`)** | `prometheus.yml` khai báo `targets: ['192.168.1.223:9100']`. | `logstash.conf` mở cổng `udp { port => 5140 }` đón gói tin. |
| **Khả năng chịu lỗi chéo** | Nếu Máy Web sập nguồn, Prometheus phát hiện `up == 0` và báo Telegram ngay lập tức. | Nhờ `UDP` + `non-blocking`, nếu Máy Giám sát tắt bảo trì thì Web vẫn chạy bình thường 100%. |

---

## 5. Bảng Quy Hoạch Máy Chủ, Dịch Vụ & Cổng Truy Cập

### 5.1. Máy chủ 1 — Production App Server (`192.168.1.223`)
Quản lý tự động qua GitHub Actions và file [`docker-compose.yaml`](./docker-compose.yaml):

| Container / Service | Image | Mạng Docker | Cổng (Ngoài:Trong) | Vai trò chính |
| :--- | :--- | :--- | :--- | :--- |
| `nginx` | `nginx:1.30.6-alpine` | `frontend-net` | `80:80`, `443:443`, `8080:80` | Cổng SSL Let's Encrypt, phục vụ file tĩnh, Rate Limit chống DDoS (`429`). |
| `nuxt` | `dung23/vnseea:client-latest` | `frontend-net`, `backend-net` | Nội bộ `:3000` | Giao diện Nuxt 4 SSR & tầng BFF trung gian (chạy quyền `USER node`). |
| `realtime` | `dung23/vnseea:client-latest` | `frontend-net`, `backend-net` | Nội bộ `:3015` | Máy chủ WebSocket/Socket.IO đẩy thông báo, tin nhắn, cuộc gọi. |
| `php-fpm` | `dung23/vnseea:php-latest` | `frontend-net`, `backend-net` | Nội bộ `:9000` | Xử lý nghiệp vụ PHP 8.3, cắt ảnh GD, lưu file vào `~/vnseea-storage/upload`. |
| `push-worker` | `dung23/vnseea:php-latest` | `backend-net` | Chạy ngầm CLI | Tiến trình nền xử lý hàng đợi gửi Push Notification. |
| `mariadb` | `mariadb:13.0.2` | `backend-net` | Nội bộ `:3306` | Cơ sở dữ liệu chính (lưu bền vững trong Volume `mysql-data`). |
| `redis` | `redis:7.4.12-alpine3.21` | `backend-net` | Nội bộ `:6379` | Bộ nhớ đệm tốc độ cao (lưu trong Volume `redis-data`). |
| `phpmyadmin` | `phpmyadmin:latest` | `backend-net` | `8081:80` | Giao diện quản trị Database nội bộ (`UPLOAD_LIMIT: 512M`). |
| `node-exporter` | `prom/node-exporter:latest` | Host PID / Port | `9100:9100` | Xuất chỉ số phần cứng thực của máy chủ Ubuntu cho Prometheus. |

### 5.2. Máy chủ 2 — Observability Server (`192.168.1.20`)
Quản lý qua 2 cụm `~/monitoring/docker-compose.yaml` và `~/elk/docker-compose.yaml`:

| Container / Service | Cổng truy cập | Vai trò chính |
| :--- | :--- | :--- |
| `prometheus` | `http://192.168.1.20:9090` | Thu thập Metrics từ cả 2 máy chủ, đánh giá luật cảnh báo PromQL, tự dọn dữ liệu sau 15 ngày. |
| `grafana` | `http://192.168.1.20:3000` | Trực quan hóa hiệu năng toàn cụm (Dashboard `Node Exporter Full - ID: 1860`). |
| `alertmanager` | `http://192.168.1.20:9093` | Gom nhóm cảnh báo, chống spam và gửi thông báo `[FIRING]` / `[RESOLVED]` về Telegram. |
| `logstash` | `udp://192.168.1.20:5140` | Nhận dòng log từ các container, tách trường `service` bằng Grok và báo Telegram khi có lỗi/DDoS. |
| `elasticsearch` | `http://192.168.1.20:9200` | Cơ sở dữ liệu đánh chỉ mục và tìm kiếm toàn văn (`vnseea-logs-YYYY.MM.DD`). |
| `kibana` | `http://192.168.1.20:5601` | Giao diện tra cứu, lọc và thống kê Log ứng dụng theo thời gian thực. |

---
