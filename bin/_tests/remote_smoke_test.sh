#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -lt 1 ] || [ -z "${1:-}" ]; then
  echo "Usage: $0 <BASE_URL> [ORIGIN_URL] [PANEL_USER] [PANEL_PASS]"
  echo "Example: $0 https://api.endure.digital/vault https://endure.digital"
  exit 1
fi

BASE_URL="${1%/}"
ORIGIN_URL="${2:-https://endure.digital}"
PANEL_USER="${3:-}"
PANEL_PASS="${4:-}"
TMP_REMOTE_DIR="/tmp/edeal_remote_smoke_$$"
TEST_IP="203.0.113.$(( ($$ % 200) + 10 ))"

cleanup_remote() {
  rm -rf "${TMP_REMOTE_DIR}"
}
trap cleanup_remote EXIT

mkdir -p "${TMP_REMOTE_DIR}"

NOW_SEC="$(python3 -c 'import time; print(int(time.time()))')"
RENDERED_MS="$(( (NOW_SEC - 10) * 1000 ))"

echo "=== [1/4] Remote Health Probe (${BASE_URL}/api/health.php) ==="
HEALTH_JSON="${TMP_REMOTE_DIR}/health.json"
HEALTH_CODE="$(curl -sS -o "${HEALTH_JSON}" -w "%{http_code}" "${BASE_URL}/api/health.php")"
cat "${HEALTH_JSON}"
echo ""
echo "health.php -> HTTP ${HEALTH_CODE}"
[ "${HEALTH_CODE}" = "200" ]

echo "=== [2/4] Remote Method & Origin Guards (405 & 403) ==="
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

echo "=== [3/4] Remote Valid Capture & Unlock ==="
VALID_JSON="${TMP_REMOTE_DIR}/valid.json"
VALID_CODE="$(curl -sS -o "${VALID_JSON}" -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: ${ORIGIN_URL}" \
  -H "X-Forwarded-For: ${TEST_IP}" \
  -d "{\"email\":\"remote.smoke@endure.digital\",\"website_url\":\"\",\"book_slug\":\"accessible-markdown-ebooks-ch01\",\"book_title\":\"Accessible Markdown eBooks — Chapter 1\",\"book_lang\":\"en\",\"book_type\":\"non-fiction\",\"book_genres\":[\"markdown\",\"ebooks\"],\"source_url\":\"${ORIGIN_URL}/en/lab/\",\"visitor_uid\":\"uid_remote_smoke_001\",\"rendered_at\":${RENDERED_MS},\"telemetry\":{\"cookie\":true,\"localStorage\":true,\"sessionStorage\":true,\"indexedDB\":true,\"navigation_history\":[{\"host\":\"endure.digital\",\"path\":\"/en/learn/geo-authority/\",\"vertical\":\"geo\",\"kind\":\"pillar\",\"lang\":\"en\",\"origin\":\"localStorage\",\"ts\":\"2026-12-04T19:10:00Z\"},{\"host\":\"endure.digital\",\"path\":\"/en/lab/\",\"vertical\":\"systems\",\"kind\":\"lab\",\"lang\":\"en\",\"origin\":\"cookie\",\"ts\":\"2026-12-04T19:13:00Z\"}]}}")"
cat "${VALID_JSON}"
echo ""
echo "Valid capture -> HTTP ${VALID_CODE}"
[ "${VALID_CODE}" = "200" ]
grep -q '"unlocked":true' "${VALID_JSON}"

echo "=== [4/4] Remote Anti-Noise & /panel/ Guards ==="
HP_JSON="${TMP_REMOTE_DIR}/honeypot.json"
HP_CODE="$(curl -sS -o "${HP_JSON}" -w "%{http_code}" -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: ${ORIGIN_URL}" \
  -H "X-Forwarded-For: ${TEST_IP}" \
  -d "{\"email\":\"hp.remote@endure.digital\",\"website_url\":\"https://spam.example\",\"book_slug\":\"accessible-markdown-ebooks-ch01\",\"book_lang\":\"en\",\"source_url\":\"${ORIGIN_URL}/en/lab/\",\"rendered_at\":${RENDERED_MS}}")"
cat "${HP_JSON}"
echo ""
echo "Honeypot submission -> HTTP ${HP_CODE}"
[ "${HP_CODE}" = "200" ]

PANEL_HDR="${TMP_REMOTE_DIR}/panel.hdr"
PANEL_UNAUTH_CODE="$(curl -sS -D "${PANEL_HDR}" -o /dev/null -w "%{http_code}" "${BASE_URL}/panel/")"
echo "GET /panel/ (unauthenticated) -> HTTP ${PANEL_UNAUTH_CODE}"
[ "${PANEL_UNAUTH_CODE}" = "401" ]
grep -qi "x-robots-tag: noindex" "${PANEL_HDR}"

if [ -n "${PANEL_USER}" ] && [ -n "${PANEL_PASS}" ]; then
  PANEL_AUTH_CODE="$(curl -sS -u "${PANEL_USER}:${PANEL_PASS}" -o /dev/null -w "%{http_code}" "${BASE_URL}/panel/")"
  echo "GET /panel/ (authenticated) -> HTTP ${PANEL_AUTH_CODE}"
  [ "${PANEL_AUTH_CODE}" = "200" ]
fi

echo "REMOTE SMOKE PASSED: ${BASE_URL}"
