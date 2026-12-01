output "vm_static_ip" {
  description = "Static External IP milik gesit-vm"
  value       = google_compute_address.gesit_ip.address
}

output "gcs_bucket_name" {
  description = "Nama GCS Bucket (masukkan ke GitHub Secret GCS_BUCKET_NAME)"
  value       = google_storage_bucket.gesit_storage.name
}

output "vm_service_account" {
  description = "Email Service Account yang terpasang pada VM"
  value       = "826188938968-compute@developer.gserviceaccount.com"
}
