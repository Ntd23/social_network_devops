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
resource "kubernetes_limit_range_v1" "vnseea_limits" {
  metadata {
    name      = "vnseea-default-limits"
    namespace = kubernetes_namespace_v1.vnseea.metadata[0].name
  }
  spec {
    limit {
      type = "Container"
      default_request = {
        cpu    = "25m"
        memory = "64Mi"
      }
      default = {
        cpu    = "500m"
        memory = "768Mi"
      }
    }
  }
}
resource "kubernetes_resource_quota_v1" "vnseea_quota" {
  metadata {
    name      = "vnseea-quota"
    namespace = kubernetes_namespace_v1.vnseea.metadata[0].name
  }
  spec {
    hard = {
      "requests.cpu"         = "3"
      "limits.cpu"           = "12"
      "requests.memory"      = "3Gi"
      "limits.memory"        = "8Gi"
      pods                   = "20"
      persistentvolumeclaims = "5"
    }
  }
}
resource "kubernetes_config_map_v1" "coredns_custom" {
  metadata {
    name      = "coredns-custom"
    namespace = "kube-system"
  }
  data = {
    "vnseea.override" = "rewrite name vnseea.local nginx-gateway.vnseea.svc.cluster.local\n"
  }
}
removed {
  from = kubernetes_daemon_set_v1.node_exporter
  lifecycle {
    destroy = false
  }
}
import {
  to = kubernetes_namespace_v1.vnseea
  id = "vnseea"
}
import {
  to = kubernetes_config_map_v1.coredns_custom
  id = "kube-system/coredns-custom"
}
resource "kubernetes_namespace_v1" "vnseea" {
  metadata {
    name = var.app_namespace
    labels = {
      "app.kubernetes.io/managed-by" = "terraform"
      environment                    = var.environment
    }
  }
}