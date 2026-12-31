# Kiến Trúc Hạ Tầng DevOps: VNSEEA Social Network Platform

Hồ sơ kiến trúc và triển khai thực tế nền tảng mạng xã hội Hybrid **VNSEEA** (`Nuxt 4 SSR/BFF` + `PHP 8.3 FPM` + `Socket.IO Realtime` + `CLI Push Worker` + `MariaDB` + `Redis`) trên cụm **Kubernetes (K3s)** kết hợp **Infrastructure as Code (Terraform)**, **Dual Smart Monorepo CI/CD (GitHub Actions)** và máy chủ **Observability độc lập (`Prometheus` + `Grafana` + `Multi-Project ELK` + `Telegram Alerting`)**.

> Chi tiết sơ đồ nội bộ cụm K8s (`HPA`, `NetworkPolicy`, `CronJob Backup`, `PVC`, `InitContainer`) và hướng dẫn khởi chạy nhanh nằm tại **[`k8s/README.md`](./k8s/README.md)**.

---

## 1. Kiến Trúc Tổng Thể Đa Máy Chủ (End-to-End Architecture)

Hệ thống tách biệt hoàn toàn giữa **Tầng Build Đám Mây (GitHub Cloud)**, **Cụm Vận Hành Kubernetes (`manager1 - 192.168.1.223`)** và **Máy Chủ Quan Sát Độc Lập (`worker1 - 192.168.1.20`)**:

```mermaid
%%{init: {'flowchart': {'nodeSpacing': 20, 'rankSpacing': 28}, 'themeVariables': {'fontSize': '16px'}}}%%
flowchart TD
    Dev["Developer (git push main)"] --> GHA["GitHub Actions (Dual Smart Pipelines)"]
    GHA --> DHub[("Docker Hub Private (dung23/vnseea)")]
    GHA --> Runner["Self-Hosted Runner (manager1: 192.168.1.223)"]

    Runner --> Foundation["Terraform Foundation (Namespaces + ResourceQuota + LimitRange + CoreDNS)"]
    Runner --> AppNS["K8s Workloads: k8s/ (VNSEEA Apps + DaemonSet node-exporter :9100)"]

    Foundation -.-> AppNS
    Obs["Observability Server (worker1: 192.168.1.20 | Prometheus + Grafana + ELK)"] --> AppNS
    AppNS -.-> Obs
    Obs --> Tele["Telegram Bot Alerting (24/7)"]
```

---

## 2. Hệ Thống Dual CI/CD Pipelines Thông Minh (`App Rollout` vs `Terraform IaC`)

Kho mã nguồn tách bạch **2 luồng GitHub Actions độc lập** bằng cơ chế **Path Filtering**, giúp máy chủ Production tốn **0% CPU cho việc Build Image** và tránh tuyệt đối xung đột trạng thái (*State Drift*) giữa code ứng dụng và hạ tầng cụm:

### 2.1. Luồng Ứng Dụng — [`.github/workflows/deploy.yml`](./.github/workflows/deploy.yml)

```mermaid
%%{init: {'flowchart': {'nodeSpacing': 18, 'rankSpacing': 28}, 'themeVariables': {'fontSize': '16px'}}}%%
flowchart TD
    Push["git push (code / k8s)"] --> J1["1. CI Lint, Contract Test & Path Filter"]
    J1 --> J2A["2A. Build & Push PHP Image"] & J2B["2B. Build & Push Nuxt Slim Image"]
    J1 -.-> J3["3. CD on K3s: kubectl apply + Rolling Restart + Smoke Test"]
    J2A & J2B --> J3
```

| Loại thay đổi khi `git push` | Hành vi tự động của Pipeline | Thời gian |
| :--- | :--- | :---: |
| Chỉ sửa Manifest K8s (`k8s/**`) | **Skip** cả `2A` & `2B`, chạy thẳng `kubectl apply -f k8s/` | **~15 giây** |
| Chỉ sửa code Backend (`*.php`, `Dockerfile`) | Build `2A` (GHA Buildx Cache), **Skip** `2B` -> Rolling Update `php-fpm`, `push-worker`, `nginx-gateway` | **~1.5 phút** |
| Chỉ sửa code Frontend (`client/**`) | Build `2B` (Slim Multi-Stage), **Skip** `2A` -> Rolling Update `nuxt`, `realtime` | **~2.5 phút** |
| Chỉ sửa tài liệu / Terraform (`*.md`, `terraform/**`) | **Skip toàn bộ** `deploy.yml` | **0 giây** |

### 2.2. Luồng Hạ Tầng Cụm (IaC) — [`.github/workflows/terraform.yml`](./.github/workflows/terraform.yml)

Chỉ kích hoạt khi có thay đổi trong [`terraform/`](./terraform/) (khóa `concurrency` với `cancel-in-progress: false` để bảo vệ file trạng thái `~/terraform-state/vnseea-k3s.tfstate` ngoài vùng `git clean` và giữ nguyên khóa `/etc/rancher/k3s/k3s.yaml` trên Server):

```mermaid
%%{init: {'flowchart': {'nodeSpacing': 18, 'rankSpacing': 26}, 'themeVariables': {'fontSize': '16px'}}}%%
flowchart TD
    PushTF["git push (terraform/**)"] --> Fmt["terraform fmt -check & init (Local Backend State)"]
    Fmt --> Val["terraform validate & terraform plan -out=tfplan"]
    Val --> App["terraform apply -auto-approve tfplan (import / removed / quota)"]
    App --> Check["Verify Namespaces, LimitRange, ResourceQuota & CoreDNS"]
```

---

## 3. Luồng Xử Lý Request Bên Trong Cụm K3s (`Namespace: vnseea`)

Cụm K3s đón lưu lượng ngoài cổng `80` qua **Traefik Ingress**, chuyển vào **Nginx API Gateway (`ClusterIP`)** làm điểm phân luồng trung tâm, kết hợp **Split-Horizon CoreDNS (`coredns-custom`)** giúp Nuxt SSR gọi BFF nội bộ trực tiếp trong mạng Pod:

```mermaid
sequenceDiagram
    actor Client as Trình duyệt (vnseea.local)
    participant Ing as Traefik Ingress (:80)
    participant Nginx as nginx-gateway (:80)
    participant Nuxt as nuxt :3000 (HPA 1..4 Pods)
    participant RT as realtime :3015
    participant PHP as php-fpm :9000 (2 Replicas)
    participant Redis as redis :6379
    participant DB as mariadb :3306 (NetworkPolicy)

    Client->>Ing: HTTP Request (Host: vnseea.local)
    Ing->>Nginx: Route sang Service nginx-gateway:80

    Client->>Nginx: GET /upload/*, /themes/*, /assets/*
    Nginx-->>Client: Trả trực tiếp từ media-pvc & emptyDir (init-static)

    Client->>Nginx: GET / hoặc POST /_api/* (Rate Limit 10r/s)
    Nginx->>Nuxt: Proxy sang Service nuxt:3000
    Nuxt->>Redis: Đọc/Ghi Session & Cache
    Nuxt->>Nginx: Internal BFF (CoreDNS rewrite -> nginx-gateway)
    Nginx->>PHP: FastCGI tới Service php-fpm:9000
    PHP->>DB: Truy vấn SQL (được mariadb-netpol cấp phép)
    PHP-->>Nuxt: JSON Response
    Nuxt-->>Client: HTML SSR / JSON

    Client->>Nginx: WebSocket /socket.io/*
    Nginx->>RT: Upgrade sang Service realtime:3015
    RT->>Redis: Pub/Sub sự kiện thời gian thực
```

---

## 4. Cơ Chế Giám Sát Độc Lập Giữa Cụm K3s Và Observability Server

Máy chủ quan sát **`worker1` (`192.168.1.20`)** hoạt động độc lập hoàn toàn với máy chủ vận hành K3s **`manager1` (`192.168.1.223`)**:

| Đặc điểm | Nhánh Monitoring (`Prometheus` + `Grafana`) | Nhánh Logging (`Multi-Tenant ELK Stack`) |
| :--- | :--- | :--- |
| **Loại dữ liệu** | **Metrics**: `% CPU`, `RAM`, `Disk`, `Network`, trạng thái sống `up`. | **Logs**: Truy cập HTTP, chặn DDoS `429`, lỗi ứng dụng `5xx / Fatal`, phân tách đa dự án (`%{project}-logs-*`). |
| **Chiều kết nối** | **KÉO (`PULL`)**: `worker1 (.20)` định kỳ gọi sang `manager1 (.223:9100)` mỗi 15 giây. | **ĐẨY (`PUSH`)**: Dịch vụ đẩy Syslog UDP không chặn (`udp://192.168.1.20:5140`). |
| **Quản trị Hạ tầng** | Tầng móng `Namespace` + `LimitRange` do **Terraform** dựng; cảm biến `DaemonSet/node-exporter` do **`k8s/`** vận hành. | Logstash trên `worker1` bật **Auto Hot-Reload** tự động tách tên dự án bằng Regex Oniguruma. |
| **Chịu lỗi chéo** | Nếu cụm K3s `manager1` sập nguồn, `worker1` phát hiện `up == 0` và báo Telegram tức thì. | Dùng giao thức UDP nên nếu `worker1` bảo trì thì cụm K3s vẫn phục vụ người dùng bình thường 100%. |

---

## 5. Bảng Quy Hoạch Tài Nguyên Hạ Tầng

### 5.1. Cụm K3s Production — `manager1` (`192.168.1.223`)

| Namespace | Tài nguyên K8s | Quản lý bởi | Chi tiết kỹ thuật nổi bật |
| :--- | :--- | :---: | :--- |
| `vnseea` | `Ingress` (`app-ingress`) | [`k8s/ingress.yaml`](./k8s/ingress.yaml) | Kết nối `ingressClassName: traefik` cổng `80` vào `nginx-gateway`. |
| `vnseea` | `Deployment` + `Service` (`nginx-gateway`) | [`k8s/gateway_deployment_service.yaml`](./k8s/gateway_deployment_service.yaml) | Dùng `initContainers` trích xuất giao diện tĩnh ra `emptyDir`, gắn `media-pvc`, chống DDoS `10r/s`. |
| `vnseea` | `Deployment` + `Service` + `HPA` (`nuxt`) | [`k8s/nuxt_deployment_service.yaml`](./k8s/nuxt_deployment_service.yaml) | Nuxt 4 SSR (`requests: 250m`, `limits: 1500m`), `HPA` tự động co giãn `1..4 Pods` khi CPU vượt `80%`. |
| `vnseea` | `Deployment` + `Service` (`realtime`) | [`k8s/realtime_deployment_service.yaml`](./k8s/realtime_deployment_service.yaml) | Socket.IO chạy trên cùng Slim Image của Client, HTTP Probe `/healthz:3015`. |
| `vnseea` | `Deployment` + `Service` (`php-fpm`) | [`k8s/php_deployment_service.yaml`](./k8s/php_deployment_service.yaml) | Chạy **2 Replicas** chia tải FastCGI `:9000`, mount `config.php` từ `Secret` qua `subPath`. |
| `vnseea` | `Deployment` (`push-worker`) | [`k8s/worker_deployment.yaml`](./k8s/worker_deployment.yaml) | Tiến trình CLI chạy nền, tuân thủ Least Privilege (không mở `Service`, không gắn `media-pvc`). |
| `vnseea` | `Deployment` + `Service` (`mariadb`) | [`k8s/mariadb_deployment_service.yaml`](./k8s/mariadb_deployment_service.yaml) | Chiến lược `Recreate` bảo vệ `db-pvc`, `readinessProbe` kiểm tra InnoDB sẵn sàng. |
| `vnseea` | `NetworkPolicy` (`mariadb-netpol`) | [`k8s/mariadb_netpol.yaml`](./k8s/mariadb_netpol.yaml) | Tường lửa Pod khóa cổng `3306`, chỉ mở cho `php-fpm`, `push-worker` và `mariadb-backup`. |
| `vnseea` | `CronJob` (`mariadb-backup`) | [`k8s/mariadb_backup_cronjob.yaml`](./k8s/mariadb_backup_cronjob.yaml) | Sao lưu nóng `mariadb-dump --single-transaction | gzip` lúc 02:00 sáng sang `mariadb-backup-pvc` (giữ 7 ngày). |
| `vnseea` | `Deployment` + `Service` (`redis`) | [`k8s/redis_deployment_service.yaml`](./k8s/redis_deployment_service.yaml) | Cache & Pub/Sub trên RAM với `readinessProbe` (`redis-cli ping`). |
| `kube-system` | `ConfigMap` (`coredns-custom`) | [`terraform/main.tf`](./terraform/main.tf) | Quản trị mạng lõi Split-Horizon DNS (`vnseea.local -> nginx-gateway`) thu nạp qua `import {}`. |
| `vnseea` | `Namespace` + `ResourceQuota` + `LimitRange` | [`terraform/main.tf`](./terraform/main.tf) | Khóa cầu dao tổng toàn dự án (`3..12 CPU`, `3..8Gi RAM`, `20 Pods`, `5 PVCs`) & trần mặc định từng Container. |
| `monitoring` | `Namespace` + `LimitRange` | [`terraform/main.tf`](./terraform/main.tf) | Khởi tạo không gian giám sát độc lập và khóa trần CPU/RAM mặc định (`200m / 128Mi`). |
| `monitoring` | `DaemonSet` (`node-exporter`) | [`k8s/`](./k8s/) | Gắn cảm biến phần cứng (`:9100`, `/:/host:ro`) lên mọi Node trong cụm (chuyển giao Zero-Downtime qua `removed {}`). |

### 5.2. Máy Chủ Quan Sát Độc Lập — `worker1` (`192.168.1.20`)

| Dịch vụ | Địa chỉ / Cổng | Vai trò chính |
| :--- | :--- | :--- |
| `Prometheus` | `http://192.168.1.20:9090` | Thu thập Metrics từ K3s Node Exporter (`192.168.1.223:9100`) & đánh giá luật PromQL (lưu 15 ngày). |
| `Grafana` | `http://192.168.1.20:3000` | Bảng điều khiển trực quan hóa tài nguyên Server (`Dashboard ID: 1860`). |
| `Alertmanager` | `http://192.168.1.20:9093` | Gom nhóm cảnh báo và đẩy thông báo `[FIRING]` / `[RESOLVED]` về Telegram. |
| `Logstash` | `udp://192.168.1.20:5140` | Bóc tách Grok, phân luồng động đa dự án (`vnseea-logs-*`, `shop-flower-logs-*`) & báo động lỗi/DDoS. |
| `Elasticsearch` | `http://192.168.1.20:9200` | Lưu trữ và đánh chỉ mục tìm kiếm Log toàn văn. |
| `Kibana` | `http://192.168.1.20:5601` | Giao diện tạo Data Views và truy vấn KQL phân tích sự cố theo thời gian thực. |
