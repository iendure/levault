#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
TMP_SIM_DIR="/tmp/edeal_cms_sim_$$"
HOST_IP="127.0.0.1"
PORT="$(python3 -c 'import socket; s = socket.socket(); s.bind(("127.0.0.1", 0)); print(s.getsockname()[1]); s.close()')"
BASE_URL="${1:-http://${HOST_IP}:${PORT}}"
STARTED_LOCAL_SERVER=0
PHP_PID=""

cleanup_sim() {
  if [ "${STARTED_LOCAL_SERVER}" -eq 1 ] && [ -n "${PHP_PID}" ] && kill -0 "${PHP_PID}" 2>/dev/null; then
    kill "${PHP_PID}" 2>/dev/null || true
    wait "${PHP_PID}" 2>/dev/null || true
  fi
  rm -rf "${TMP_SIM_DIR}"
}
trap cleanup_sim EXIT

cd "${PROJECT_ROOT}"
mkdir -p "${TMP_SIM_DIR}"

if [ "$#" -lt 1 ]; then
  php -S "${HOST_IP}:${PORT}" -t "${PROJECT_ROOT}/public" >"${TMP_SIM_DIR}/sim_php.log" 2>&1 &
  PHP_PID=$!
  STARTED_LOCAL_SERVER=1
  sleep 1
fi

BASE_URL="${BASE_URL%/}"
NOW_SEC="$(python3 -c 'import time; print(int(time.time()))')"
RENDERED_MS="$(( (NOW_SEC - 15) * 1000 ))"
FAST_MS="$(( NOW_SEC * 1000 ))"

run_case() {
  local case_name="$1"
  local origin_hdr="$2"
  local fake_ip="$3"
  local payload_file="$4"
  local expected_code="$5"

  local resp_file="${TMP_SIM_DIR}/${case_name}.json"
  local code
  code="$(curl -sS -o "${resp_file}" -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
    -H "Content-Type: application/json" \
    -H "Origin: ${origin_hdr}" \
    -H "X-Forwarded-For: ${fake_ip}" \
    --data-binary "@${payload_file}")"

  echo "[CASE] ${case_name} -> HTTP ${code} (expected ${expected_code})"
  cat "${resp_file}"
  echo ""
  [ "${code}" = "${expected_code}" ]
}

printf '%s\n' "{
  \"email\": \"sim.crosssite.$$@endure.digital\",
  \"website_url\": \"\",
  \"book_slug\": \"quantum-cms-architecture-guide\",
  \"book_title\": \"Quantum CMS Architecture Guide\",
  \"book_lang\": \"en\",
  \"book_type\": \"technical-manual\",
  \"book_genres\": [\"architecture\", \"cms\", \"seo\"],
  \"source_url\": \"https://upzal.com/en/guides/quantum-cms/\",
  \"visitor_uid\": \"uid_sim_cross_101\",
  \"rendered_at\": ${RENDERED_MS},
  \"telemetry\": {
    \"cookie\": true,
    \"localStorage\": true,
    \"sessionStorage\": true,
    \"indexedDB\": true,
    \"navigation_history\": [
      {\"host\": \"endure.digital\", \"path\": \"/en/learn/geo-authority/\", \"vertical\": \"geo\", \"kind\": \"pillar\", \"lang\": \"en\", \"origin\": \"localStorage\", \"ts\": \"2026-12-04T20:00:00Z\"},
      {\"host\": \"ego.cx\", \"path\": \"/en/demos/entity-graph/\", \"vertical\": \"seo\", \"kind\": \"demo\", \"lang\": \"en\", \"origin\": \"sessionStorage\", \"ts\": \"2026-12-04T20:03:00Z\"},
      {\"host\": \"soy.cx\", \"path\": \"/es/constelaciones/intro/\", \"vertical\": \"bioenergetics\", \"kind\": \"article\", \"lang\": \"es\", \"origin\": \"indexedDB\", \"ts\": \"2026-12-04T20:06:00Z\"},
      {\"host\": \"upzal.com\", \"path\": \"/en/guides/quantum-cms/\", \"vertical\": \"systems\", \"kind\": \"guide\", \"lang\": \"en\", \"origin\": \"cookie\", \"ts\": \"2026-12-04T20:09:00Z\"}
    ]
  }
}" > "${TMP_SIM_DIR}/c1.json"
run_case "01_cross_domain_multi_vertical" "https://upzal.com" "198.51.100.21" "${TMP_SIM_DIR}/c1.json" "200"

printf '%s\n' "{
  \"email\": \"sim.crosssite.$$@endure.digital\",
  \"website_url\": \"\",
  \"book_slug\": \"intraconnected-seo-playbook\",
  \"book_title\": \"Intraconnected SEO Playbook\",
  \"book_lang\": \"es\",
  \"book_type\": \"playbook\",
  \"book_genres\": [\"seo\", \"internal-linking\"],
  \"source_url\": \"https://endure.digital/es/biblioteca/intraconnected-seo/\",
  \"visitor_uid\": \"uid_sim_cross_101\",
  \"rendered_at\": ${RENDERED_MS},
  \"telemetry\": {
    \"cookie\": true,
    \"localStorage\": true,
    \"sessionStorage\": false,
    \"indexedDB\": true,
    \"navigation_history\": [
      {\"host\": \"endure.digital\", \"path\": \"/es/biblioteca/intraconnected-seo/\", \"vertical\": \"seo\", \"kind\": \"book\", \"lang\": \"es\", \"origin\": \"cookie\", \"ts\": \"2026-12-04T20:15:00Z\"}
    ]
  }
}" > "${TMP_SIM_DIR}/c2.json"
run_case "02_returning_multi_book_es" "https://endure.digital" "198.51.100.$(( 100 + ($$ % 120) ))" "${TMP_SIM_DIR}/c2.json" "200"

printf '%s\n' "{
  \"email\": \"sim.honeypot@endure.digital\",
  \"website_url\": \"https://bot-link.example\",
  \"book_slug\": \"quantum-cms-architecture-guide\",
  \"book_lang\": \"en\",
  \"source_url\": \"https://endure.digital/en/lab/\",
  \"rendered_at\": ${RENDERED_MS}
}" > "${TMP_SIM_DIR}/c3.json"
run_case "03_honeypot_bot" "https://endure.digital" "198.51.100.$(( 121 + ($$ % 120) ))" "${TMP_SIM_DIR}/c3.json" "200"

printf '%s\n' "{
  \"email\": \"sim.throwaway@guerrillamail.com\",
  \"website_url\": \"\",
  \"book_slug\": \"quantum-cms-architecture-guide\",
  \"book_lang\": \"en\",
  \"source_url\": \"https://endure.digital/en/lab/\",
  \"rendered_at\": ${RENDERED_MS}
}" > "${TMP_SIM_DIR}/c4.json"
run_case "04_disposable_email_422" "https://endure.digital" "198.51.100.24" "${TMP_SIM_DIR}/c4.json" "422"

printf '%s\n' "{
  \"email\": \"sim.instant@endure.digital\",
  \"website_url\": \"\",
  \"book_slug\": \"quantum-cms-architecture-guide\",
  \"book_lang\": \"en\",
  \"source_url\": \"https://endure.digital/en/lab/\",
  \"rendered_at\": ${FAST_MS}
}" > "${TMP_SIM_DIR}/c5.json"
INSTANT_CODE="$(curl -sS -o "${TMP_SIM_DIR}/c5.json.out" -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://endure.digital" \
  -H "X-Forwarded-For: 198.51.100.25" \
  --data-binary "@${TMP_SIM_DIR}/c5.json")"
echo "[CASE] 05_instant_timing -> HTTP ${INSTANT_CODE}"
cat "${TMP_SIM_DIR}/c5.json.out"
echo ""

echo "CMS SIMULATION SUITE COMPLETED."
