# ENDURE Vault — Chat LLM Development & Command Protocol

## 1. Purpose
This guide defines how chat LLMs and coding agents should collaborate on **ENDURE Vault** (`https://api.endure.digital/vault/` and `https://api.endure.digital/vault/panel/`) so every iteration stays fast, accurate, safe, and easy to verify.

## 2. Command Block Rules for Chat Responses
- **Single consolidated block:** Deliver one cohesive shell block per step rather than scattered command fragments.
- **Clean start & directory guard:** Begin blocks with `clear && cd "/a/dev@local/api/endure_lead_vault_1.0" || exit 1` so terminal output is easy to read and never runs in an unexpected directory.
- **No `sudo`:** Never use `sudo` in commands or scripts.
- **Bash portability:** Never use `local` or `return` outside functions in Bash scripts.
- **Safe file writing:** Use single-quoted heredocs (`cat <<'__TAG__' > path`) when writing files containing `$`, backticks, or nested heredocs to prevent shell expansion or premature delimiter closure.

## 3. Code, Documentation & Workflow Preferences
- **Language:** Write all code, scripts, comments, commit messages, and documentation in **English**.
- **Lowercase docs:** Keep documentation filenames in `docs/` in lowercase (`README_1.0.md` stays at the repository root).
- **PHP `strict_types`:** Keep `declare(strict_types=1);` immediately after `<?php` on line 2.
- **Evolutionary & corrective discipline:** Diagnose root causes from exact error outputs (such as `500` responses, missing columns, or proxy headers), fix cleanly, run `./bin/handoff.sh` and `./bin/validate_edeal.sh`, commit to `main`, and sync via `rsync` to `hangar:~/www/api.endure.digital/endure_lead_vault_1.0/`.
