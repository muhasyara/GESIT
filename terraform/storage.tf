# 1. Google Cloud Storage Bucket untuk Backup DB & Foto Katalog Tas
resource "google_storage_bucket" "gesit_storage" {
  name                        = "gesit-storage-${var.project_id}"
  location                    = var.region
  storage_class               = "STANDARD"
  uniform_bucket_level_access = true
  force_destroy               = false

  # Otomatis hapus file backup database yang berusia lebih dari 30 hari
  lifecycle_rule {
    condition {
      age            = 30
      matches_prefix = ["db-backups/"]
    }
    action {
      type = "Delete"
    }
  }
}

# 2. Berikan izin kepada Service Account bawaan VM hanya pada bucket GESIT
resource "google_storage_bucket_iam_member" "vm_storage_admin" {
  bucket = google_storage_bucket.gesit_storage.name
  role   = "roles/storage.objectAdmin"
  member = "serviceAccount:826188938968-compute@developer.gserviceaccount.com"
}

# 3. Jadwal Snapshot Disk Otomatis Mingguan (Disaster Recovery)
resource "google_compute_resource_policy" "weekly_snapshot" {
  name   = "gesit-weekly-snapshot-policy"
  region = var.region

  snapshot_schedule_policy {
    schedule {
      weekly_schedule {
        day_of_weeks {
          day        = "SUNDAY"
          start_time = "03:00"
        }
      }
    }

    retention_policy {
      max_retention_days    = 14
      on_source_disk_delete = "KEEP_AUTO_SNAPSHOTS"
    }
  }
}

# 4. Pasang jadwal snapshot ke boot disk gesit-vm
resource "google_compute_disk_resource_policy_attachment" "vm_disk_snapshot" {
  name = google_compute_resource_policy.weekly_snapshot.name
  disk = google_compute_instance.gesit_vm.name
  zone = var.zone
}
