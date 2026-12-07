#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DB_PATH="${1:-${ROOT_DIR}/private_storage/endure_leads.sqlite}"
BACKUP_DIR="${2:-${ROOT_DIR}/private_storage/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"

if [ ! -f "${DB_PATH}" ]; then
  echo "ERROR: SQLite database not found at ${DB_PATH}" >&2
  exit 1
fi

mkdir -p "${BACKUP_DIR}"
chmod 0700 "${BACKUP_DIR}"

STAMP="$(date -u +%Y%m%d_%H%M%S)"
OUT_FILE="${BACKUP_DIR}/endure_leads_${STAMP}.sqlite"

php -r '
$srcPath = $argv[1];
$dstPath = $argv[2];

$src = new SQLite3($srcPath, SQLITE3_OPEN_READONLY);
$src->busyTimeout(5000);

$dst = new SQLite3($dstPath, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
$dst->busyTimeout(5000);

if (!$src->backup($dst)) {
    fwrite(STDERR, "ERROR: SQLite3::backup() failed\n");
    exit(1);
}

$src->close();
$res = (string)$dst->querySingle("PRAGMA integrity_check;");
$dst->close();

if ($res !== "ok") {
    fwrite(STDERR, "ERROR: Backup integrity_check returned: " . $res . "\n");
    exit(1);
}
echo "BACKUP_OK: " . $dstPath . " (integrity_check=" . $res . ")" . PHP_EOL;
' "${DB_PATH}" "${OUT_FILE}"

chmod 0600 "${OUT_FILE}"
find "${BACKUP_DIR}" -maxdepth 1 -type f -name 'endure_leads_*.sqlite' -mtime +"${RETENTION_DAYS}" -delete
