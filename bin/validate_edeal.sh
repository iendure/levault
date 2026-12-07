#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
TMP_WORK_DIR="/tmp/edeal_validate_$$"
TMP_DB="${TMP_WORK_DIR}/validate_wal.sqlite"
TMP_BACKUP_DIR="${TMP_WORK_DIR}/backups"

cleanup_validate() {
  rm -rf "${TMP_WORK_DIR}"
}
trap cleanup_validate EXIT

cd "${PROJECT_ROOT}"
mkdir -p "${TMP_WORK_DIR}" "${TMP_BACKUP_DIR}"

echo "=== [1/4] PHP Syntax Check (config & public) ==="
find config public -type f -name "*.php" -print0 | sort -z | xargs -0 -n1 php -l

echo "=== [2/4] JavaScript Syntax Check ==="
if command -v node >/dev/null 2>&1 && [ -f "public/api/telemetry_collector.js" ]; then
  node --check public/api/telemetry_collector.js
else
  echo "SKIP: node not available or telemetry_collector.js missing"
fi

echo "=== [3/4] Documentation & Repository Guard Check ==="
if [ -f "README_1.0.md" ]; then
  wc -l -w -c README_1.0.md
fi
if [ -f ".gitignore" ]; then
  grep -q "config/vault_config.php" .gitignore && echo "OK: .gitignore protects config/vault_config.php"
fi

echo "=== [4/4] SQLite WAL Mode, Foreign Keys, Integrity & Backup Script ==="
php -r '
$dbPath = $argv[1];
$pdo = new PDO("sqlite:" . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec("PRAGMA journal_mode = WAL;");
$pdo->exec("PRAGMA synchronous = NORMAL;");
$pdo->exec("PRAGMA foreign_keys = ON;");
$pdo->exec("PRAGMA busy_timeout = 5000;");

$mode = $pdo->query("PRAGMA journal_mode;")->fetchColumn();
$fk = $pdo->query("PRAGMA foreign_keys;")->fetchColumn();
$integrity = $pdo->query("PRAGMA integrity_check;")->fetchColumn();

echo "SQLite journal_mode=" . $mode . " foreign_keys=" . $fk . " integrity_check=" . $integrity . "\n";
if (strtolower((string)$mode) !== "wal" || (int)$fk !== 1 || strtolower((string)$integrity) !== "ok") {
    fwrite(STDERR, "ERROR: SQLite WAL or integrity validation failed.\n");
    exit(1);
}
' "${TMP_DB}"

if [ -x "bin/backup_sqlite.sh" ]; then
  ./bin/backup_sqlite.sh "${TMP_DB}" "${TMP_BACKUP_DIR}"
  ls -lh "${TMP_BACKUP_DIR}"
fi

echo "VALIDATION PASSED: Project ready for https://api.endure.digital/edeal/"
