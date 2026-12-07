#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
WORK_DIR="${PROJECT_ROOT}/_tmp/panel_test_$$"
HOST_IP="127.0.0.1"
PORT="$(python3 -c 'import socket; s = socket.socket(); s.bind(("127.0.0.1", 0)); print(s.getsockname()[1]); s.close()')"
PASS_PLAIN="VaultPanelCheck#2026"
PASS_HASH="$(php -r 'echo password_hash("VaultPanelCheck#2026", PASSWORD_ARGON2ID);')"

cleanup_panel_test() {
  if [ -n "${SRV_PID:-}" ] && kill -0 "${SRV_PID}" 2>/dev/null; then
    kill "${SRV_PID}" 2>/dev/null || true
    wait "${SRV_PID}" 2>/dev/null || true
  fi
  rm -rf "${WORK_DIR}"
}
trap cleanup_panel_test EXIT

mkdir -p "${WORK_DIR}/config" "${WORK_DIR}/private_storage" "${WORK_DIR}/public/panel" "${WORK_DIR}/debug"
cp -R "${PROJECT_ROOT}/public/api" "${WORK_DIR}/public/"
cp "${PROJECT_ROOT}/public/panel/"*.php "${WORK_DIR}/public/panel/"
cp "${PROJECT_ROOT}/debug/_vault_debug.php" "${WORK_DIR}/debug/"

{
  echo "<?php"
  echo "return ["
  echo "    'admin_user' => 'vault_admin',"
  echo "    'admin_password_hash' => '${PASS_HASH}',"
  echo "    'sqlite_path' => '${WORK_DIR}/private_storage/test.sqlite',"
  echo "    'allowed_root_domains' => ['endure.digital'],"
  echo "];"
} > "${WORK_DIR}/config/vault_config.php"

php -S "${HOST_IP}:${PORT}" -t "${WORK_DIR}/public" >"${WORK_DIR}/server.log" 2>&1 &
SRV_PID=$!
sleep 1

CODE_HEALTH="$(curl -sS -o /dev/null -w "%{http_code}" "http://${HOST_IP}:${PORT}/api/health.php")"
CODE_401="$(curl -sS -o /dev/null -w "%{http_code}" "http://${HOST_IP}:${PORT}/panel/")"
CODE_200="$(curl -sS -u "vault_admin:${PASS_PLAIN}" -o "${WORK_DIR}/panel_ok.html" -w "%{http_code}" "http://${HOST_IP}:${PORT}/panel/")"

echo "health.php -> HTTP ${CODE_HEALTH}"
echo "/panel/ (unauth) -> HTTP ${CODE_401}"
echo "/panel/ (auth) -> HTTP ${CODE_200}"
if [ "${CODE_200}" != "200" ]; then
  echo "--- Panel response body on non-200 ---"
  cat "${WORK_DIR}/panel_ok.html" || true
  echo "--- Built-in PHP server log ---"
  cat "${WORK_DIR}/server.log" || true
fi

[ "${CODE_HEALTH}" = "200" ]
[ "${CODE_401}" = "401" ]
[ "${CODE_200}" = "200" ]
grep -q "ENDURE VAULT" "${WORK_DIR}/panel_ok.html"
EXP_TSV_CODE="$(curl -sS -u "vault_admin:${PASS_PLAIN}" -o "${WORK_DIR}/exp.tsv" -w "%{http_code}" "http://${HOST_IP}:${PORT}/panel/export.php?format=tsv&scope=all&columns=id,email,verticals,segments,book_slug")"
EXP_CSV_CODE="$(curl -sS -u "vault_admin:${PASS_PLAIN}" -o "${WORK_DIR}/exp.csv" -w "%{http_code}" "http://${HOST_IP}:${PORT}/panel/export.php?format=csv&scope=all&columns=id,email,verticals")"
EXP_JSON_CODE="$(curl -sS -u "vault_admin:${PASS_PLAIN}" -o "${WORK_DIR}/exp.json" -w "%{http_code}" "http://${HOST_IP}:${PORT}/panel/export.php?format=json&scope=all&columns=id,email,verticals")"
echo "export.php -> TSV=${EXP_TSV_CODE} CSV=${EXP_CSV_CODE} JSON=${EXP_JSON_CODE}"
[ "${EXP_TSV_CODE}" = "200" ]
[ "${EXP_CSV_CODE}" = "200" ]
[ "${EXP_JSON_CODE}" = "200" ]
echo "PANEL AUTH & 200 TEST PASSED."
