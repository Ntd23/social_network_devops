output "monitoring_namespace" {
  value = kubernetes_namespace_v1.monitoring.metadata[0].name
}
output "node_exporter_daemonset" {
  value = kubernetes_daemon_set_v1.node_exporter.metadata[0].name
}