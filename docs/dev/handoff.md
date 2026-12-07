# ENDURE Vault — Chat Handoff Snapshot (`docs/dev/handoff.md`)

Generated at (UTC): `2026-12-05 22:04:56 UTC`

## 1. System & Continuation Context
- **Project:** ENDURE Vault (`endure_lead_vault` v1.0)
- **Live Public URL:** `https://api.endure.digital/vault/`
- **Live Panel URL:** `https://api.endure.digital/vault/panel/`
- **Remote Host & Path:** `hangar:~/www/api.endure.digital/endure_lead_vault_1.0/` (web root serves `public/`)
- **Local `config/vault_config.php` Present:** `yes (gitignored)`
- **SQLite State:** `journal_mode=wal, integrity_check=ok, leads=15, submissions=116, panel_views=0`
- **Git Branch / HEAD:** `main` @ `1723029`

## 2. Documentation & Repository Map
- `README_1.0.md` — Kept at project root as primary project README.
- `docs/dev/handoff.md` — Generated chat handoff document (`./bin/handoff.sh`).
- `docs/dev/collaboration_protocol.md` — Interaction, command formatting, and iteration rules.
- `docs/specs/quantumcms_spec_1.0.md` — Multi-site CMS telemetry & integration spec.
- `docs/governance/changelog.md` — Change log.
- `docs/governance/roadmap.md` — Planned engineering roadmap.
- `docs/governance/todo.md` — Imminent tasks.
- `public/api/` — `capture.php`, `health.php`, `telemetry_collector.js`.
- `public/panel/` — `index.php`, `lead_detail.php`, `export.php`, `export_csv.php`, `_vault_panel.php`, `.htaccess`.
- `bin/` — `validate_edeal.sh`, `smoke_test_edeal.sh`, `remote_smoke_test_edeal.sh`, `simulate_cms_cases.sh`, `handoff.sh`.

## 3. Non-Negotiable Engineering Rules
1. **Language:** Write all code, scripts, comments, commit messages, and documentation in **English**.
2. **Command blocks:** Use single consolidated command blocks starting with `clear && cd "/a/dev@local/api/endure_lead_vault_1.0" || exit 1`. Never use `sudo`, and never use `local` or `return` outside functions in Bash scripts.
3. **Security & privacy:** Never leak secrets from `config/vault_config.php`, never put local workstation paths in `README_1.0.md`, keep `private_storage/` at `0700` and sensitive files at `0600`, enforce CSRF on panel `POST` actions, and neutralize spreadsheet formula injection (`=`, `+`, `-`, `@`, `\\t`, `\\r`) in CSV/TSV exports.
4. **PHP syntax:** Keep `declare(strict_types=1);` as the very first statement after `<?php`.
5. **Sync routine:** Run `./bin/handoff.sh` and `./bin/validate_edeal.sh`, commit to `main`, and sync via `rsync -avz /a/dev@local/api/endure_lead_vault_1.0/ hangar:~/www/api.endure.digital/endure_lead_vault_1.0/`.

## 4. Recent Commits & Working Tree
- `1723029` feat(vault): add WAL-safe bin/backup_sqlite.sh with integrity verification and retention (2026-12-05)
- `b8e7b18` feat(vault): add panel brute-force protection and filtered submission exports (2026-12-05)
- `6cb2cce` feat(vault): support live raw_meta_json & storage_sources_json in panel and update todo/handoff (2026-12-05)
- `43d6451` feat(vault): persist sort order in saved views and add top books/noise metrics on dashboard (2026-12-05)
- `fbb9912` feat(vault): orbitron larger responsive UI, sorting, dynamic facets, regex filters, country meta, column export & notifications (2026-12-05)
- `51b85e5` feat(vault): fix panel export 500, enrich verticals/segments, responsive view icon & footer (2026-12-05)

Working tree status:
```text
clean
```

## 5. Imminent Next Steps
- Validate the upgraded `/panel/` GUI in the browser: Dashboard breakdowns, CRUD tab views (create/edit/delete), multi-format exports (`csv`, `tsv`, `json`) with column toggles, and full browser telemetry inspection in `lead_detail.php`.
- Run multi-site CMS simulations via `./bin/simulate_cms_cases.sh` while updating network CMS templates (`endure.digital`, `ego.cx`, `soy.cx`, `triwy.com`, `upzal.com`).
- Ensure `config/vault_config.php` on `hangar` is mode `0600` and clean synthetic test records after GUI validation.
