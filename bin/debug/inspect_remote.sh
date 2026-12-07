#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/home/hangar/www/api.endure.digital/endure_lead_vault_1.0"

echo "=== Remote config, permissions & SQLite check on hangar ==="
ssh hangar '
  ls -la "'"${APP_DIR}"'" "'"${APP_DIR}/config"'" "'"${APP_DIR}/private_storage"'" "'"${APP_DIR}/public/panel"'" 2>&1 || true
  php -r "
    \$cfgFile = \"${APP_DIR}/config/vault_config.php\";
    \$cfg = is_file(\$cfgFile) ? require \$cfgFile : [];
    echo \"config_present=\" . (is_file(\$cfgFile) ? \"yes\" : \"no\") . PHP_EOL;
    echo \"admin_user_set=\" . (!empty(\$cfg[\"admin_user\"]) ? \"yes\" : \"no\") . PHP_EOL;
    echo \"admin_hash_set=\" . (!empty(\$cfg[\"admin_password_hash\"]) ? \"yes\" : \"no\") . PHP_EOL;
  " 2>&1 || true
  if [ -f "'"${APP_DIR}/private_storage/vault_debug.log"'" ]; then
    echo "--- Recent vault_debug.log ---"
    tail -n 30 "'"${APP_DIR}/private_storage/vault_debug.log"'"
  fi
'

echo ""
echo "=== Live endpoint probe ==="
curl -i -sS --max-time 15 "https://api.endure.digital/vault/api/health.php" | head -n 12
echo ""
curl -i -sS --max-time 15 -H "Cache-Control: no-cache" "https://api.endure.digital/vault/panel/" | head -n 18
