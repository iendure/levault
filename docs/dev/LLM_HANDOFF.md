# ENDURE Vault — LLM Handoff & Autonomous Engineering Contract

## 1. System Identity & Production Topology
- **Project Name:** ENDURE Vault (`endure_lead_vault`, version `1.0`).
- **Live Public Base URL:** `https://api.endure.digital/vault/`
- **Live Panel URL:** `https://api.endure.digital/vault/panel/`
- **Allowed Origin Example:** `https://endure.digital`
- **Remote Host Alias:** `hangar`
- **Remote Deployment Path:** `~/www/api.endure.digital/endure_lead_vault_1.0/` (web root points to `public/`).
- **Storage Engine:** SQLite in `WAL` mode (`private_storage/endure_leads.sqlite`), with `foreign_keys = ON` and `busy_timeout = 5000`.

## 2. Core Security & Architectural Invariants
1. **Never expose secrets or local paths:** `config/vault_config.php` is gitignored and must remain mode `0600` outside public web exposure. Never write local workstation paths into `README_1.0.md` or public-facing docs.
2. **Storage isolation:** `private_storage/` must stay mode `0700` and SQLite/WAL/SHM files mode `0600`, blocked via `.htaccess` (`Require all denied` / rewrite guards).
3. **Panel security (`/panel/`):** Every script in `public/panel/` must send `X-Robots-Tag: noindex, nofollow, noarchive` and `Cache-Control: no-store, no-cache, must-revalidate, private`, require HTTP Basic Auth (`PASSWORD_ARGON2ID` in `vault_config.php`), and validate CSRF tokens on all `POST` actions (`save_view`, `delete_view`, lead `status` updates).
4. **Export safety:** CSV and TSV exports must neutralize formula-injection prefixes (`=`, `+`, `-`, `@`, `\t`, `\r`) via `vault_panel_safe_cell()` and support `csv`, `tsv`, and `json` formats with `Select All` / `Deselect All` column selection.
5. **PHP syntax rule:** `declare(strict_types=1);` must immediately follow `<?php` as the first statement in every PHP file that declares it.

## 3. LLM Collaboration & Command Execution Rules
- **Language:** Write all code, scripts, comments, commit messages, and technical documentation in **English**.
- **Consolidated command blocks:** Provide single, complete, copy-pasteable shell blocks rather than fragmented snippets so output and feedback remain unified.
- **Terminal hygiene:** Prefix interactive/multi-step blocks with `clear && cd ... || exit 1` to keep terminal output readable and prevent unintended working directory drift.
- **Shell portability & safety:** Never use `sudo`, and avoid `local` or `return` outside functions in Bash scripts.
- **Evolutionary & corrective workflow:** Diagnose root causes directly when errors occur (such as `503` host pool responses, `strict_types` ordering, SQLite column schemas, or clock skew in fast-submission checks), apply surgical fixes, re-validate, commit, and sync via `rsync`.
- **Mandatory post-change sync sequence:**
  1. Run `./bin/validate_edeal.sh`.
  2. Stage and `git commit` changes on `main`.
  3. Sync via `rsync -avz /a/dev@local/api/endure_lead_vault_1.0/ hangar:~/www/api.endure.digital/endure_lead_vault_1.0/`.

## 4. Reference Documents in Repository
- `CHANGELOG.md` — Chronological history of completed changes and fixes.
- `ROADMAP.md` — Medium- and long-term architectural and feature milestones.
- `TODO.md` — Imminent operational and engineering tasks.
- `docs/COLLABORATION_PROTOCOL.md` — Detailed guidelines for LLM-assisted iterations and command formatting.
- `README_1.0.md` — Comprehensive system reference.
