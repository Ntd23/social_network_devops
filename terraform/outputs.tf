output "monitoring_namespace" {
  value = kubernetes_namespace_v1.monitoring.metadata[0].name
}
output "app_namespace" {
  value = kubernetes_namespace_v1.vnseea.metadata[0].name
}
output "app_resource_quota" {
  value = kubernetes_resource_quota_v1.vnseea_quota.metadata[0].name
}