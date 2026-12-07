#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
TMP_SMOKE_DIR="/tmp/edeal_smoke_$$"
SERVER_LOG="${TMP_SMOKE_DIR}/php_built_in.log"
HOST_IP="127.0.0.1"
PORT="$(python3 -c 'import socket; s = socket.socket(); s.bind(("127.0.0.1", 0)); print(s.getsockname()[1]); s.close()')"
BASE_URL="http://${HOST_IP}:${PORT}"
TEST_IP="198.51.100.$(( ($$ % 200) + 10 ))"
PHP_PID=""

cleanup_smoke() {
  if [ -n "${PHP_PID}" ] && kill -0 "${PHP_PID}" 2>/dev/null; then
    kill "${PHP_PID}" 2>/dev/null || true
    wait "${PHP_PID}" 2>/dev/null || true
  fi
  rm -rf "${TMP_SMOKE_DIR}"
}
trap cleanup_smoke EXIT

cd "${PROJECT_ROOT}"
mkdir -p "${TMP_SMOKE_DIR}"

php -S "${HOST_IP}:${PORT}" -t "${PROJECT_ROOT}/public" >"${SERVER_LOG}" 2>&1 &
PHP_PID=$!
sleep 1

if ! kill -0 "${PHP_PID}" 2>/dev/null; then
  echo "ERROR: Built-in PHP server failed to start:"
  cat "${SERVER_LOG}"
  exit 1
fi

NOW_SEC="$(python3 -c 'import time; print(int(time.time()))')"
RENDERED_MS="$(( (NOW_SEC - 8) * 1000 ))"
FAST_MS="$(( NOW_SEC * 1000 ))"

echo "=== [1] Health Check ==="
HEALTH_BODY="${TMP_SMOKE_DIR}/health.json"
HEALTH_CODE="$(curl -sS -o "${HEALTH_BODY}" -w "%{http_code}" "${BASE_URL}/api/health.php")"
cat "${HEALTH_BODY}"
echo ""
echo "health.php -> HTTP ${HEALTH_CODE}"
[ "${HEALTH_CODE}" = "200" ]

echo "=== [2] Method & Origin Guards (405 & 403) ==="
CODE_405="$(curl -sS -o /dev/null -w "%{http_code}" -X GET "${BASE_URL}/api/capture.php")"
echo "GET /api/capture.php -> HTTP ${CODE_405}"
[ "${CODE_405}" = "405" ]

CODE_403="$(curl -sS -o /dev/null -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://disallowed-origin.example" \
  -H "X-Forwarded-For: ${TEST_IP}" \
  -d '{"email":"origin.check@endure.digital","website_url":""}')"
echo "Disallowed Origin POST -> HTTP ${CODE_403}"
[ "${CODE_403}" = "403" ]

echo "=== [3] Valid Multi-Step Lead Capture & Unlock ==="
VALID_BODY="${TMP_SMOKE_DIR}/valid.json"
VALID_CODE="$(curl -sS -o "${VALID_BODY}" -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://endure.digital" \
  -H "X-Forwarded-For: ${TEST_IP}" \
  -d "{\"email\":\"smoke.reader@endure.digital\",\"website_url\":\"\",\"book_slug\":\"accessible-markdown-ebooks-ch01\",\"book_title\":\"Accessible Markdown eBooks — Chapter 1\",\"book_lang\":\"en\",\"book_type\":\"non-fiction\",\"book_genres\":[\"markdown\",\"ebooks\"],\"source_url\":\"https://endure.digital/en/lab/\",\"visitor_uid\":\"uid_smoke_001\",\"rendered_at\":${RENDERED_MS},\"telemetry\":{\"cookie\":true,\"localStorage\":true,\"sessionStorage\":true,\"indexedDB\":true,\"navigation_history\":[{\"host\":\"endure.digital\",\"path\":\"/en/learn/geo-authority/\",\"vertical\":\"geo\",\"kind\":\"pillar\",\"lang\":\"en\",\"origin\":\"localStorage\",\"ts\":\"2026-12-04T19:10:00Z\"},{\"host\":\"endure.digital\",\"path\":\"/en/learn/internal-linking/\",\"vertical\":\"seo\",\"kind\":\"support\",\"lang\":\"en\",\"origin\":\"sessionStorage\",\"ts\":\"2026-12-04T19:11:00Z\"},{\"host\":\"api.endure.digital\",\"path\":\"/edeal/api/capture.php\",\"vertical\":\"systems\",\"kind\":\"lab\",\"lang\":\"en\",\"origin\":\"indexedDB\",\"ts\":\"2026-12-04T19:12:00Z\"},{\"host\":\"endure.digital\",\"path\":\"/en/lab/\",\"vertical\":\"systems\",\"kind\":\"lab\",\"lang\":\"en\",\"origin\":\"cookie\",\"ts\":\"2026-12-04T19:13:00Z\"}]}}")"
cat "${VALID_BODY}"
echo ""
echo "Valid capture -> HTTP ${VALID_CODE}"
[ "${VALID_CODE}" = "200" ]
grep -q '"unlocked":true' "${VALID_BODY}"

echo "=== [4] Anti-Noise Filters (Honeypot, Too Fast, Disposable) ==="
HP_BODY="${TMP_SMOKE_DIR}/honeypot.json"
HP_CODE="$(curl -sS -o "${HP_BODY}" -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://endure.digital" \
  -H "X-Forwarded-For: ${TEST_IP}" \
  -d "{\"email\":\"hp.bot@endure.digital\",\"website_url\":\"https://spam.example\",\"book_slug\":\"accessible-markdown-ebooks-ch01\",\"book_lang\":\"en\",\"source_url\":\"https://endure.digital/en/lab/\",\"rendered_at\":${RENDERED_MS}}")"
cat "${HP_BODY}"
echo ""
echo "Honeypot submission -> HTTP ${HP_CODE}"
[ "${HP_CODE}" = "200" ]

FAST_CODE="$(curl -sS -o /dev/null -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://endure.digital" \
  -H "X-Forwarded-For: ${TEST_IP}" \
  -d "{\"email\":\"fast.bot@endure.digital\",\"website_url\":\"\",\"book_slug\":\"accessible-markdown-ebooks-ch01\",\"book_lang\":\"en\",\"source_url\":\"https://endure.digital/en/lab/\",\"rendered_at\":${FAST_MS}}")"
echo "Too-fast submission -> HTTP ${FAST_CODE}"
[ "${FAST_CODE}" = "422" ]

DISP_CODE="$(curl -sS -o /dev/null -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://endure.digital" \
  -H "X-Forwarded-For: ${TEST_IP}" \
  -d "{\"email\":\"temp.check@mailinator.com\",\"website_url\":\"\",\"book_slug\":\"accessible-markdown-ebooks-ch01\",\"book_lang\":\"en\",\"source_url\":\"https://endure.digital/en/lab/\",\"rendered_at\":${RENDERED_MS}}")"
echo "Disposable email submission -> HTTP ${DISP_CODE}"
[ "${DISP_CODE}" = "422" ]

echo "SMOKE TESTS PASSED: Ready for https://api.endure.digital/edeal/"
