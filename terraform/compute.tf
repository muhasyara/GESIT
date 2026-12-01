# 1. Static External IP
resource "google_compute_address" "gesit_ip" {
  name         = var.static_ip_name
  region       = var.region
  address_type = "EXTERNAL"
}

# 2. Compute Engine VM
resource "google_compute_instance" "gesit_vm" {
  name                      = var.vm_name
  machine_type              = "e2-small"
  zone                      = var.zone
  allow_stopping_for_update = true

  tags = ["http-server", "https-server", "gesit-server"]

  boot_disk {
    initialize_params {
      image = "ubuntu-os-cloud/ubuntu-2204-lts"
      size  = 20
      type  = "pd-balanced"
    }
  }

  network_interface {
    network = "default"
    access_config {
      nat_ip = google_compute_address.gesit_ip.address
    }
  }

  service_account {
    email  = "826188938968-compute@developer.gserviceaccount.com"
    scopes = ["cloud-platform"]
  }

  lifecycle {
    ignore_changes = [
      boot_disk,
      metadata,
      metadata_startup_script,
      shielded_instance_config,
      network_interface,
      scheduling,
      key_revocation_action_type
    ]
  }
}
