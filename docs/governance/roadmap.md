# Roadmap — ENDURE Vault

## Track 1: Security & Hardening
- Add brute-force / failed-auth rate limiting or IP allowlisting options for `/panel/`.
- Audit `config/vault_config.example.php` against all runtime config keys (`min_interaction_seconds`, `allowed_root_domains`, `rate_limit_ip_per_10min`, salts/peppers).
- Automate periodic SQLite `WAL` checkpoint and backup verification via `bin/backup_sqlite.sh`.

## Track 2: CRM & Segmentation Ergonomics
- Expand `panel_views` CRUD in `/panel/` to support editing existing tabs in place, pinning/ordering tabs, and saving sort order (`sort_by`, `sort_dir`).
- Add quick status bulk/detail workflows and clearer telemetry badges (`cookie`, `localStorage`, `sessionStorage`, `indexedDB`) in `lead_detail.php`.
- Add aggregate metrics on the `Dashboard` tab by book slug, language, vertical, and noise rate.

## Track 3: Reporting & Multi-Format Exports
- Support saving preset column sets per custom tab view so exporting from a tab automatically pre-selects that tab's columns.
- Add filtered submission-level exports (in addition to lead-level exports) in `csv`, `tsv`, and `json`.

## Track 4: Hosting & Resilience
- Monitor and eliminate intermittent `503` responses on `https://api.endure.digital/vault/` under `alproxy` / Apache concurrency limits.
- Keep `README_1.0.md` and repository docs strictly free of local workstation paths and secrets.
