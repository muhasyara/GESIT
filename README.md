# GESIT — Sistem Manajemen Inventaris Berbasis Web (Cloud-Native Architecture)

**GESIT** adalah aplikasi manajemen inventaris berbasis web untuk mengelola pencatatan stok produk tas, manajemen harga, serta jejak audit aktivitas pengguna (*Admin* dan *Karyawan Gudang*). Proyek ini dirancang menggunakan arsitektur **Pragmatic Cloud-Native** yang mengombinasikan kontainerisasi multi-layanan, **Infrastructure as Code (Terraform)**, pengujian perangkat lunak otomatis (**PHPUnit**), serta pipeline **CI/CD GitHub Actions** di atas **Google Cloud Platform (GCP)**.

---

## 1. Arsitektur Infrastruktur

Infrastruktur produksi berjalan di region **Jakarta (`asia-southeast2` / zona `asia-southeast2-b`)** dengan pemisahan layanan ke dalam empat container terisolasi dan dua lapisan pencadangan data *off-site*:

```text
[Client Browser]
       │ HTTPS (Port 443) via DuckDNS (*.duckdns.org)
       ▼
┌────────────────────────────────────────────────────────────────────────────┐
│ Google Cloud Platform (Project: project-hafidz-diandra | asia-southeast2)  │
│                                                                            │
│  [Static External IP: 34.101.83.81] ──▶ [VPC Firewall: TCP 80, 443, 22]     │
│                                                │                           │
│                                                ▼                           │
│  ┌──────────────────────────────────────────────────────────────────────┐  │
│  │ Compute Engine: gesit-vm (e2-small | 2 vCPU, 2 GB RAM | 20 GB SSD)   │  │
│  │  ┌────────────────────────────────────────────────────────────────┐  │  │
│  │  │ Docker Bridge Network: gesit-net (restart: unless-stopped)     │  │  │
│  │  │                                                                │  │  │
│  │  │  [gesit-proxy] ──▶ [gesit-web] ──▶ [gesit-app] ──▶ [gesit-db]  │  │  │
│  │  │   Caddy 2 SSL       Nginx:80       PHP-FPM 8.3     MariaDB 10  │  │  │
│  │  │   (:80 / :443)     (Static UI)      (:9000)         (:3306)    │  │  │
│  │  └────────────────────────────────────────────────────────┬───────┘  │  │
│  └───────────────────────────────────────────────────────────┼──────────┘  │
│                                                              │             │
│               Cronjob 02:00 WIB (backup_db.sh)               │             │
│               ┌──────────────────────────────────────────────┘             │
│               ▼                                                            │
│  ┌───────────────────────────────────┐   ┌──────────────────────────────┐  │
│  │ Google Cloud Storage (GCS Bucket) │   │ GCP Scheduled Disk Snapshot  │  │
│  │ gesit-storage-project-hafidz-...  │   │ gesit-weekly-snapshot-policy │  │
│  │ - /db-backups/ (Lifecycle 30 hr)  │   │ - Setiap Minggu 03:00 (14h)  │  │
│  │ - /katalog-tas/ (Aset Foto)       │   └──────────────────────────────┘  │
│  └───────────────────────────────────┘                                     │
└────────────────────────────────────────────────────────────────────────────┘
```

### Komponen Utama

| Lapisan | Teknologi / Layanan | Peran & Tanggung Jawab |
| :--- | :--- | :--- |
| **Reverse Proxy & SSL** | `caddy:2-alpine` (`gesit-proxy`) | Terminasi HTTPS otomatis (Let's Encrypt) dan pengalihan HTTP ke HTTPS. |
| **Web Server** | `nginx:alpine` (`gesit-web`) | Menyajikan aset frontend statis (`HTML`, `CSS`, `JS`) dan meneruskan `/api/*.php` ke PHP-FPM. |
| **Backend API** | `php:8.3-fpm-alpine` (`gesit-app`) | Menjalankan REST API (`api_login.php`, `api_barang.php`, `api_logs.php`) dengan `mysqli` & `validator.php`. |
| **Database** | `mariadb:10.11` (`gesit-db`) | Menyimpan basis data `db_inventaris` (`tas`, `users`, `logs`) pada Docker Volume `db_data`. |
| **Object Storage & DR** | Google Cloud Storage & Disk Snapshot | Backup harian database terkompresi (`.sql.gz`, retensi 30 hari) dan snapshot disk mingguan (retensi 14 hari). |
| **Infrastructure as Code** | Terraform (`>= 1.6.0`) | Mengelola VM, Static IP, VPC Firewall, GCS Bucket, dan Snapshot Policy secara deklaratif. |
| **CI/CD & Testing** | GitHub Actions, PHPUnit 11, GHCR | Linting PHP, Unit & API Integration Test, build container image, serta deploy otomatis ke GCP. |

---

## 2. Struktur Direktori Proyek

```text
GESIT/
├── .github/
│   └── workflows/
│       └── ci-cd.yml                  # Pipeline CI/CD 3-stage (Test, Build & Push, Deploy)
├── database/
│   └── db_inventaris.sql              # Skema awal & data seed database MariaDB
├── docker/
│   ├── caddy/                         # Konfigurasi Caddyfile reverse proxy
│   ├── nginx/                         # Dockerfile & konfigurasi server block Nginx
│   └── php/                           # Dockerfile & konfigurasi PHP-FPM 8.3
├── scripts/
│   └── backup_db.sh                   # Skrip cronjob backup MariaDB -> Google Cloud Storage
├── src/
│   ├── api/                           # Endpoint REST API (koneksi.php, validator.php, api_*.php)
│   ├── index.html                     # Halaman utama dashboard inventaris
│   ├── login.html                     # Halaman autentikasi pengguna
│   ├── script.js                      # Logika interaksi frontend & konsumsi API
│   └── style.css                      # Styling antarmuka pengguna
├── terraform/
│   ├── providers.tf                   # Konfigurasi Google Cloud Provider (Keyless ADC)
│   ├── variables.tf                   # Variabel project_id, region, zone, dan nama resource
│   ├── network_iam.tf                 # Aturan VPC Firewall (port 80, 443, 22)
│   ├── storage.tf                     # GCS Bucket (lifecycle 30 hari) & Weekly Disk Snapshot
│   ├── compute.tf                     # Static External IP & Compute Engine VM (gesit-vm)
│   └── outputs.tf                     # Output IP publik, nama bucket GCS, dan Service Account
├── tests/
│   ├── Unit/
│   │   └── InventoryValidatorTest.php # Pengujian unit validasi input, sanitasi XSS, & otorisasi role
│   └── Integration/
│       └── ApiEndpointTest.php        # Pengujian integrasi HTTP endpoint login & CRUD barang
├── .env.example                       # Template variabel lingkungan
├── composer.json                      # Konfigurasi autoload & dependensi PHPUnit (dev)
├── docker-compose.dev.yml             # Konfigurasi Docker untuk pengembangan lokal (port 8080)
└── docker-compose.yml                 # Konfigurasi Docker untuk lingkungan produksi GCP
```

---

## 3. Menjalankan di Lingkungan Lokal (Local Development)

### Prasyarat
* **Docker Desktop** (atau Docker Engine + Docker Compose v2)
* **Git**
* *(Opsional)* **PHP 8.3** & **Composer** jika ingin menjalankan PHPUnit secara lokal

### Langkah Instalasi & Menjalankan Aplikasi
1. **Clone repository dan pindah ke branch `dev`:**
   ```bash
   git clone -b dev https://github.com/diandraparamithaaa/GESIT.git
   cd GESIT
   ```
2. **Siapkan file konfigurasi lingkungan:**
   ```bash
   cp .env.example .env
   ```
   *(Pastikan nilai `APP_PORT=8080` pada `.env` lokal).*
3. **Jalankan seluruh container lokal:**
   ```bash
   docker compose -f docker-compose.dev.yml up -d --build
   ```
4. **Akses aplikasi di browser:**
   * Halaman Login: `http://localhost:8080/login.html`
   * Akun bawaan (`db_inventaris.sql`):
     * **Admin:** `admin` / `passadmin`
     * **Karyawan:** `karyawan` / `passkaryawan`

### Menjalankan Pengujian Otomatis (PHPUnit) Secara Lokal
```bash
composer install
./vendor/bin/phpunit tests/Unit
./vendor/bin/phpunit tests/Integration
```

### Mematikan Lingkungan Lokal
```bash
docker compose -f docker-compose.dev.yml down
```
*(Jangan menambahkan flag `-v` agar data database lokal pada Docker volume tetap tersimpan).*

---

## 4. Pipeline CI/CD & GitHub Secrets

Pengembangan kode menerapkan strategi **2-Branch (`dev` dan `main`)** yang diotomatisasi melalui `.github/workflows/ci-cd.yml`:

1. **Stage 1 — Continuous Integration (`ci-test`):** Berjalan pada setiap `push` ke `dev` atau `main`. Melakukan *syntax linting* (`php -l`), menjalankan `tests/Unit` (PHPUnit), menyalakan stack Docker Compose sementara di runner GitHub, dan menjalankan `tests/Integration`.
2. **Stage 2 — Build & Push (`build-and-push`):** Berjalan saat kode di-merge ke `main`. Membangun image produksi `gesit-web:latest` dan `gesit-app:latest`, lalu mengunggahnya ke **GitHub Container Registry (`ghcr.io`)**.
3. **Stage 3 — Continuous Deployment (`deploy-to-gcp`):** Menyalin `docker-compose.yml`, `db_inventaris.sql`, dan `scripts/backup_db.sh` ke VM GCP via SCP, menyuntikkan `.env` dari GitHub Secrets, mendaftarkan *cronjob* backup harian pukul `02:00`, dan memperbarui container tanpa menghapus volume database.

### Daftar GitHub Repository Secrets Wajib

| Nama Secret | Keterangan |
| :--- | :--- |
| `VM_HOST` | Alamat Static External IP VM GCP (`34.101.83.81`) |
| `VM_USERNAME` | Username SSH Linux pada VM GCP |
| `VM_SSH_KEY` | Private key SSH (Ed25519) untuk autentikasi deployment otomatis |
| `DOMAIN_NAME` | Subdomain DuckDNS (`*.duckdns.org`) untuk sertifikat HTTPS Caddy |
| `GCS_BUCKET_NAME` | Nama bucket Google Cloud Storage (`gesit-storage-project-hafidz-diandra`) |
| `DB_DATABASE` | Nama database produksi (`db_inventaris`) |
| `DB_USERNAME` | Username database aplikasi |
| `DB_PASSWORD` | Password database aplikasi |
| `DB_ROOT_PASSWORD` | Password root MariaDB |

---

## 5. Manajemen Infrastruktur (Terraform) & Operasional Cloud

### Provisioning via Google Cloud Shell (Keyless Authentication / ADC)
Seluruh konfigurasi IaC di folder `terraform/` dieksekusi tanpa file kunci JSON statis untuk mematuhi kebijakan keamanan organisasi GCP (`iam.disableServiceAccountKeyCreation`):

```bash
cd ~/GESIT/terraform
terraform init
terraform plan -var="project_id=project-hafidz-diandra" -var="zone=asia-southeast2-b"
terraform apply -var="project_id=project-hafidz-diandra" -var="zone=asia-southeast2-b"
```

### Operasional Harian Server Produksi
* **Menguji Backup Database Manual ke GCS:**
  ```bash
  ~/gesit/scripts/backup_db.sh
  ```
* **Menghentikan & Menyalakan Ulang VM (Efisiensi Biaya):**
  * **Stop VM:** Google Cloud Console $\rightarrow$ **Compute Engine** $\rightarrow$ **VM instances** $\rightarrow$ `gesit-vm` $\rightarrow$ **Stop**.
  * **Start VM:** Pilih **Start / Resume** pada `gesit-vm`. Seluruh container (`proxy`, `web`, `app`, `db`) dan sertifikat HTTPS akan otomatis aktif kembali dalam ~20–30 detik berkat kebijakan `restart: unless-stopped`.