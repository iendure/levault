# TODO — Imminent Tasks for ENDURE Vault

## High Priority (Immediate)
- [x] Verify `config/vault_config.php` exists with mode `0600` inside `~/www/api.endure.digital/endure_lead_vault_1.0/config/` on `hangar` and has valid `admin_user`, `PASSWORD_ARGON2ID` `admin_password_hash`, and `allowed_root_domains` including `endure.digital`.
- [x] Remove synthetic smoke test records (`%.smoke@endure.digital`, `%.remote@endure.digital`, `%.remote@mailinator.com`, `%.check@endure.digital`) from `leads` and `submissions` in the remote SQLite database on `hangar`.
- [ ] Run `./bin/remote_smoke_test_edeal.sh https://api.endure.digital/vault https://endure.digital "<USER>" "<PASS>"` to verify both unauthenticated `401` and authenticated `200` responses on `/panel/`.

## Medium Priority (Next Iterations)
- [ ] Create at least one default saved tab view in `/panel/` (e.g., `Engaged Leads`) and test `csv`, `tsv`, and `json` exports with `Select All` and `Deselect All`.
- [ ] Inspect server error logs on `hangar` if any intermittent `503` occurs during burst requests to `/api/health.php`, `/api/capture.php`, or `/panel/`.
- [ ] Run a scheduled or manual `./bin/backup_sqlite.sh` on `hangar` and confirm backup integrity.
