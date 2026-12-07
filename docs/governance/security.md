# ENDURE Vault — Security Architecture & Implemented Layers

## 1. Web Server & Directory Access Hardening (`.htaccess`)
- **Directory listing disabled:** `Options -Indexes` in `public/.htaccess`, `public/panel/.htaccess`, and `private_storage/.htaccess`.
- **Sensitive paths & extensions blocked:** Rewrite rules in `public/.htaccess` deny (`[F,L,NC]`) direct access to `.git`, `.env`, `config`, `private_storage`, `scripts`, `_tests`, `_tmp`, `debug`, and files ending in `.sqlite`, `.sqlite3`, `.db`, `.wal`, `.shm`, `.journal`, `.ini`, `.log`, `.sh`, `.bak`, or `.swp`.
- **Method restriction:** `public/.htaccess` allows only `GET`, `POST`, and `OPTIONS`, blocking unexpected HTTP methods.
- **Storage isolation:** `private_storage/.htaccess` enforces `Require all denied` (with Apache 2.2 fallback `Deny from all`), paired with `0700` on `private_storage/` and `0600` on database/config files.

## 2. Authentication & Panel Isolation (`/panel/`)
- **HTTP Basic Auth + Argon2id:** `vault_panel_require_auth()` verifies credentials against `admin_user` (`hash_equals`) and `admin_password_hash` (`PASSWORD_ARGON2ID` via `password_verify`) configured in `config/vault_config.php` (`0600`, gitignored).
- **Proxy / CGI header fallback:** `vault_panel_extract_basic_auth()` reads `PHP_AUTH_USER` / `PHP_AUTH_PW` and falls back to parsing `HTTP_AUTHORIZATION`, `REDIRECT_HTTP_AUTHORIZATION`, or `apache_request_headers()` when running behind proxies or FastCGI/CGI wrappers.
- **Anti-indexing & private cache headers:** All `/panel/` responses set `X-Robots-Tag: noindex, nofollow, noarchive`, `Cache-Control: no-store, no-cache, must-revalidate, private`, `Pragma: no-cache`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, and `Referrer-Policy: no-referrer`.

## 3. CSRF Protection & Database Safety
- **CSRF tokens:** Every state-changing `POST` action in `/panel/` (`save_view`, `delete_view`, lead `status` updates) requires a session token validated via `hash_equals()`.
- **Parameterized SQLite (`WAL`):** All queries use PDO prepared statements with `PRAGMA journal_mode = WAL;`, `PRAGMA foreign_keys = ON;`, and `PRAGMA busy_timeout = 5000;`.
- **Error redaction:** `debug/_vault_debug.php` redacts sensitive keys (`password`, `admin_password_hash`, `hash_salt`, `token`, `csrf_token`, `authorization`) before recording structured JSONL diagnostics.

## 4. Capture Anti-Noise & Export Formula Neutralization
- **Origin & anti-noise guards:** `/api/capture.php` validates allowed origins, honeypot trap fields, disposable email domains, and submission speed checks.
- **Spreadsheet formula neutralization:** `vault_panel_safe_cell()` prefixes values starting with `=`, `+`, `-`, `@`, `\t`, or `\r` with a single quote (`'`) in CSV and TSV exports to prevent formula injection in spreadsheet tools.
