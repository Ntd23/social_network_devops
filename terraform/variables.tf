variable "kubeconfig_path" {
  default = "/etc/rancher/k3s/k3s.yaml"
  type    = string
}
variable "monitoring_namespace" {
  default = "monitoring"
  type    = string
}
variable "app_namespace" {
  default = "vnseea"
  type    = string
}
variable "environment" {
  default = "production"
  type    = string
}