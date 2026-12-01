# VPC Firewall: Izinkan hanya HTTP (80), HTTPS (443), dan SSH (22)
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
