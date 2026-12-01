# 1. Custom IAM Service Account untuk VM (Prinsip Least Privilege)
resource "google_service_account" "gesit_vm_sa" {
  account_id   = "gesit-vm-sa"
  display_name = "GESIT Compute Engine Service Account"
  description  = "Service account khusus VM GESIT untuk akses terbatas ke GCS"
}

# 2. VPC Firewall: Izinkan hanya HTTP (80), HTTPS (443), dan SSH (22)
resource "google_compute_firewall" "gesit_allow_web_ssh" {
  name    = "gesit-allow-web-ssh"
  network = "default"

  allow {
    protocol = "tcp"
    ports    = ["80", "443", "22"]
  }

  source_ranges = ["0.0.0.0/0"]
  target_tags   = ["gesit-server"]
}