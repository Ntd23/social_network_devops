resource "kubernetes_namespace_v1" "monitoring" {
  metadata {
    name = var.monitoring_namespace
    labels = {
      "app.kubernetes.io/managed-by" = "terraform"
      environment                    = var.environment
    }
  }
}
resource "kubernetes_limit_range_v1" "monitoring_limits" {
  metadata {
    name      = "monitoring-default-limits"
    namespace = kubernetes_namespace_v1.monitoring.metadata[0].name
  }
  spec {
    limit {
      type = "Container"
      default = {
        cpu    = "200m"
        memory = "128Mi"
      }
      default_request = { cpu = "50m", memory = "64Mi" }
    }
  }
}
resource "kubernetes_daemon_set_v1" "node_exporter" {
  metadata {
    name      = "node-exporter"
    namespace = kubernetes_namespace_v1.monitoring.metadata[0].name
  }
  spec {
    selector {
      match_labels = {
        app = "node-exporter"
      }
    }
    template {
      metadata {
        labels = {
          app = "node-exporter"
        }
      }
      spec {
        host_network = true
        host_pid     = true
        container {
          name  = "node-exporter"
          image = var.node_exporter_image
          args  = ["--path.rootfs=/host"]
          port {
            container_port = 9100
            host_port      = 9100
            name           = "metrics"
          }
          volume_mount {
            name       = "host-root"
            mount_path = "/host"
            read_only  = true
          }
        }
        volume {
          name = "host-root"
          host_path {
            path = "/"
          }
        }
      }
    }
  }
}

