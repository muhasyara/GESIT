variable "project_id" {
  description = "GCP Project ID"
  type        = string
}

variable "region" {
  description = "Region GCP (Jakarta)"
  type        = string
  default     = "asia-southeast2"
}

variable "zone" {
  description = "Zone tempat gesit-vm berada (misal: asia-southeast2-b)"
  type        = string
  default     = "asia-southeast2-b"
}

variable "vm_name" {
  description = "Nama Compute Engine VM"
  type        = string
  default     = "gesit-vm"
}

variable "static_ip_name" {
  description = "Nama Static External IP yang sudah di-reserve"
  type        = string
  default     = "gesit-static-ip"
}