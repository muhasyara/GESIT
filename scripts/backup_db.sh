#!/usr/bin/env bash
set -euo pipefail

#!/usr/bin/env bash
set -euo pipefail
export PATH="$PATH:/snap/bin:/usr/local/bin"

cd ~/gesit

# Muat variabel dari .env
set -a
source .env
set +a

if [ -z "${GCS_BUCKET_NAME:-}" ]; then
    echo "[ERROR] GCS_BUCKET_NAME belum diatur di .env"
    exit 1
fi

TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_FILE="/tmp/gesit_db_${TIMESTAMP}.sql.gz"

echo "[INFO] Memulai backup database ${DB_DATABASE} pada ${TIMESTAMP}..."

# Dump database dari container MariaDB dan kompres langsung
docker exec gesit-db mariadb-dump -u root -p"${DB_ROOT_PASSWORD}" "${DB_DATABASE}" | gzip > "${BACKUP_FILE}"

# Upload ke Google Cloud Storage
gcloud storage cp "${BACKUP_FILE}" "gs://${GCS_BUCKET_NAME}/db-backups/gesit_db_${TIMESTAMP}.sql.gz"

# Hapus file sementara di VM
rm -f "${BACKUP_FILE}"

echo "[SUKSES] Backup berhasil diunggah ke gs://${GCS_BUCKET_NAME}/db-backups/gesit_db_${TIMESTAMP}.sql.gz"