# QuantumCMS Static Build & Runtime Specification for `endure_lead_vault` v1.0

Author: ENDURE (`@iendure`) | Website: https://endure.digital | GitHub: https://github.com/iendure | YouTube: https://www.youtube.com/@endure.digital

## 1. What QuantumCMS Must Store Client-Side

QuantumCMS must maintain a lightweight client tracker across pages and storage layers so multi-domain / multi-subdomain journeys and lead context travel cleanly with every Chapter 1 unlock form submission:

1. **Visitor Identifier (`visitor_uid`)**
   - Stored in **Cookie** (root domain when possible, e.g. `.endure.digital`, `Path=/; SameSite=Lax; Secure`), mirrored in **`localStorage`** and **`indexedDB`** (`endure_vault_db` -> store `telemetry`).
2. **Navigation History (`navigation_history`, max 25 recent entries)**
   - Stored in **Cookie** (compact JSON/URI-encoded array), **`localStorage`** (`endure_nav_history`), and **`indexedDB`** (`nav_history`) so if a browser truncates cookie size or clears one storage layer, fallback layers preserve history.
   - Each entry must contain:
     - `host` (string, e.g. `endure.digital`, `library.endure.digital`)
     - `path` (string, e.g. `/en/learn/geo-generative-engine-optimization/`)
     - `vertical` (string, e.g. `geo`, `domaining`, `ai`, `knowledge-management`)
     - `kind` (string, e.g. `pillar`, `definition`, `book`, `library`)
     - `lang` (string, e.g. `en`, `es`, `it`, `pt`)
     - `origin` (string: `cookie` | `localStorage` | `sessionStorage` | `indexedDB`)
     - `ts` (ISO-8601 UTC timestamp string)
3. **Form Render Timestamp (`rendered_at`) & Optional HMAC Signature (`signature`, `nonce`)**
   - `rendered_at`: epoch timestamp (ms or s) captured when the unlock modal/form becomes active or page loads (used server-side for anti-bot timing validation).
   - `signature` & `nonce`: optional per-page/build token if QuantumCMS signs `book_slug|source_host|rendered_at|nonce` with the shared `hmac_secret`.

## 2. What QuantumCMS Must Send via `POST` to `capture.php`

Endpoint: `POST https://<vault-host>/public/api/capture.php` (`Content-Type: application/json`)

Required & supported JSON fields:
- `email` (string, required): user email address.
- `book_slug` (string, required): book identifier (matches `index.yaml` / book manifest).
- `book_title` (string, optional): book title.
- `book_lang` (string, optional): `en` | `es` | `it` | `pt` | etc.
- `book_type` (string, optional): `fiction` | `non-fiction`.
- `book_genres` (array of strings, optional): up to 3 genre strings from `{{g1, g2, g3}}`.
- `source_url` (string, required): full URL where the form was submitted.
- `visitor_uid` (string, optional): persistent anonymous visitor ID.
- `rendered_at` (number, recommended): timestamp when form/modal opened.
- `nonce` (string, optional) and `signature` (string, optional): HMAC hex digest if signing is enabled.
- `website_url` (string, must remain empty `""`): hidden honeypot input (`tabindex="-1"`, `autocomplete="off"`, hidden off-screen/CSS). Bots filling this are silently trapped.
- `utm` (object, optional): `{ "source": "", "medium": "", "campaign": "", "term": "", "content": "" }`.
- `telemetry` (object, recommended):
  - `cookie`: boolean (`true` if cookies read)
  - `localStorage`: boolean (`true` if `localStorage` read)
  - `sessionStorage`: boolean (`true` if `sessionStorage` read)
  - `indexedDB`: boolean (`true` if `indexedDB` read)
  - `navigation_history`: array of merged, deduplicated history entries collected from cookie, `localStorage`, `sessionStorage`, and `indexedDB`.

## 3. How QuantumCMS Uses the API Response (`hashed_slug`)

- On `200 OK` with `"unlocked": true`:
  - Read `response.hashed_slug` (e.g. `/read/9f4c2a1b8e7d6c5a4b3e2f1a/`).
  - Store an unlock flag (`unlocked_books` in `localStorage`/`cookie` mapped to `hashed_slug`) and navigate/render the hidden Chapter 1 view.
  - Ensure all hidden `chapter_01` pages include `<meta name="robots" content="noindex, nofollow, noarchive">` and are omitted from public sitemaps and navigation menus.
