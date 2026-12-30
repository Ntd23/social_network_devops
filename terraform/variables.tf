variable "kubeconfig_path" {
  default = "/etc/rancher/k3s/k3s.yaml"
  type    = string
}
variable "monitoring_namespace" {
  default = "monitoring"
  type    = string
}
variable "node_exporter_image" {
  default = "prom/node-exporter:v1.8.2"
  type    = string
}
variable "environment" {
  default = "production"
  type    = string
}