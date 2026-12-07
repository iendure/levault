# Collaboration Protocol for LLMs Working on ENDURE Vault

## 1. Communication & Language
- Always write code, scripts, configuration examples, commit messages, and documentation in **English**.
- Keep explanations concise, technical, and grounded in actual command outputs and repository files.
- Never invent file paths, database columns, or test results; inspect or verify against the codebase and SQLite schema.

## 2. Command Block Standards
- Deliver **single consolidated command blocks** whenever multiple setup, inspection, edit, validation, commit, or `rsync` steps are needed.
- Start command blocks with `clear && cd "/a/dev@local/api/endure_lead_vault_1.0" || exit 1` (or the active repo path) so terminal state is predictable.
- Never use `sudo`.
- Never use `local` or `return` outside function definitions in Bash scripts.
- Use `cat <<'EOF' > file` when writing scripts or templates to avoid interactive shell quoting/escaping bugs.

## 3. Code & Security Hygiene
- Keep `declare(strict_types=1);` immediately after `<?php` on line 2.
- Use parameterized PDO queries (`prepare` / `execute` or `bindValue`) for all SQLite operations.
- Require CSRF token validation on all state-changing `POST` forms in `/panel/`.
- Neutralize formula injection in spreadsheet exports (`CSV` / `TSV`) via `vault_panel_safe_cell()`.
- Never leak local workstation paths or credentials into tracked documentation or configuration templates.

## 4. Evolutionary & Corrective Loop
1. **Observe & Diagnose:** Read exact HTTP codes, PHP lint messages, SQLite errors, or shell outputs.
2. **Fix Root Cause:** Apply targeted updates across PHP files, `.htaccess`, SQLite schema/queries, or scripts.
3. **Validate Locally:** Run `./bin/validate_edeal.sh` (and `./bin/smoke_test_edeal.sh` when appropriate).
4. **Commit & Sync:** Commit changes to `main` and run `rsync -avz /a/dev@local/api/endure_lead_vault_1.0/ hangar:~/www/api.endure.digital/endure_lead_vault_1.0/`.
