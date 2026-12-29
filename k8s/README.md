# Kiến Trúc Kubernetes (K8s): VNSEEA Hybrid Social Network

Bộ Manifest triển khai ứng dụng (`Nuxt 4 SSR/BFF` + `PHP 8.3 FPM` + `Socket.IO Realtime` + `CLI Push Worker` + `MariaDB` + `Redis` + `Nginx API Gateway`) lên **Kubernetes** (tương thích `Minikube`, `K3s` trên Ubuntu Server và các dịch vụ Managed K8s như `EKS`/`GKE`).

---

## 1. Kiến Trúc Hệ Thống Trong Namespace 

### 1.1. Luồng Truy Cập & Tự Động Co Giãn (`Ingress` -> `Services` -> `HPA`)

```mermaid
%%{init: {'flowchart': {'nodeSpacing': 20, 'rankSpacing': 28}, 'themeVariables': {'fontSize': '16px'}}}%%
flowchart TD
    User["Trình duyệt (vnseea.local)"] --> Ing["Ingress: app-ingress"] --> Gw["Service: nginx-gateway (:80)"]
    Gw --> Nuxt["nuxt (:3000)"] & RT["realtime (:3015)"] & PHP["php-fpm (:9000 x2)"]
    HPA["HPA: nuxt-hpa (1..4 Pods)"] -.-> Nuxt
    Nuxt & RT --> Redis[("redis (:6379)")]
    PHP --> DB[("mariadb (:3306)")]
```

### 1.2. Tường Lửa `NetworkPolicy` & Sao Lưu Tự Động `CronJob`

```mermaid
%%{init: {'flowchart': {'nodeSpacing': 18, 'rankSpacing': 28}, 'themeVariables': {'fontSize': '16px'}}}%%
flowchart TD
    PHP["php-fpm (Cho phép)"] & Worker["push-worker (Cho phép)"] & Cron["CronJob 02:00 (Cho phép)"] --> DB[("mariadb (:3306)")]
    Cron --> BakPVC[("mariadb-backup-pvc (.sql.gz)")]
    Block["nuxt / realtime / nginx (BỊ CHẶN)"] -.-x DB
```

### 1.3. Lưu Trữ Bền Vững (`PVC`) & Chia Sẻ File Tĩnh (`InitContainer`)

```mermaid
%%{init: {'flowchart': {'nodeSpacing': 18, 'rankSpacing': 28}, 'themeVariables': {'fontSize': '16px'}}}%%
flowchart TD
    Init["init-static"] --> Empty[("emptyDir (themes, assets)")] --> Gw["nginx-gateway"]
    Media[("media-pvc (upload)")] --- Gw & PHP["php-fpm"]
    Sec["app-secret (config.php)"] -.-> PHP & Worker["push-worker"]
    DBPVC[("db-pvc")] --- DB[("mariadb")]
```

## 2. Hướng Dẫn Triển Khai Nhanh (Quick Start)

```bash
# 1. Tạo Namespace và Secret kéo Image Private từ Docker Hub
kubectl create namespace vnseea
kubectl create secret docker-registry dockerhub-secret \
  --docker-server=https://index.docker.io/v1/ \
  --docker-username=<DOCKERHUB_USER> \
  --docker-password=<DOCKERHUB_TOKEN> \
  -n vnseea

# 2. Tạo k8s/secret.yaml từ khuôn mẫu k8s/secret.yaml.example rồi áp dụng tầng móng
cp k8s/secret.yaml.example k8s/secret.yaml
kubectl apply -f k8s/pvc.yaml -f k8s/config.yaml -f k8s/secret.yaml

# 3. Khởi chạy tầng Dữ liệu và nạp cơ sở dữ liệu ban đầu
kubectl apply -f k8s/mariadb_deployment_service.yaml -f k8s/redis_deployment_service.yaml
kubectl rollout status deploy/mariadb -n vnseea
kubectl exec -i -n vnseea deploy/mariadb -- mariadb -uroot -p<DB_PASS> vnseea < vnseea.sql

# 4. Khởi chạy tầng Ứng dụng, Cổng biên Ingress, HPA, NetworkPolicy và CronJob Backup
kubectl apply -f k8s/php_deployment_service.yaml \
              -f k8s/worker_deployment.yaml \
              -f k8s/nuxt_deployment_service.yaml \
              -f k8s/realtime_deployment_service.yaml \
              -f k8s/nginx_config.yaml \
              -f k8s/gateway_deployment_service.yaml \
              -f k8s/ingress.yaml \
              -f k8s/nuxt_hpa.yaml \
              -f k8s/mariadb_netpol.yaml \
              -f k8s/mariadb_backup_cronjob.yaml
```
