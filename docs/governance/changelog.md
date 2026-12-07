# Changelog — ENDURE Vault

All notable changes to **ENDURE Vault** (`endure_lead_vault`) are documented in this file.

## [1.0.x] — 2026-12-04 to 2026-12-05

### Added
- **LLM Handoff & Governance Suite:** Added `LLM_HANDOFF.md`, `CHANGELOG.md`, `ROADMAP.md`, `TODO.md`, and `docs/COLLABORATION_PROTOCOL.md` for autonomous LLM continuation.
- **Saved Filtered Tab Views (`CRUD`):** Added `panel_views` table in SQLite (`endure_leads.sqlite`) with create, update/pin, and delete actions protected by CSRF tokens.
- **Multi-Format Export Engine (`public/panel/export.php`):** Added `csv`, `tsv`, and `json` exports supporting `filtered` and `all` scopes, custom column selection, `Select All` / `Deselect All` UI controls, and formula-injection escaping (`vault_panel_safe_cell`).
- **Validation & Smoke Scripts:** Added `bin/validate_edeal.sh`, `bin/smoke_test_edeal.sh`, and parameterized `bin/remote_smoke_test_edeal.sh` targeting `https://api.endure.digital/vault`.
- **Theme & Favicon:** Applied `#00e0af` accent borders and highlights across the dark `/panel/` interface with an inline `#00e0af` SVG favicon.

### Changed
- **Admin Route Standardization:** Migrated administrative views from `/admin` to `/panel` (`public/panel/index.php`, `public/panel/lead_detail.php`, `public/panel/export_csv.php`).
- **Lead Inspector (`public/panel/lead_detail.php`):** Added CSRF-protected lead status transitions (`active`, `engaged`, `customer`, `blocked`), submission audit logs, and decoded `navigation_history` step inspection.
- **Hosting Path Alignment:** Aligned remote deployment target with `hangar:~/www/api.endure.digital/endure_lead_vault_1.0/` serving `https://api.endure.digital/vault/`.

### Fixed
- **PHP `strict_types` Ordering:** Ensured `declare(strict_types=1);` remains the first statement immediately after `<?php` across PHP scripts.
- **`.htaccess` Hardening:** Restricted `private_storage/`, `config/`, `.git/`, scripts, and SQLite/WAL/log files, disallowed unwanted HTTP methods, and enforced `noindex, nofollow, noarchive` and `no-store, private` headers on `/panel/`.
- **Test Isolation:** Rotated simulated client IPs in local/remote smoke tests so repeated runs do not hit IP rate limits prematurely.

- **Panel UX, Export & Telemetry Enrichment:** Fixed `export.php` `500` on custom column/schema layouts, mapped `verticals` and `segments` cleanly, moved detail link to a first-column View icon, increased typography & responsive rules across orientations/mobile, and added dynamic `ENDURE: Built to last` (`© 2011-<year>`) footer.
