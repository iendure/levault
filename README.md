<p align="center"><a href="https://endure.digital/" title="ENDURE Digital Web Portal"><img src="https://raw.githubusercontent.com/iendure/iendure/refs/heads/main/logo.svg" alt="ENDURE Digital" width="240" /></a></p>

# ENDURE LeVault (`levault`) v1.0

### *Accessible Markdown eBooks*

**Self-Hosted Lead Capture API, Multi-Storage Telemetry & Segmentation CRM for Multi-Domain, Multi-Subdomain & Multilingual Publishing Ecosystems**

[![Author](https://img.shields.io/badge/Author-ENDURE%20(%40iendure)-00e0af?style=for-the-badge)](https://github.com/iendure)
[![Website](https://img.shields.io/badge/Garden-endure.digital-111317?style=for-the-badge)](https://endure.digital)
[![Lab EN](https://img.shields.io/badge/Lab-endure.digital%2Fen%2Flab-161b22?style=for-the-badge)](https://endure.digital/en/lab/)
[![Lab ES](https://img.shields.io/badge/Lab-endure.digital%2Fes%2Flab-161b22?style=for-the-badge)](https://endure.digital/es/lab/)
[![YouTube](https://img.shields.io/badge/YouTube-%40endure.digital-ff0000?style=for-the-badge)](https://www.youtube.com/@endure.digital)

`#markdown` `#ebooks` `#epub` `#lead-capture` `#crm` `#sqlite` `#php` `#geo` `#seo` `#knowledge-management` `#endure`

</div>

![ENDURE LeVault Project](https://github.com/iendure/levault/blob/main/og-image.jpg?raw=true)

## Executive Summary & Quick Commands {#executive-summary}

> Executive summary of LeVault for fast deployment across local, shared hosting, and VPS with ready-to-run PHP and SQLite commands.

A visitor lands on a Markdown book page, reads a few paragraphs, and submits an email to open Chapter 1. Without a self-hosted capture layer, those leads stay scattered across forms, external SaaS limits, or unsegmented CSV exports. **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`) receives `POST` requests from multiple domains and subdomains, filters automated noise, stores leads and browsing trails in SQLite (`WAL` mode), returns a non-guessable `/read/<token>/` slug, and segments readers by language, vertical, and depth.

### Quick Commands: Local Test, Secrets & Production Setup {#quick-commands}

> Fast copy-paste commands to validate PHP SQLite support, generate secrets, run a local test server, and prepare production config.

1. **Check PHP & SQLite driver (Arch Linux / CLI):**

~~~bash
php -v
php -m | grep -iE "pdo_sqlite|sqlite3"
find /srv/levault/config /srv/levault/public -type f -name "*.php" -exec php -l {} \;
~~~

2. **Generate cryptographic secrets & Argon2id CRM password hash:**

~~~bash
openssl rand -hex 32   # hmac_secret
openssl rand -hex 32   # ip_hash_pepper
openssl rand -hex 32   # hashed_slug_salt
php -r 'echo password_hash("ChangeThisStrongPassword!", PASSWORD_ARGON2ID), PHP_EOL;'
~~~

3. **Create config & start isolated local test server on port `8088`:**

~~~bash
cd /srv/levault
cp -n config/vault_config.example.php config/vault_config.php
chmod 0600 config/vault_config.php
cd public && php -S 127.0.0.1:8088 -t .
~~~

4. **Send a test `POST` lead submission from another terminal:**

~~~bash
RENDERED_MS=$(( ($(date +%s) - 5) * 1000 ))
curl -i -s -X POST "http://127.0.0.1:8088/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://endure.digital" \
  -d '{"email":"test.lead@endure.digital","website_url":"","book_slug":"sample-book","book_lang":"en","source_url":"https://endure.digital/en/lab/","rendered_at":'"${RENDERED_MS}"'}'
echo ""
~~~

## Table of Contents {#table-of-contents}

> Quick navigation map across architecture, anti-noise security, SQLite WAL segmentation, deployments, telemetry, niche playbooks, CRM workflows, testing, and the ENDURE editorial closing.

<details>
<summary><strong>Expand Full Documentation Index (40+ Sections)</strong></summary>

* [Executive Summary & Quick Commands](#executive-summary)
* [System Architecture & Multi-Host Topology](#system-architecture)
* [Anti-Noise Security, Rate Limiting & Hashed Slug Unlock](#security-and-unlock)
* [SQLite Storage Engine, Schema & Lead Segmentation](#sqlite-and-segmentation)
* [Deployment Playbooks: Local, Shared Hosting & VPS](#deployment-playbooks)
* [Frontend Telemetry & Flat-File Integration](#frontend-integration)
* [Niche & Vertical Playbooks](#niche-playbooks)
* [CRM Administration, Lead Inspection & CSV Export](#crm-operations)
* [Configuration Options & Security Parameters (`vault_config.php`)](#configuration-reference)
* [End-to-End Regression & Smoke Test Script](#regression-test-script)
* [Troubleshooting & Operational Diagnostics](#troubleshooting-diagnostics)
* [Publishing to GitHub (`@iendure`) & Linking from `endure.digital` Lab](#github-and-lab-publishing)
* [Frequently Asked Questions (FAQ)](#faq)
* [SEO, GEO & ENDURE Ecosystem Links](#seo-geo-ecosystem)
* [Software Lab Entries: `endure.digital/en/lab/` & `endure.digital/es/lab/`](#lab-entries)
* [Deep-Dive Niche Scenarios & Segmentation Patterns](#deep-niche-scenarios)
* [Quick Inspection & Maintenance Commands](#inspection-commands)
* [Static Sites, Flat-File CMS & Markdown / ePub Pipelines](#static-and-markdown-pipelines)
* [Privacy, Anti-Noise Hygiene & Operational Hardening](#privacy-and-hardening)
* [Repository Audit & Quick Verification Commands](#audit-commands)
* [Segmentation Recipes & Editorial Follow-Up Patterns](#segmentation-recipes)
* [Advanced Payload & Multi-Step Navigation Examples](#advanced-payload-examples)
* [Technical Glossary for `ENDURE LeVault` (`levault`)](#technical-glossary)
* [Backup Retention & Local Cleanup Commands](#backup-and-cleanup)
* [Static & Flat-File Publishing with Markdown and ePub Workflows](#markdown-epub-workflows)
* [Internal Linking, Discovery & Ecosystem Cross-References](#internal-linking-discovery)
* [Pre-Release Quality Audit & Verification Commands](#pre-release-audit)
* [HTTP Status Codes, Error Handling & JSON Responses (`capture.php`)](#http-responses-and-errors)
* [Scheduled Backups & Linux Automation (`cron` & `systemd`)](#scheduled-backups)
* [Environment Trade-Offs: Local CLI, Shared Hosting & VPS](#environment-comparison)
* [Lead Auditing, Status Lifecycle & CSV Export Workflows](#lead-auditing-and-csv)
* [Bilingual Static / Flat-File Form Examples (EN & ES)](#bilingual-form-examples)
* [Final Release & Ecosystem Publication Checklist](#final-release-checklist)
* [Content Formats, Publishing Matrix & Practical Scenarios](#content-publishing-matrix)
* [Summaries, Critical Reviews & Exercise Guides Integration](#summaries-reviews-exercises)
* [HTTP Header & Access-Control Verification](#http-header-verification)
* [JSON Response Contracts & Integration Testing](#json-contracts-and-testing)
* [Repository Hygiene, Lab Publishing & Long-Term Maintenance](#repo-hygiene-and-maintenance)
* [Series Publishing, Chapter Gates, Summaries & Exercise Guides](#series-chapters-summaries-exercises)
* [Lab Cross-Links, Route Alignment & Discovery](#lab-cross-links-discovery)
* [Daily Operations, Incident Triage & Ecosystem Governance](#daily-operations-triage)
* [Deployment Security Notes & Final Closing Reference](#deployment-security-closing)
* [Multi-Storage Telemetry Mechanics & Resilience](#multi-storage-telemetry-mechanics)
* [Editorial Publishing Craft: Books, Chapter 01, Summaries, Reviews & Workbooks](#editorial-publishing-craft)
* [Explore, Read, Build & Connect with ENDURE (`@iendure`)](#endure-editorial-closing)

</details>

## System Architecture & Multi-Host Topology {#system-architecture}

> Architecture of LeVault showing how multi-domain static sites post telemetry to a single SQLite WAL backend and admin CRM.

A publisher running dozens of domains and thousands of subdomains faces a structural split: static or flat-file pages render fast without a database, yet lead capture and segmentation need structured persistence. Placing one PHP ingestion endpoint behind `allowed_root_domains` keeps static sites fast while centralizing leads in a single SQLite file outside the web root.

~~~text
+---------------------------------------------------------------------------------+
|                   MULTI-DOMAIN / MULTI-SUBDOMAIN SITES                          |
|   endure.digital/*  |  *.endure.digital  |  sibling domains & static pages      |
|   [telemetry_collector.js] -> cookie + localStorage + sessionStorage + indexedDB |
+----------------------------------------+----------------------------------------+
                                         | POST (JSON / Form + Honeypot + Timing)
                                         v
+---------------------------------------------------------------------------------+
|                      LeVault INGESTION & SECURITY LAYER                           |
|   public/api/capture.php  --->  Origin/CORS Check + Honeypot + Timing + DNS/MX  |
|                           --->  Rate Limiting + HMAC Slug Unlock (/read/...)    |
|                           --->  Vertical Scoring & Automatic Segment Tagging     |
+----------------------------------------+----------------------------------------+
                                         | PDO (WAL mode, prepared statements)
                                         v
+---------------------------------------------------------------------------------+
|            PRIVATE STORAGE (OUTSIDE WEB ROOT)  +  ADMIN CRM CONSOLE             |
|   private_storage/endure_leads.sqlite  |  public/panel/index.php                |
|   leads | submissions | nav_events   |  lead_detail.php | export_csv.php      |
+---------------------------------------------------------------------------------+
~~~

### Repository File Map & Responsibilities {#repository-layout}

> File map of LeVault v1.0 detailing configuration, private SQLite storage, ingestion endpoints, telemetry script, and CRM views.

| Path | Role | Operational Notes |
| :--- | :--- | :--- |
| `config/vault_config.example.php` | Configuration template | Copy to `vault_config.php` (`chmod 0600`) and keep outside web root when possible |
| `private_storage/.htaccess` | Access guard | Denies direct HTTP access if stored inside a web-served tree |
| `public/.htaccess` | Header & file guard | Sets `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` and blocks DB files |
| `public/api/capture.php` | Ingestion & segmentation API | Handles `POST` JSON/form payloads, anti-noise filters, SQLite writes, and slug unlock |
| `public/api/health.php` | Readiness probe | Reports `pdo_sqlite` availability and SQLite parent directory writability |
| `public/api/telemetry_collector.js` | Browser telemetry script | Syncs `visitor_uid` and `navigation_history` across storage layers |
| `public/panel/index.php` | CRM lead list | Basic/Argon2id auth, search, language/vertical filters, summary counts |
| `public/panel/lead_detail.php` | Lead inspector | Shows submissions, unlocked slugs, storage flags, path steps, and status control |
| `public/panel/export_csv.php` | CSV exporter | Exports non-blocked leads with segment tags and vertical weights |
| `docs/QUANTUMCMS_SPEC_1.0.md` | CMS integration contract | Defines client storage keys, `POST` JSON schema, and `noindex, nofollow` rules |
| `docs/DEPLOYMENT_ENVIRONMENTS_1.0.md` | Environment guide | Covers local Arch Linux testing, shared hosting, and VPS Nginx/PHP-FPM |
| `bin/backup_sqlite.sh` | WAL backup helper | Creates point-in-time SQLite backups safely |

## Anti-Noise Security, Rate Limiting & Hashed Slug Unlock {#security-and-unlock}

> Security controls in capture.php filtering bots, disposable emails, and rapid submissions while issuing HMAC-derived chapter unlock paths.

Open `POST` endpoints attract form spam, disposable addresses, and automated scripts that probe gated URLs. I have operated 1,800+ domains since 2007 (with the first paid domain in 2012) and managed infrastructures across 260,000+ multilingual sites; unguarded forms degrade list quality fast. `capture.php` runs sequential checks before mutating lead state:

* **Method & size gate:** Accepts `POST` (and `OPTIONS` preflight for allowed origins) up to `max_payload_bytes` (default `65536` bytes), returning `405` or `413` otherwise.
* **Root-domain & subdomain matching:** Extracts host from `Origin` or `Referer` and checks exact match or `.<root>` suffix against `allowed_root_domains`.
* **Honeypot trap:** Inspects `website_url` (or `hp_field`); non-empty values mark `is_noise = 1` (`honeypot_triggered`) and return a silent `200` with `/read/preview/` without creating a lead.
* **Timing validation:** Compares `rendered_at` against server time to reject submissions faster than `min_interaction_seconds` (`submitted_too_fast`) or far outside clock bounds.
* **Email syntax, disposable list & DNS check:** Validates RFC format, blocks domains in `disposable_domains`, and checks `MX` or `A` records via `checkdnsrr`.
* **Rate limiting:** Queries SQLite (`submissions` + `leads`) by daily salted `ip_hash` (`rate_limit_ip_per_10min`) and by normalized `email` (`rate_limit_email_per_1hr`), returning `422` when exceeded.
* **Deterministic HMAC unlock slug:** Computes `substr(hash_hmac('sha256', $bookSlug . '|' . $bookLang, $slugSalt), 0, 24)` prefixed by `/read/` so valid leads receive a consistent, non-guessable chapter path.

## SQLite Storage Engine, Schema & Lead Segmentation {#sqlite-and-segmentation}

> SQLite WAL schema, vertical weighting, and automatic lead segmentation rules in LeVault for multi-topic and multilingual audiences.

A flat-file site avoids database overhead per page view, yet lead segmentation needs structured queries across emails, submissions, and browsing steps. Running SQLite in `WAL` mode (`PRAGMA journal_mode = WAL;`, `PRAGMA synchronous = NORMAL;`, `PRAGMA busy_timeout = 5000;`) inside a single file outside the public web root gives reliable concurrent writes and simple backups without managing a separate database server.

### Relational Tables & Indexes {#sqlite-schema}

> Tables and indexes in SQLite storing deduplicated leads, raw and clean submissions, and ordered multi-storage navigation events.

* **`leads`:** Stores one row per normalized `email`, tracking `lang`, `status` (`active`, `engaged`, `customer`, `blocked`), cumulative `lead_score`, `segment_tags_json`, `vertical_weights_json`, `total_submissions`, `first_seen_at`, and `last_seen_at`.
* **`submissions`:** Records every `POST` attempt with `is_noise`, `noise_reason`, `source_host`, `source_url`, `source_path`, `book_slug`, `book_title`, `book_lang`, `book_type`, `book_genres_json`, `hashed_slug`, `visitor_uid`, `storage_sources_json`, daily rotated `ip_hash`, `user_agent`, `raw_meta_json`, and `created_at`.
* **`navigation_events`:** Stores ordered browsing entries (`step_order`, `host`, `path`, `vertical`, `node_kind`, `lang`, `origin_store`, `visited_at`) linked by foreign key to `submissions` (cascade delete) and `lead_id`.
* **Indexes:** Speeds up rate-limit lookups (`idx_submissions_ip_created`, `idx_submissions_lead_created`), CRM journey queries (`idx_nav_lead_id`), and status filtering (`idx_leads_status`).

### Vertical Weighting & Automatic Segment Tags {#segmentation-rules}

> How capture.php infers verticals from URLs and telemetry to weight topic interest and assign behavioral segment tags.

Each incoming submission inspects `navigation_history` (up to `max_history_items`) and `source_path`. When an explicit `vertical` field is absent, `capture.php` matches URL patterns such as `/topics/vertical/<slug>/` and `/learn/<slug>/`, adds `+1` per matching step in history (`+2` for the current `source_path`), and merges those weights with prior lead history.

* **`new_lead` vs. `returning_lead`:** Marks first-time valid subscribers as `new_lead` and repeat opt-ins as `returning_lead`.
* **`multi_book_reader`:** Assigned automatically when a lead completes two or more clean submissions (`total_submissions >= 2`).
* **`deep_garden_explorer`:** Assigned when a submission includes four or more navigation steps (`count($cleanHistory) >= 4`).
* **`vertical:<slug>`:** Appends up to the top three highest-weighted verticals (`vertical:geo`, `vertical:domaining`, `vertical:ai`, etc.) so campaigns and follow-ups match real reading behavior.

## Deployment Playbooks: Local, Shared Hosting & VPS {#deployment-playbooks}

> Environment-specific deployment steps for local Arch Linux testing, standard shared hosting with open_basedir or .htaccess limits, and VPS production.

Different hosting tiers impose different file-system and permission constraints. I have used Arch Linux exclusively since November 2018 for local development and technical workflows, and verified `php-sqlite` (`pdo_sqlite` and `sqlite3`) before running database tests; the same separation between public web files and private SQLite storage applies everywhere[cite: 2].

### 1. Local Environment (Arch Linux) {#deploy-local}

> Local Arch Linux setup using php -S on port 8088, syntax validation with php -l, and isolated temporary SQLite testing.

1. **Install PHP and SQLite driver extensions:**

~~~bash
sudo pacman -Syu --needed php php-sqlite curl jq openssl
sudo sed -i -E 's/^;?(extension=(pdo_sqlite|sqlite3))/\1/' /etc/php/php.ini
php -m | grep -iE "pdo_sqlite|sqlite3"
~~~

2. **Validate all PHP files and run an isolated temporary SQLite check:**

~~~bash
cd /srv/levault
find config public -type f -name "*.php" -exec php -l {} \;
TMP_DB="/tmp/levault_check_$$.sqlite"
php -r '
$pdo = new PDO("sqlite:" . $argv[1], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("PRAGMA journal_mode = WAL;");
echo "SQLite WAL test OK\n";
' "$TMP_DB"
rm -f "${TMP_DB}" "${TMP_DB}-wal" "${TMP_DB}-shm"
~~~

3. **Serve `public/` locally for `curl` and browser tests:**

~~~bash
cd /srv/levault/public
php -S 127.0.0.1:8088 -t .
~~~

### 2. Standard Shared Hosting {#deploy-shared-hosting}

> Standard shared hosting guidelines covering private paths, .htaccess rules, directory write permissions, and PHP extensions.

Shared hosting accounts often enforce `open_basedir` and place a single domain folder under `public_html/` or a subdomain root. Keep configuration and SQLite storage outside public HTTP paths whenever `open_basedir` permits, or isolate them inside a non-public directory with restrictive permissions and `.htaccess` rules.

* **Directory and file permissions:** Set `0700` on private storage directories and `0600` on `config/vault_config.php`.
* **Web server protections:** Keep `private_storage/.htaccess` and `public/.htaccess` in place so `.sqlite`, `.db`, `.wal`, `.shm`, `.ini`, `.log`, and `.sh` files cannot be fetched directly over HTTP.
* **Write access for WAL files:** SQLite creates `-wal` and `-shm` alongside the database file; confirm the PHP process user owns or can write to the target directory.

### 3. VPS Production (Nginx + PHP-FPM) {#deploy-vps}

> VPS deployment example for Nginx and PHP-FPM isolating private storage, configuring strong secrets, and scheduling WAL backups.

On a VPS, point the web server root strictly to `public/` and keep `config/`, `private_storage/`, `docs/`, and `bin/` outside or explicitly blocked. Generate random 64-character hex secrets and an `ARGON2ID` password hash before opening traffic:

~~~bash
openssl rand -hex 32
openssl rand -hex 32
openssl rand -hex 32
php -r 'echo password_hash("ReplaceWithStrongPassword!", PASSWORD_ARGON2ID), PHP_EOL;'
~~~

Sample Nginx virtual host configuration:

~~~nginx
server {
    listen 443 ssl http2;
    server_name vault.example.com;
    root /srv/levault/public;
    index index.php;

    location ~* ^/(config|private_storage|docs|scripts)/ {
        deny all;
        return 404;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php-fpm/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
~~~

Schedule `bin/backup_sqlite.sh` via `cron` or a `systemd` timer so SQLite checkpoints and copies the database cleanly without corrupting active `WAL` writes:

~~~bash
/srv/levault/bin/backup_sqlite.sh /srv/vault_private/endure_leads.sqlite /srv/vault_backups
~~~

## Frontend Telemetry & Flat-File Integration {#frontend-integration}

> Browser telemetry collector and static or flat-file form submission examples keeping navigation context across storage layers.

A visitor who reads two topic notes on a subdomain and then opens a book preview on a root domain brings valuable intent that a plain email box ignores. Loading `public/api/telemetry_collector.js` before form submission assigns or reads `visitor_uid`, merges recent browsing entries from `cookie`, `localStorage`, `sessionStorage`, and `indexedDB`, and posts a structured JSON payload to `capture.php`.

### Static HTML Form with Hashed Slug Redirect {#html-form-example}

> HTML and JavaScript example calling EndureTelemetry.submitLeadForm and redirecting to the unlocked hashed_slug route.

~~~html
<script src="https://vault.example.com/api/telemetry_collector.js" defer></script>

<form id="levault-unlock-form"
      data-endpoint="https://vault.example.com/api/capture.php"
      data-book-slug="accessible-markdown-ebooks-ch1"
      data-book-title="Accessible Markdown eBooks — Chapter 1"
      data-book-lang="en"
      data-book-type="non-fiction"
      data-book-genres='["markdown","publishing","knowledge-management"]'>
  <label for="levault-email">Email</label>
  <input id="levault-email" name="email" type="email" required placeholder="reader@example.com">

  <!-- Honeypot trap: keep hidden from humans and empty on real submissions -->
  <input type="text" name="website_url" tabindex="-1" autocomplete="off"
         style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;">

  <button type="submit">Unlock Chapter 1</button>
  <div id="levault-status" role="status" aria-live="polite"></div>
</form>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("levault-unlock-form");
  const statusEl = document.getElementById("levault-status");
  const renderedAt = Date.now();
  if (!form || !window.EndureTelemetry) return;

  form.addEventListener("submit", async function (event) {
    event.preventDefault();
    statusEl.textContent = "Checking submission...";

    let genres = [];
    try {
      genres = JSON.parse(form.getAttribute("data-book-genres") || "[]");
    } catch (_) {
      genres = [];
    }

    const response = await window.EndureTelemetry.submitLeadForm({
      endpointUrl: form.getAttribute("data-endpoint"),
      formEl: form,
      renderedAt: renderedAt,
      bookMeta: {
        book_slug: form.getAttribute("data-book-slug") || "",
        book_title: form.getAttribute("data-book-title") || "",
        book_lang: form.getAttribute("data-book-lang") || "und",
        book_type: form.getAttribute("data-book-type") || "non-fiction",
        book_genres: genres
      }
    });

    if (response.status === 200 && response.data && response.data.unlocked && response.data.hashed_slug) {
      statusEl.textContent = "Unlocked. Redirecting...";
      window.location.href = response.data.hashed_slug;
      return;
    }

    statusEl.textContent = "Submission rejected: " + ((response.data && response.data.error) || "check_fields");
  });
});
</script>
~~~

### Example JSON Payload Sent to `capture.php` {#json-payload-example}

> Sample JSON POST payload showing book metadata, UTM parameters, storage availability flags, and ordered navigation steps.

~~~json
{
  "email": "author.reader@example.com",
  "website_url": "",
  "book_slug": "intraconnected-seo-preview",
  "book_title": "Intraconnected SEO: The Power of Internal Links",
  "book_lang": "en",
  "book_type": "non-fiction",
  "book_genres": ["seo", "architecture", "linking"],
  "source_url": "https://endure.digital/en/learn/internal-linking/",
  "visitor_uid": "v_9f8a7b6c5d4e3f2a",
  "rendered_at": 1764872400000,
  "utm": {
    "source": "search",
    "medium": "organic",
    "campaign": "pillar_ch1_gate",
    "term": "",
    "content": ""
  },
  "telemetry": {
    "cookie": true,
    "localStorage": true,
    "sessionStorage": true,
    "indexedDB": true,
    "navigation_history": [
      {
        "host": "endure.digital",
        "path": "/en/learn/geo-authority/",
        "vertical": "geo",
        "kind": "pillar",
        "lang": "en",
        "origin": "localStorage",
        "ts": "2026-12-04T18:15:00Z"
      },
      {
        "host": "endure.digital",
        "path": "/en/learn/internal-linking/",
        "vertical": "seo",
        "kind": "support",
        "lang": "en",
        "origin": "sessionStorage",
        "ts": "2026-12-04T18:19:40Z"
      }
    ]
  }
}
~~~

## Niche & Vertical Playbooks {#niche-playbooks}

> Tailored workflows and segmentation angles for Markdown book creators, developers, domain strategists, and researchers.

A reader unlocking a Markdown guide on internal linking has a different goal than someone exploring domain valuation or multilingual knowledge architecture. Matching each vertical's form context, slugs, and follow-up offers to real browsing behavior keeps lists relevant without bloating the database.

### 1. Markdown & eBook Publishers {#niche-ebooks}

> Workflow for authors and publishers gating first chapters or companion Markdown and ePub previews across languages.

An author publishing books from Markdown sources can keep public landing pages and outlines open while gating `chapter_01` behind a clean email unlock and a `/read/<token>/` route marked `noindex, nofollow`.

* **Metadata to pass:** Set `book_slug`, `book_title`, `book_lang` (`en`, `es`, `it`, `pt`, etc.), `book_type` (`fiction` or `non-fiction`), and up to three `book_genres`.
* **Segment focus:** Track `new_lead` vs. `returning_lead` and `multi_book_reader` to see which titles convert repeat readers and which language editions need more depth.

### 2. Developers, Architects & Technical Builders {#niche-developers}

> Workflow for technical builders testing self-hosted APIs, SQLite WAL storage, and static-site telemetry without third-party SaaS lock-in.

When a developer inspects an architecture note or CLI workflow, they typically check payload formats, HTTP responses, and storage layout before adopting a tool. Exposing `health.php`, `capture.php`, and `telemetry_collector.js` makes local verification straightforward.

* **Metadata to pass:** Tag technical pages and paths under verticals such as `systems`, `automation`, or `architecture`, and record `storage_sources` flags (`cookie`, `localStorage`, `sessionStorage`, `indexedDB`).
* **Segment focus:** Identify `deep_garden_explorer` leads who move through multiple technical guides before opting in.

### 3. Domain Investors & Digital Asset Strategists {#niche-domains}

> Workflow for domain portfolios and multi-domain networks tracking cross-property visits and topical verticals before lead opt-in.

I have acquired and operated 1,800+ domains since 2007 (with the first paid domain in 2012) and managed infrastructures across 260,000+ multilingual sites; treating every domain as an isolated island loses cross-property context. Passing `navigation_history` across `allowed_root_domains` shows how a visitor moved from a concept page or subdomain into an offer or chapter unlock.

* **Metadata to pass:** Include `domaining`, `digital-authority`, or `branding` verticals and keep `source_url` accurate across root domains and subdomains.
* **Segment focus:** Filter leads by `vertical:domaining` or `vertical:digital-authority` in `/panel/index.php` and update lifecycle state (`active`, `engaged`, `customer`, `blocked`) in `/panel/lead_detail.php`.

## Niche & Vertical Playbooks {#niche-playbooks}

> Tailored workflows and segmentation angles for Markdown book creators, developers, domain strategists, and researchers.

A reader unlocking a Markdown guide on internal linking has a different goal than someone exploring domain valuation or multilingual knowledge architecture. Matching each vertical's form context, slugs, and follow-up offers to real browsing behavior keeps lists relevant without bloating the database.

### 1. Markdown & eBook Publishers {#niche-ebooks}

> Workflow for authors and publishers gating first chapters or companion Markdown and ePub previews across languages.

An author publishing books from Markdown sources can keep public landing pages and outlines open while gating `chapter_01` behind a clean email unlock and a `/read/<token>/` route marked `noindex, nofollow`.

* **Metadata to pass:** Set `book_slug`, `book_title`, `book_lang` (`en`, `es`, `it`, `pt`, etc.), `book_type` (`fiction` or `non-fiction`), and up to three `book_genres`.
* **Segment focus:** Track `new_lead` vs. `returning_lead` and `multi_book_reader` to see which titles convert repeat readers and which language editions need more depth.

### 2. Developers, Architects & Technical Builders {#niche-developers}

> Workflow for technical builders testing self-hosted APIs, SQLite WAL storage, and static-site telemetry without third-party SaaS lock-in.

When a developer inspects an architecture note or CLI workflow, they typically check payload formats, HTTP responses, and storage layout before adopting a tool. Exposing `health.php`, `capture.php`, and `telemetry_collector.js` makes local verification straightforward.

* **Metadata to pass:** Tag technical pages and paths under verticals such as `systems`, `automation`, or `architecture`, and record `storage_sources` flags (`cookie`, `localStorage`, `sessionStorage`, `indexedDB`).
* **Segment focus:** Identify `deep_garden_explorer` leads who move through multiple technical guides before opting in.

### 3. Domain Investors & Digital Asset Strategists {#niche-domains}

> Workflow for domain portfolios and multi-domain networks tracking cross-property visits and topical verticals before lead opt-in.

I have acquired and operated 1,800+ domains since 2007 (with the first paid domain in 2012) and managed infrastructures across 260,000+ multilingual sites; treating every domain as an isolated island loses cross-property context. Passing `navigation_history` across `allowed_root_domains` shows how a visitor moved from a concept page or subdomain into an offer or chapter unlock.

* **Metadata to pass:** Include `domaining`, `digital-authority`, or `branding` verticals and keep `source_url` accurate across root domains and subdomains.
* **Segment focus:** Filter leads by `vertical:domaining` or `vertical:digital-authority` in `/panel/index.php` and update lifecycle state (`active`, `engaged`, `customer`, `blocked`) in `/panel/lead_detail.php`.


### 4. SEO, GEO & Search Visibility Strategists {#niche-seo-geo}

> Workflow for SEO and GEO practitioners capturing organic readers from search engines and generative answers without exposing gated previews to crawlers.

An article answering a specific technical or strategic question often brings search visitors or users referred by generative engines. If a gated preview URL leaks into sitemaps or navigation menus, crawlers waste crawl budget or index incomplete preview routes. Keeping public pillars and guides indexable while routing unlocked previews through `/read/<token>/` with `noindex, nofollow` separates search discovery from lead gating.

* **Metadata to pass:** Tag search and visibility pages with `seo` or `geo`, track `utm` parameters (`source`, `medium`, `campaign`, `term`, `content`), and log prior pages in `navigation_history`.
* **Segment focus:** Compare leads arriving from search or topical pillars against leads coming from direct or lab pages to refine content clusters.

### 5. Researchers, Authors & Knowledge Garden Curators {#niche-knowledge}

> Workflow for knowledge managers, researchers, and writers linking topic nodes, glossaries, and evolving notes into structured audience segments.

A knowledge garden evolves as new notes, definitions, and books are added over time. A reader moving across related topic nodes signals deeper interest than someone opening a single page and leaving immediately. Tracking `navigation_history` across `cookie`, `localStorage`, `sessionStorage`, and `indexedDB` preserves that reading sequence across sessions.

* **Metadata to pass:** Record `vertical`, `kind` (`pillar`, `support`, `glossary`, `book`, `lab`), and `lang` on visited entries so `capture.php` weights recurring topics accurately.
* **Segment focus:** Use `deep_garden_explorer` and top `vertical:<slug>` tags to spot readers who follow multi-step conceptual paths.

### 6. Educators, Coaches & Exercise Workbook Creators {#niche-education}

> Workflow for instructors, coaches, and workbook authors pairing structured lessons or practice sheets with lead capture and progress segmentation.

Practice guides, checklists, and structured exercises work best when readers already have context on the underlying method. Pairing an introductory guide with a gated first chapter or worksheet lets learners opt in at the point where they want to apply the steps.

* **Metadata to pass:** Set `book_slug`, `book_title`, `book_type` (`non-fiction`), and `book_genres` reflecting the exercise or study track.
* **Segment focus:** Combine `lead_score`, `total_submissions`, and `status` (`active`, `engaged`, `customer`, `blocked`) to separate casual readers from active learners.

### 7. Book Summaries, Critical Reviews & Companion Editions {#niche-summaries-reviews}

> Workflow for publishing chapter summaries, critical reviews, and companion guides alongside full book editions without duplicating public pages.

Readers who finish a summary or review often look for the full book, a deeper chapter preview, or related titles in the same vertical. Recording `book_slug` and `book_lang` on every submission shows which summaries or reviews generate the strongest opt-ins and repeat visits.

* **Metadata to pass:** Use distinct, consistent `book_slug` values for previews, summaries, and companion guides while sharing consistent `book_lang` codes.
* **Segment focus:** Identify `returning_lead` and `multi_book_reader` profiles across your catalog to plan follow-up releases and cross-links.

## CRM Administration, Lead Inspection & CSV Export {#crm-operations}

> How to filter segmented leads, inspect navigation trails and status changes, and export clean CSV files from the admin console.

Collecting emails is only half of a lead pipeline; reviewing who opted in, what pages they visited beforehand, and which topics rank highest requires a clean operational view. The `public/panel/` suite runs directly against the same SQLite WAL database used by `capture.php` and requires authentication configured in `config/vault_config.php`.

### Dashboard Filtering & Metrics (`public/panel/index.php`) {#crm-dashboard}

> Filtering leads by query, vertical, or language and reading summary counts in the admin dashboard.

* **Summary metrics:** Displays total leads, active leads, total clean submissions, and average lead score from the SQLite database.
* **Search & filters:** Filter by email or `visitor_uid` via `q`, narrow by inferred vertical (`vertical`), or filter by language (`lang`).
* **Segment & vertical visibility:** Shows each lead's `lead_score`, submission count, `segment_tags_json` badges, and highest-weighted verticals (`vertical_weights_json`).

### Lead Timeline & Status Control (`public/panel/lead_detail.php`) {#crm-lead-detail}

> Inspecting individual lead submissions, unlocked hashed slugs, storage flags, navigation steps, and lifecycle status updates.

* **Lifecycle status updates:** Update a lead's `status` (`active`, `engaged`, `customer`, `blocked`) via `POST` with CSRF token protection (`admin_csrf_token`).
* **Submission history:** Lists every recorded submission for the lead, including `book_slug`, `book_lang`, `hashed_slug`, `source_url`, `visitor_uid`, `storage_sources_json`, `is_noise`, and `noise_reason`.
* **Navigation event trail:** Displays chronological steps (`step_order`, `host`, `path`, `vertical`, `node_kind`, `lang`, `origin_store`, `visited_at`) so you can trace how the reader navigated before submitting.

### CSV Export (`public/panel/export_csv.php`) {#crm-csv-export}

> Exporting non-blocked leads, scores, segment tags, and vertical weights to a timestamped CSV file.

* **Output format:** Sends `Content-Type: text/csv; charset=utf-8` with a timestamped filename (`endure_leads_YYYYMMDD_HHMMSS.csv`) and UTF-8 BOM for spreadsheet compatibility.
* **Included fields:** Exports `id`, `email`, `lang`, `status`, `lead_score`, `total_submissions`, `segment_tags`, `top_verticals`, `first_seen_at`, and `last_seen_at` for leads where `status != 'blocked'`.

## Publishing to GitHub (`@iendure`) & Linking from `endure.digital` Lab {#github-and-lab-publishing}

> How to publish the levault repository under @iendure on GitHub and link it cleanly from endure.digital/en/lab/ and endure.digital/es/lab/.

Publishing a self-hosted tool works best when the repository metadata, documentation, and lab pages stay aligned. Keeping `repo-info.md`, `README_1.0.md`, and your software lab pages (`endure.digital/en/lab/` and `endure.digital/es/lab/`) consistent helps developers and readers find exact usage steps and canonical references.

### 1. Repository Initialization & GitHub Push (`levault`) {#github-push-steps}

> Commands to initialize a clean repository under slug levault, exclude private config or SQLite files, and push to GitHub.

Before committing, verify that `config/vault_config.php` (if created locally) and any `.sqlite`, `.sqlite-wal`, or `.sqlite-shm` files are excluded from version control so secrets and lead databases never enter Git history:

~~~bash
cd /srv/levault

cat <<'GITIGNORE' > .gitignore
config/vault_config.php
private_storage/*.sqlite
private_storage/*.sqlite-wal
private_storage/*.sqlite-shm
*.log
/tmp/
GITIGNORE

git init
git add .
git status
git commit -m "feat(levault): release ENDURE LeVault v1.0 self-hosted lead capture & CRM"
git branch -M main
git remote add origin https://github.com/iendure/levault.git
# git push -u origin main
~~~

### 2. Linking from `endure.digital/en/lab/` and `endure.digital/es/lab/` {#lab-cross-linking}

> Practical cross-linking patterns connecting English and Spanish software lab entries with the levault repository and documentation.

* **English lab page (`https://endure.digital/en/lab/`):** Present **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`) with its core mechanism (PHP + SQLite WAL ingestion, multi-storage telemetry, HMAC `/read/<token>/` unlock, and CSV-ready CRM) and link directly to `https://github.com/iendure/levault` and `README_1.0.md`.
* **Spanish lab page (`https://endure.digital/es/lab/`):** Provide a clear Spanish summary of how **ENDURE LeVault** works for static/flat-file sites and gated Markdown/eBook previews, linking back to the repository and documentation.
* **Mutual entity consistency:** Use consistent naming (**ENDURE LeVault**, slogan *Accessible Markdown eBooks*, author **ENDURE** / `@iendure`) across `repo-info.md`, `README_1.0.md`, and lab entries so search engines and generative models connect the software with your broader ecosystem.

## Frequently Asked Questions (FAQ) {#faq}

> Answers to common technical and operational questions about ENDURE LeVault, SQLite WAL storage, telemetry, and gated chapters.

**What does `ENDURE LeVault` (*Accessible Markdown eBooks*) do?**  
It provides a self-hosted PHP ingestion endpoint (`capture.php`), a browser telemetry script (`telemetry_collector.js`), a SQLite (`WAL`) database layer, and an authenticated CRM (`public/panel/`) to capture leads, unlock gated chapter paths, and segment readers across sites and languages.

**Can `levault` run without an external MySQL or PostgreSQL server?**  
Yes. SQLite runs embedded in PHP (`pdo_sqlite`) with `WAL` mode enabled, storing leads, submissions, and navigation events in a single database file that can be backed up cleanly with `bin/backup_sqlite.sh`.

**How are gated first chapters (`chapter_01`) handled without hurting organic SEO?**  
`capture.php` computes a non-guessable `hashed_slug` path (such as `/read/<token>/`) only after validation passes. Keep public book pages, pillars, and topic hubs indexable while setting `<meta name="robots" content="noindex, nofollow">` on gated `/read/<token>/` views.

**What happens when a visitor blocks one browser storage mechanism?**  
`telemetry_collector.js` checks and syncs across `cookie`, `localStorage`, `sessionStorage`, and `indexedDB`, recording storage availability flags so `capture.php` and `lead_detail.php` still retain whatever history is available.

**Can I manage multiple domains, subdomains, and topic verticals in one vault?**  
Yes. Add root domains to `allowed_root_domains` in `config/vault_config.php`, load `telemetry_collector.js` across your properties, and segment leads in the CRM by vertical, language, search query, or lifecycle status.

## SEO, GEO & ENDURE Ecosystem Links {#seo-geo-ecosystem}

> Search engine and generative engine positioning for ENDURE LeVault across the ENDURE knowledge garden, software labs, and social channels.

Clear entity structure, factual documentation, and clean indexation boundaries support both **SEO** and **GEO**. By keeping public pillars, lab tools, and documentation accessible while gating only `/read/<token>/` preview routes with `noindex, nofollow`, **ENDURE LeVault** (*Accessible Markdown eBooks*) connects technical publishing workflows with verifiable authorship under **ENDURE** (`@iendure`).

* **Author & Creator:** ENDURE (`@iendure`) — Fernando José Caicedo Albarello
* **Knowledge Garden & Main Site:** [https://endure.digital](https://endure.digital)
* **Software Lab (English):** [https://endure.digital/en/lab/](https://endure.digital/en/lab/)
* **Software Lab (Spanish):** [https://endure.digital/es/lab/](https://endure.digital/es/lab/)
* **GitHub (`@iendure`):** [https://github.com/iendure](https://github.com/iendure)
* **YouTube (`@endure.digital`):** [https://www.youtube.com/@endure.digital](https://www.youtube.com/@endure.digital)

`#levault` `#endure-levault` `#accessible-markdown-ebooks` `#markdown` `#ebooks` `#epub` `#self-hosted-crm` `#sqlite` `#php` `#seo` `#geo` `#endure`

## Static Sites, Flat-File CMS & Markdown / ePub Pipelines {#static-and-markdown-pipelines}

> Connecting static HTML generators, flat-file knowledge bases, and Markdown or ePub book workflows with capture.php and telemetry_collector.js.

Static pages and Markdown book builds render fast because they do not query a database on every request. Adding a lightweight capture form and `telemetry_collector.js` lets static or flat-file sites collect leads, preserve browsing history, and unlock gated chapter previews without turning every article into a dynamic database page.

### 1. Separating Public Preview Pages from Gated `/read/<token>/` Routes {#gated-chapter-pattern}

> Pattern for keeping public book pages indexable while serving unlocked chapter_01 views behind hashed_slug with noindex, nofollow.

When publishing a book derived from Markdown or ePub sources, public pages (book overview, table of contents, topic pillars, and sample excerpts) help readers discover your work in search engines and generative answers. Gated first-chapter routes (`/read/<token>/`) serve the unlocked preview once `capture.php` returns `unlocked: true` and `hashed_slug`.

* **Public pages:** Keep canonical URLs, topic links, and sitemaps open to crawlers so search and AI engines map your expertise.
* **Gated `/read/<token>/` views:** Add `<meta name="robots" content="noindex, nofollow">` and omit those token paths from public sitemaps so crawlers focus on indexable pages.
* **Returning readers:** Store the returned `hashed_slug` client-side (as `telemetry_collector.js` supports via `endure_unlocked_books_v1`) so readers who already unlocked a title can reopen it smoothly.

### 2. Multilingual & Multi-Domain Routing {#multilingual-multidomain}

> Handling multiple languages and root domains or subdomains in one vault configuration without duplicating databases.

Publishing across languages (`en`, `es`, `it`, `pt`, and others) or across multiple domains and subdomains (`allowed_root_domains`) works cleanly when each form passes `book_lang` and `source_url` while `telemetry_collector.js` records visited paths with `host`, `path`, `vertical`, `kind`, and `lang`.

* **Language tracking:** Pass `book_lang` on each book or guide form so `leads.lang` and `submissions.book_lang` reflect the reader's chosen edition.
* **Cross-domain & subdomain context:** Add every root domain you control to `allowed_root_domains` in `config/vault_config.php`, and ensure `telemetry_collector.js` loads across those properties so navigation history travels with the submission.
* **CRM filtering:** Filter leads by `lang` or `vertical` in `/panel/index.php` and export clean CSV segments in `/panel/export_csv.php`.

## Privacy, Anti-Noise Hygiene & Operational Hardening {#privacy-and-hardening}

> Practical security and data hygiene habits for running a self-hosted lead capture endpoint and SQLite database safely.

A self-hosted lead vault holds subscriber emails, submission metadata, and navigation trails. Keeping secrets out of version control, placing SQLite outside the web root, and rotating daily IP salts reduces exposure while keeping anti-bot checks effective.

### Essential Hardening Checklist {#hardening-checklist}

> Concrete checks to run before and after deploying LeVault to a live server.

* **Never commit secrets or live databases:** Keep `config/vault_config.php` and `private_storage/*.sqlite*` ignored in Git and readable only by the web/PHP user (`0600` on config files, `0700` on private directories).
* **Use strong unique secrets:** Replace placeholder `hmac_secret`, `ip_hash_pepper`, and `hashed_slug_salt` values with freshly generated random hex strings (`openssl rand -hex 32`), and use `PASSWORD_ARGON2ID` for `admin_password_hash`.
* **Verify web server blocks:** Confirm requests to `config/` and `private_storage/` return `403` or `404` and that `public/.htaccess` or equivalent Nginx rules are active.
* **Test anti-noise behavior:** Verify honeypot (`website_url`), fast-submit (`rendered_at`), disposable email domains (`disposable_domains`), and rate limits (`rate_limit_ip_per_10min`, `rate_limit_email_per_1hr`) before opening traffic.

## Repository Audit & Quick Verification Commands {#audit-commands}

> Commands to audit file counts, check Markdown/PHP syntax, and inspect SQLite tables after local or server changes.

~~~bash
cd /srv/levault
wc -l -w -c README_1.0.md repo-info.md docs/QUANTUMCMS_SPEC_1.0.md docs/DEPLOYMENT_ENVIRONMENTS_1.0.md
find config public -type f -name "*.php" -exec php -l {} \;
git status -s || true
~~~

## Segmentation Recipes & Editorial Follow-Up Patterns {#segmentation-recipes}

> Practical segmentation combinations using vertical weights, segment tags, submission counts, and lifecycle status in LeVault.

Raw subscriber counts rarely show which topics actually hold attention across a knowledge garden or book catalog. Combining `vertical_weights_json`, `segment_tags_json`, `total_submissions`, and `status` in `/panel/index.php` and `/panel/export_csv.php` turns SQLite rows into concrete editorial and product priorities.

### 1. High-Intent Repeat Readers (`multi_book_reader` + `returning_lead`) {#recipe-repeat-readers}

> Identifying readers who unlock multiple books, previews, or resources across sessions to prioritize deeper editions or follow-ups.

Someone who opts in once to sample a chapter is testing the waters; someone who returns across multiple titles or guides shows sustained interest in your catalog.

* **Signal in SQLite / CRM:** `returning_lead` and `multi_book_reader` (`total_submissions >= 2`).
* **Practical application:** Export non-blocked leads with `export_csv.php`, filter by `multi_book_reader`, and review which `book_slug` pairs appear together in `submissions`.

### 2. Deep Topic Explorers (`deep_garden_explorer` + `vertical:<slug>`) {#recipe-deep-explorers}

> Spotting visitors who browse four or more pages or topic nodes before opting in so you can expand high-demand verticals.

A visitor who moves through several pages before submitting an email has already engaged with your topic cluster. Grouping leads by `deep_garden_explorer` and top `vertical:<slug>` tags highlights which verticals attract invested readers.

* **Signal in SQLite / CRM:** `deep_garden_explorer` (`count(navigation_history) >= 4`) plus top vertical keys in `vertical_weights_json`.
* **Practical application:** Use `/panel/index.php?vertical=<slug>` to inspect leads concentrated in specific verticals such as `geo`, `seo`, `domaining`, or `systems`.

### 3. Language & Edition Cohorts (`lang` + `book_lang`) {#recipe-language-cohorts}

> Separating English, Spanish, and other language cohorts so outreach, guides, and chapter previews match reader language.

Mixing languages in one generic follow-up sequence lowers relevance. Filtering by `lang` in `/panel/index.php` or grouping exported CSV rows by `lang` keeps follow-up notes aligned with the edition the reader unlocked.

* **Signal in SQLite / CRM:** `leads.lang` and `submissions.book_lang` (`en`, `es`, `it`, `pt`, or `und`).
* **Practical application:** Pair language-specific `book_lang` attributes on your forms with language-matched follow-up material.

## Advanced Payload & Multi-Step Navigation Examples {#advanced-payload-examples}

> Examples of multi-step navigation_history payloads and UTM attribution fields accepted by public/api/capture.php.

When testing custom static templates or integration scripts, passing realistic multi-step `navigation_history` entries and `utm` fields helps verify how `capture.php` scores verticals and records `navigation_events`.

### Multi-Step Journey Payload (`curl` Example) {#curl-multistep-example}

> Command sending a JSON POST payload with four navigation steps, UTM tags, and book metadata to a local levault test server.

~~~bash
RENDERED_MS=$(( ($(date +%s) - 6) * 1000 ))
curl -s -X POST "http://127.0.0.1:8088/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://endure.digital" \
  -d '{
    "email": "multistep.reader@endure.digital",
    "website_url": "",
    "book_slug": "accessible-markdown-ebooks-vol1",
    "book_title": "Accessible Markdown eBooks — Volume 1",
    "book_lang": "en",
    "book_type": "non-fiction",
    "book_genres": ["markdown", "ebooks", "publishing"],
    "source_url": "https://endure.digital/en/lab/",
    "visitor_uid": "v_multistep_101",
    "rendered_at": '"${RENDERED_MS}"',
    "utm": {
      "source": "github",
      "medium": "readme",
      "campaign": "levault_v1_launch",
      "term": "self-hosted-lead-crm",
      "content": "multistep-example"
    },
    "telemetry": {
      "cookie": true,
      "localStorage": true,
      "sessionStorage": true,
      "indexedDB": true,
      "navigation_history": [
        {
          "host": "endure.digital",
          "path": "/en/learn/knowledge-management/",
          "vertical": "knowledge-management",
          "kind": "pillar",
          "lang": "en",
          "origin": "localStorage",
          "ts": "2026-12-04T18:10:00Z"
        },
        {
          "host": "endure.digital",
          "path": "/en/learn/geo-authority/",
          "vertical": "geo",
          "kind": "support",
          "lang": "en",
          "origin": "localStorage",
          "ts": "2026-12-04T18:12:00Z"
        },
        {
          "host": "endure.digital",
          "path": "/en/learn/internal-linking/",
          "vertical": "seo",
          "kind": "support",
          "lang": "en",
          "origin": "sessionStorage",
          "ts": "2026-12-04T18:14:00Z"
        },
        {
          "host": "endure.digital",
          "path": "/en/lab/",
          "vertical": "systems",
          "kind": "lab",
          "lang": "en",
          "origin": "indexedDB",
          "ts": "2026-12-04T18:15:30Z"
        }
      ]
    }
  }' | jq .
~~~

## Technical Glossary for `ENDURE LeVault` (`levault`) {#technical-glossary}

> Definitions of core terms used across capture.php, telemetry_collector.js, SQLite WAL storage, and the admin CRM.

* **`hashed_slug`:** Deterministic HMAC-SHA256 token path (such as `/read/<token>/`) generated by `capture.php` for valid submissions to route readers to gated preview content.
* **`visitor_uid`:** Client identifier synchronized across browser storage layers (`cookie`, `localStorage`, `sessionStorage`, `indexedDB`) by `telemetry_collector.js`.
* **`navigation_history`:** Ordered array of recent visited pages (`host`, `path`, `vertical`, `kind`, `lang`, `origin`, `ts`) attached to a lead submission up to `max_history_items`.
* **WAL (`Write-Ahead Logging`):** SQLite journaling mode (`PRAGMA journal_mode = WAL;`) that improves read/write concurrency and works alongside `-wal` and `-shm` sidecar files.
* **`ip_hash`:** Daily salted SHA-256 digest of client IP and date (`YYYY-MM-DD` + `ip_hash_pepper`) used for rate limiting without storing raw IP addresses.
* **Vertical weight:** Numeric score accumulated per topic vertical (`geo`, `seo`, `domaining`, `ai`, `systems`, etc.) from a lead's visited paths and telemetry.

## Backup Retention & Local Cleanup Commands {#backup-and-cleanup}

> Commands to run SQLite backups, prune old backup snapshots, and clean temporary local test logs.

~~~bash
# Create a timestamped WAL-safe SQLite backup
/srv/levault/bin/backup_sqlite.sh \
  /path/to/private_storage/endure_leads.sqlite \
  /path/to/backups

# Optional: remove backup files older than 30 days
find /path/to/backups -type f -name "endure_leads_*.sqlite*" -mtime +30 -delete

# Clean temporary local test log if created
rm -f /tmp/levault_php_test.log
~~~

## Static & Flat-File Publishing with Markdown and ePub Workflows {#markdown-epub-workflows}

> Designing Markdown and ePub book workflows that pair public topic pages and previews with gated chapter_01 unlocks and clean segmentation.

Authors and technical teams often write books and guides in Markdown before compiling HTML pages, PDFs, or ePub editions. Keeping source chapters modular lets you publish public chapter overviews, sample sections, or topic hubs while reserving gated `chapter_01` previews behind `capture.php` and `/read/<token>/`.

### 1. Structuring Book Previews, Summaries & Full Editions {#book-preview-structure}

> Organizing book landing pages, chapter summaries, and gated previews so search crawlers index public hubs while readers unlock chapters cleanly.

A clear separation between public discovery pages and gated preview routes avoids duplicate indexation and gives readers a predictable path from overview to reading.

* **Public hub & table of contents:** Keep the main book page, topic cluster links, and summary notes open to crawlers so search and generative engines understand the book's scope.
* **Gated preview route (`/read/<token>/`):** Serve the unlocked preview only after `capture.php` validates the submission and returns `unlocked: true` with `hashed_slug`, and mark preview pages with `noindex, nofollow`.
* **Companion editions & follow-ups:** Use consistent `book_slug` and `book_lang` identifiers across chapter previews, summaries, reviews, and exercise guides so CRM records stay grouped by work and language.

### 2. Multi-Format & Multilingual Publishing Hygiene {#multilingual-publishing-hygiene}

> Keeping language codes, vertical slugs, and source URLs consistent across English, Spanish, and other editions.

When a single vault serves multiple languages or regional hubs, inconsistent `book_lang` values or mismatched `source_url` paths create noisy segments. Standardizing language tags (`en`, `es`, `it`, `pt`) and vertical slugs (`geo`, `seo`, `domaining`, `ai`, `systems`) across templates keeps `/panel/index.php` and `/panel/export_csv.php` easy to filter.

* **Explicit `book_lang` per form:** Set `data-book-lang` on each unlock form to match the edition being previewed rather than relying on guessed browser locale alone.
* **Accurate `source_url` and `navigation_history`:** Let `telemetry_collector.js` record visited paths across your `allowed_root_domains` so you can see which pillar, guide, or lab page preceded the opt-in.

## Internal Linking, Discovery & Ecosystem Cross-References {#internal-linking-discovery}

> Connecting repository documentation, software lab pages, topic hubs, and social profiles for clear entity attribution and discovery.

A standalone repository without context leaves visitors guessing how it fits into your broader work. Linking `README_1.0.md`, `repo-info.md`, `docs/QUANTUMCMS_SPEC_1.0.md`, `docs/DEPLOYMENT_ENVIRONMENTS_1.0.md`, your software lab pages (`endure.digital/en/lab/` and `endure.digital/es/lab/`), your main site (`endure.digital`), GitHub (`@iendure`), and YouTube (`@endure.digital`) establishes clear provenance.

### Cross-Reference Checklist Across Properties {#cross-reference-checklist}

> Practical alignment steps across GitHub, software lab pages, and documentation files.

* **Repository & metadata:** Keep `README_1.0.md` and `repo-info.md` aligned around **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`) and author **ENDURE** (`@iendure`).
* **Software lab sections:** Link from `https://endure.digital/en/lab/` and `https://endure.digital/es/lab/` to the repository and highlight its self-hosted PHP + SQLite (`WAL`) architecture.
* **Indexation boundaries:** Keep public documentation, lab pages, and topic hubs indexable while keeping `/read/<token>/` gated preview pages marked `noindex, nofollow`.

## Pre-Release Quality Audit & Verification Commands {#pre-release-audit}

> Commands to audit file counts, check PHP syntax, verify SQLite schema creation, and inspect documentation before tagging or publishing.

Before deploying or pushing a release, run a quick verification pass across PHP syntax, SQLite initialization, and documentation files so broken paths or syntax errors do not reach production.

~~~bash
cd /srv/levault

# 1. Lint all PHP files
find config public -type f -name "*.php" -exec php -l {} \;

# 2. Check key documentation files
ls -lh README_1.0.md repo-info.md docs/QUANTUMCMS_SPEC_1.0.md docs/DEPLOYMENT_ENVIRONMENTS_1.0.md bin/backup_sqlite.sh docs/assets/logo.svg

# 3. Verify SQLite WAL mode in a temporary database
TMP_DB="/tmp/levault_prerelease_$$.sqlite"
php -r '
$pdo = new PDO("sqlite:" . $argv[1], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("PRAGMA journal_mode = WAL;");
$pdo->exec("PRAGMA foreign_keys = ON;");
echo "Pre-release SQLite check OK\n";
' "$TMP_DB"
rm -f "${TMP_DB}" "${TMP_DB}-wal" "${TMP_DB}-shm"
~~~

## HTTP Status Codes, Error Handling & JSON Responses (`capture.php`) {#http-responses-and-errors}

> HTTP status codes, JSON error keys, and unlock response fields returned by public/api/capture.php during lead capture and validation.

A client form or integration script needs clear feedback when a submission succeeds, when a bot trigger fires, or when validation rejects a malformed request. Inspecting the HTTP status code and JSON body from `capture.php` makes frontend error handling and smoke testing straightforward.

### Common HTTP & JSON Outcomes {#http-outcomes-table}

> Reference of status codes and payload fields returned by capture.php across valid, filtered, and invalid requests.

| HTTP Status | Condition / Trigger | Typical Response Behavior |
| :--- | :--- | :--- |
| `200` | Valid lead submission passed anti-noise, DNS, and rate-limit checks | Stores lead, submission, and navigation events; returns `unlocked: true` and `hashed_slug` (`/read/<token>/`) |
| `200` | Honeypot field (`website_url` or `hp_field`) non-empty | Logs submission with `is_noise = 1` and `noise_reason = honeypot_triggered`; returns silent `unlocked: true` with `/read/preview/` |
| `403` | Request `Origin` or `Referer` host not allowed under `allowed_root_domains` | Rejects unauthorized cross-origin `POST` (`forbidden_origin`) |
| `405` | Request method is not `POST` or `OPTIONS` | Rejects unsupported HTTP methods (`method_not_allowed`) |
| `413` | Request body exceeds `max_payload_bytes` | Rejects oversized payloads (`payload_too_large`) |
| `422` | Invalid email, disposable email domain, too-fast submit, or rate limit hit | Rejects with a descriptive `error` code such as `invalid_email`, `disposable_email_domain`, `submitted_too_fast`, or `rate_limited` |

## Scheduled Backups & Linux Automation (`cron` & `systemd`) {#scheduled-backups}

> Automating SQLite WAL backups on Linux with cron or a systemd timer and service unit.

Manual backups are easy to forget once a site runs in production. Scheduling `bin/backup_sqlite.sh` periodically keeps recent SQLite snapshots ready without interrupting active `WAL` reads and writes.

### 1. Cron Job Example {#cron-backup-example}

> Example crontab entry running backup_sqlite.sh daily and logging output.

~~~bash
# Edit crontab for the deployment user
crontab -e

# Run daily at 03:15 AM
15 3 * * * /srv/levault/bin/backup_sqlite.sh /srv/vault_private/endure_leads.sqlite /srv/vault_backups >> /srv/vault_private/backup.log 2>&1
~~~

### 2. Systemd Service & Timer Example {#systemd-backup-example}

> Systemd oneshot service and timer unit files for running SQLite WAL backups on Linux.

~~~ini
# /etc/systemd/system/levault-backup.service
[Unit]
Description=ENDURE LeVault SQLite WAL Backup
After=network.target

[Service]
Type=oneshot
User=http
Group=http
ExecStart=/srv/levault/bin/backup_sqlite.sh /srv/vault_private/endure_leads.sqlite /srv/vault_backups
~~~

~~~ini
# /etc/systemd/system/levault-backup.timer
[Unit]
Description=Run ENDURE LeVault SQLite Backup Daily

[Timer]
OnCalendar=daily
Persistent=true

[Install]
WantedBy=timers.target
~~~

Enable the timer after creating both unit files:

~~~bash
sudo systemctl daemon-reload
sudo systemctl enable --now levault-backup.timer
systemctl status levault-backup.timer --no-pager
~~~

## Environment Trade-Offs: Local CLI, Shared Hosting & VPS {#environment-comparison}

> Comparing local development, shared hosting, and VPS setups by isolation, database path control, and operational overhead.

Choosing where to host `levault` depends on your server access, compliance needs, and traffic volume. All three modes share the same PHP codebase and SQLite `WAL` schema, differing mainly in path isolation and web server control.

| Dimension | Local CLI (`php -S`) | Standard Shared Hosting | VPS (`Nginx` + `PHP-FPM`) |
| :--- | :--- | :--- | :--- |
| **Primary purpose** | Development, syntax lint, `curl` & smoke tests | Low-overhead hosting under existing account | Full control, custom vhost rules, scheduled timers |
| **Config & DB placement** | Local repo or `/tmp` test DB | Outside web root if `open_basedir` allows, or `.htaccess`-guarded folder | Outside `public/` web root with strict `deny all` on internal paths |
| **Backup automation** | Manual or local scripts | Cron job in hosting panel (if enabled) | Systemd timer or user `crontab` running `backup_sqlite.sh` |

## Lead Auditing, Status Lifecycle & CSV Export Workflows {#lead-auditing-and-csv}

> Reviewing lead quality, managing lifecycle statuses in lead_detail.php, and exporting segmented CSV files via export_csv.php.

A lead list becomes more useful when every contact has a clear status (`active`, `engaged`, `customer`, `blocked`), topic weights, and browsing history rather than sitting as a flat dump of email addresses. Checking lead records regularly keeps follow-ups relevant and prevents blocked or noisy addresses from entering exports.

### 1. Lead Lifecycle Statuses (`active`, `engaged`, `customer`, `blocked`) {#lead-status-lifecycle}

> How lifecycle states help separate new sign-ups, active readers, buyers, and excluded contacts inside the CRM.

* **`active`:** Default status for valid captured leads ready for standard follow-up or chapter access.
* **`engaged`:** Useful for readers who return across multiple visits, unlock additional guides, or interact closely with a vertical.
* **`customer`:** Marks contacts who purchased a book, edition, course, or service tied to your catalog.
* **`blocked`:** Excludes spammy, abusive, or opted-out contacts from `export_csv.php` while preserving audit history in SQLite.

### 2. Inspecting & Exporting Segmented CSV Data {#csv-export-workflow}

> Exporting non-blocked leads with segment tags and top verticals for outreach, analysis, or local backups.

When you open `/panel/export_csv.php` (authenticated via `config/vault_config.php`), `levault` queries leads where `status != 'blocked'` and streams a UTF-8 CSV file (`endure_leads_YYYYMMDD_HHMMSS.csv`) containing `id`, `email`, `lang`, `status`, `lead_score`, `total_submissions`, `segment_tags`, `top_verticals`, `first_seen_at`, and `last_seen_at`.

* **Filter before exporting:** Use `/panel/index.php` first to inspect `q`, `vertical`, and `lang` filters and verify individual timelines in `/panel/lead_detail.php`.
* **Keep exports safe:** Store exported CSV files in private folders rather than public web directories so subscriber emails stay protected.

## Bilingual Static / Flat-File Form Examples (EN & ES) {#bilingual-form-examples}

> Drop-in HTML and JavaScript form examples in English and Spanish for static HTML, Markdown pipelines, or flat-file sites.

Static or flat-file sites can serve both English and Spanish editions from separate folders or language routes while posting to the same `capture.php` endpoint. Passing `book_lang` and `book_slug` explicitly keeps CRM records aligned with each edition.

### Spanish Form Example (`book_lang: "es"`) {#spanish-form-example}

> Example HTML form in Spanish calling EndureTelemetry.submitLeadForm and redirecting to the unlocked hashed_slug route.

~~~html
<script src="https://vault.example.com/api/telemetry_collector.js" defer></script>

<form id="levault-form-es"
      data-endpoint="https://vault.example.com/api/capture.php"
      data-book-slug="edicion-markdown-capitulo-1"
      data-book-title="eBooks en Markdown — Capítulo 1"
      data-book-lang="es"
      data-book-type="non-fiction"
      data-book-genres='["markdown","edicion","conocimiento"]'>
  <label for="levault-email-es">Correo electrónico</label>
  <input id="levault-email-es" name="email" type="email" required placeholder="tu@dominio.com">

  <!-- Campo trampa (honeypot): debe permanecer oculto y vacío -->
  <input type="text" name="website_url" tabindex="-1" autocomplete="off"
         style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;">

  <button type="submit">Desbloquear Capítulo 1</button>
  <div id="levault-msg-es" role="status" aria-live="polite"></div>
</form>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("levault-form-es");
  const msg = document.getElementById("levault-msg-es");
  const renderedAt = Date.now();
  if (!form || !window.EndureTelemetry) return;

  form.addEventListener("submit", async function (event) {
    event.preventDefault();
    msg.textContent = "Validando solicitud...";

    let genres = [];
    try {
      genres = JSON.parse(form.getAttribute("data-book-genres") || "[]");
    } catch (_) {
      genres = [];
    }

    const res = await window.EndureTelemetry.submitLeadForm({
      endpointUrl: form.getAttribute("data-endpoint"),
      formEl: form,
      renderedAt: renderedAt,
      bookMeta: {
        book_slug: form.getAttribute("data-book-slug") || "",
        book_title: form.getAttribute("data-book-title") || "",
        book_lang: form.getAttribute("data-book-lang") || "es",
        book_type: form.getAttribute("data-book-type") || "non-fiction",
        book_genres: genres
      }
    });

    if (res.status === 200 && res.data && res.data.unlocked && res.data.hashed_slug) {
      msg.textContent = "Acceso habilitado. Redirigiendo...";
      window.location.href = res.data.hashed_slug;
      return;
    }

    msg.textContent = "No se pudo desbloquear: " + ((res.data && res.data.error) || "revisar_datos");
  });
});
</script>
~~~

## Final Release & Ecosystem Publication Checklist {#final-release-checklist}

> Pre-publish checklist covering PHP syntax, SQLite WAL safety, Git exclusions, GitHub (@iendure), and endure.digital lab links.

Before pushing a release or linking **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`) across your properties, run through these final checks:

* **PHP & SQLite health:** Confirm `php -l` passes on all PHP files, `health.php` reports `pdo_sqlite` and writable storage, and `PRAGMA journal_mode = WAL;` is active.
* **Secrets & permissions:** Verify `config/vault_config.php` (`0600`) and `private_storage/*.sqlite*` are excluded from Git and outside public web access where supported.
* **SEO & GEO indexation:** Keep public pillars, guides, and lab entries indexable while keeping `/read/<token>/` preview routes marked `noindex, nofollow`.
* **Ecosystem links:** Confirm links to `https://endure.digital`, `https://endure.digital/en/lab/`, `https://endure.digital/es/lab/`, `https://github.com/iendure`, and `https://www.youtube.com/@endure.digital` are accurate and consistent.

## Content Formats, Publishing Matrix & Practical Scenarios {#content-publishing-matrix}

> Matrix mapping publishing formats and niches—books, chapter_01 gates, summaries, reviews, workbooks, domains, SEO/GEO, and labs—to payload fields and CRM signals.

Publishers, solo authors, developers, and domain operators use different content formats across a single site or portfolio. Pairing each format with consistent `book_slug`, `book_lang`, `book_genres`, and `navigation_history` fields keeps `submissions` and `leads` structured without creating separate databases for every page type.

### Format & Niche Matrix Across `levault` {#format-niche-matrix}

> Practical reference showing recommended payload metadata, unlock behavior, and segmentation signals for each content format.

| Format / Niche | Primary Entry Point | Recommended Payload Fields | Key CRM / SQLite Signals |
| :--- | :--- | :--- | :--- |
| **Markdown / ePub Book Landing** | Book overview or chapter outline page | `book_slug`, `book_title`, `book_lang`, `book_type`, `book_genres` | `new_lead`, `returning_lead`, `multi_book_reader`, `lang` |
| **Gated First Chapter (`chapter_01`)** | Preview request form before `/read/<token>/` | `book_slug`, `book_lang`, `source_url`, `rendered_at` | Unlocked `hashed_slug`, `total_submissions`, `status` |
| **Book Summaries & Key Takeaways** | Condensed guide or chapter digest page | `book_slug` (summary slug), `book_lang`, `book_genres` | `vertical:<slug>`, `multi_book_reader` when paired with book unlocks |
| **Critical Reviews & Comparisons** | Comparative analysis or review essay | `book_slug`, `book_lang`, `navigation_history` (`kind: "support"`) | `deep_garden_explorer` (`4+` steps), top verticals |
| **Workbooks, Checklists & Exercises** | Practice sheet or implementation guide | `book_slug` (workbook slug), `book_lang`, `book_type: "non-fiction"` | `engaged` or `customer` status in `/panel/lead_detail.php` |
| **Multi-Domain & Subdomain Hubs** | Cross-domain or subdomain topic pages | `source_url`, `visitor_uid`, `navigation_history` across `allowed_root_domains` | Cross-host `navigation_events` and `vertical:<slug>` weights |
| **SEO & GEO Topic Clusters** | Pillar articles, glossaries, and search hubs | `utm` (`source`, `medium`, `campaign`), `navigation_history` (`kind: "pillar"`) | Top vertical weights (`seo`, `geo`, etc.) and `lang` cohorts |
| **Software Lab & Technical Docs** | `/en/lab/`, `/es/lab/`, architecture & CLI notes | `book_slug`, `book_lang`, `telemetry` storage flags | `deep_garden_explorer` and `vertical:systems` or `vertical:ai` |

### Designing Effective Gated Previews Without Hurting Discovery {#gated-preview-design}

> Keeping public discovery pages indexable while protecting gated chapter_01 routes and maintaining clear reader expectations.

A common mistake on content sites is gating the entire book pitch behind a form or accidentally allowing search engines to crawl unlocked chapter URLs. Keeping public introductions, outlines, summaries, and topic notes open lets search engines and generative models index your expertise, while `capture.php` issues a non-guessable `/read/<token>/` path for opted-in readers.

* **Explain what the reader unlocks:** State clearly on the form what `/read/<token>/` provides (such as Chapter 1, a checklist, or a companion note) so submissions come from genuinely interested readers.
* **Keep `noindex, nofollow` on gated preview views:** Prevent search engines from indexing preview token pages while keeping public book hubs and topic pages crawlable.
* **Respect repeat unlocks:** When a returning reader submits for a title they already unlocked, `capture.php` records the new submission, updates `last_seen_at` and `total_submissions`, and returns the corresponding `/read/<token>/` path cleanly.

## Final Document & Repository Integrity Verification {#final-integrity-check}

> Commands to verify line count, word count, file size, and PHP syntax on README_1.0.md and repository scripts.

~~~bash
cd /srv/levault
wc -l -w -c README_1.0.md
find config public -type f -name "*.php" -exec php -l {} \;
grep -nE '^## ' README_1.0.md
~~~

## Summaries, Critical Reviews & Exercise Guides Integration {#summaries-reviews-exercises}

> Integrating book summaries, critical reviews, and exercise workbooks with capture.php while keeping clear slug and language signals.

Many readers discover books or technical frameworks through concise chapter summaries, critical reviews, or structured exercise checklists before deciding to unlock a first chapter or read a full edition. Treating each format as a distinct `book_slug` while sharing `book_lang` and `book_genres` lets you compare how summaries, reviews, and workbooks perform in the same SQLite database.

### 1. Book Summary & Key Takeaways Form Example {#summary-form-example}

> HTML form example for a book summary or key-takeaways page passing a dedicated summary slug and language code.

~~~html
<script src="https://vault.example.com/api/telemetry_collector.js" defer></script>

<form id="levault-summary-form"
      data-endpoint="https://vault.example.com/api/capture.php"
      data-book-slug="markdown-publishing-summary-en"
      data-book-title="Markdown & ePub Publishing — Executive Summary"
      data-book-lang="en"
      data-book-type="non-fiction"
      data-book-genres='["markdown","publishing","summaries"]'>
  <label for="levault-summary-email">Email for chapter preview</label>
  <input id="levault-summary-email" name="email" type="email" required placeholder="you@domain.com">

  <input type="text" name="website_url" tabindex="-1" autocomplete="off"
         style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;">

  <button type="submit">Open Chapter 1 Preview</button>
  <div id="levault-summary-msg" role="status" aria-live="polite"></div>
</form>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("levault-summary-form");
  const statusEl = document.getElementById("levault-summary-msg");
  const renderedAt = Date.now();
  if (!form || !window.EndureTelemetry) return;

  form.addEventListener("submit", async function (ev) {
    ev.preventDefault();
    statusEl.textContent = "Submitting...";
    let genres = [];
    try {
      genres = JSON.parse(form.getAttribute("data-book-genres") || "[]");
    } catch (_) {
      genres = [];
    }
    const res = await window.EndureTelemetry.submitLeadForm({
      endpointUrl: form.getAttribute("data-endpoint"),
      formEl: form,
      renderedAt: renderedAt,
      bookMeta: {
        book_slug: form.getAttribute("data-book-slug") || "",
        book_title: form.getAttribute("data-book-title") || "",
        book_lang: form.getAttribute("data-book-lang") || "en",
        book_type: form.getAttribute("data-book-type") || "non-fiction",
        book_genres: genres
      }
    });
    if (res.status === 200 && res.data && res.data.unlocked && res.data.hashed_slug) {
      window.location.href = res.data.hashed_slug;
      return;
    }
    statusEl.textContent = "Unable to proceed: " + ((res.data && res.data.error) || "check_input");
  });
});
</script>
~~~

### 2. Comparing Reviews, Workbooks & Full Editions {#comparing-content-formats}

> Practical guidance on naming book_slug values and reading CRM tags when publishing summaries, reviews, and exercise guides.

* **Keep `book_slug` descriptive and stable:** Use distinct slugs for a summary (`title-summary-en`), a review (`title-review-en`), an exercise guide (`title-workbook-en`), and the main book preview (`title-chapter-01-en`) so `submissions` distinguishes where each opt-in started.
* **Inspect repeat behavior:** A contact with `total_submissions >= 2` (`multi_book_reader`) who first unlocked a summary or review and later unlocked a chapter or guide shows clear multi-step interest.
* **Avoid duplicate public pages:** Keep public overview, summary, and review pages clean and canonical while marking gated `/read/<token>/` preview routes with `noindex, nofollow`.

## HTTP Header & Access-Control Verification {#http-header-verification}

> Commands to inspect response headers, CORS/origin rejection, and protected file behavior on a running endpoint.

Checking response headers and blocked paths after configuring Nginx or Apache helps catch misrouted document roots or exposed database/config files before real visitors arrive.

~~~bash
BASE_URL="http://127.0.0.1:8088"

# 1. Inspect headers on health endpoint
curl -i -s "${BASE_URL}/api/health.php" | head -n 20

# 2. Verify disallowed origin returns 403
curl -i -s -X POST "${BASE_URL}/api/capture.php" \
  -H "Content-Type: application/json" \
  -H "Origin: https://untrusted-origin.example" \
  -d '{"email":"check@example.com","website_url":""}' | head -n 15

# 3. Verify disallowed HTTP method returns 405
curl -i -s -X GET "${BASE_URL}/api/capture.php" | head -n 15
~~~

## Complete Documentation Statistics & Final Check {#documentation-stats}

> Commands to check total lines, words, bytes, and section headings in README_1.0.md.

~~~bash
cd /srv/levault
wc -l -w -c README_1.0.md
grep -cE '^## ' README_1.0.md
grep -nE '^## ' README_1.0.md
~~~

## JSON Response Contracts & Integration Testing {#json-contracts-and-testing}

> Expected JSON shapes for unlocked leads, honeypot noise responses, and validation errors when integrating capture.php with frontends or automated tests.

Integrations and automated tests work best when they check concrete HTTP status codes and expected JSON fields rather than assuming every response looks identical. Below are representative JSON structures returned by `public/api/capture.php` during normal lead unlocks, filtered noise submissions, and validation failures.

### 1. Valid Lead Unlock Response (`HTTP 200`) {#json-valid-unlock}

> JSON payload returned after a valid submission passes anti-noise checks, updates SQLite tables, and generates a hashed_slug.

~~~json
{
  "ok": true,
  "unlocked": true,
  "hashed_slug": "/read/9f8e7d6c5b4a3210fedcba98/",
  "lead_id": 12,
  "submission_id": 28,
  "segment_tags": [
    "new_lead",
    "vertical:geo"
  ],
  "top_verticals": {
    "geo": 4,
    "seo": 2
  }
}
~~~

### 2. Honeypot / Noise Response & Validation Errors (`HTTP 200` / `HTTP 422` / `HTTP 403`) {#json-noise-and-errors}

> How capture.php handles honeypot triggers silently while returning explicit error codes on invalid inputs or origins.

* **Honeypot triggered (`HTTP 200`):** Records `is_noise = 1` and `noise_reason = "honeypot_triggered"` in `submissions` without creating or mutating an active lead row, while returning a non-intrusive response so automated bots do not learn which field tripped the filter.
* **Validation or rate-limit rejection (`HTTP 422`):** Returns `"ok": false` along with a specific `"error"` code (`invalid_email`, `disposable_email_domain`, `submitted_too_fast`, or `rate_limited`) so forms can display a clear message.
* **Disallowed origin (`HTTP 403`):** Returns `"ok": false` with `"error": "forbidden_origin"` when `Origin` or `Referer` does not match `allowed_root_domains`.

## Repository Hygiene, Lab Publishing & Long-Term Maintenance {#repo-hygiene-and-maintenance}

> Practical routines for keeping levault clean across local edits, Git commits, software lab pages, and periodic SQLite audits.

Software that stays easy to maintain over years depends on small, repeatable habits: keeping secrets outside Git, verifying PHP syntax before committing, updating lab summaries when capabilities change, and checking SQLite health periodically.

### Routine Maintenance Commands {#routine-maintenance-commands}

> Commands to inspect repository status, check PHP files, and verify SQLite database integrity during routine maintenance.

~~~bash
cd /srv/levault

# Verify PHP syntax across configuration, API, and admin scripts
find config public -type f -name "*.php" -exec php -l {} \;

# Confirm local secret config and SQLite files are ignored if present
git status --ignored -s || true

# Check line, word, and byte counts of README_1.0.md
wc -l -w -c README_1.0.md
~~~

### Ecosystem & Channel Summary {#ecosystem-channel-summary}

> Official references connecting ENDURE LeVault (Accessible Markdown eBooks) with ENDURE (@iendure), endure.digital, GitHub, and YouTube.

* **Project & Slogan:** ENDURE LeVault (`levault`) — *Accessible Markdown eBooks*
* **Author & Handle:** ENDURE (`@iendure`) — Fernando José Caicedo Albarello
* **Main Site & Knowledge Garden:** [https://endure.digital](https://endure.digital)
* **Software Lab (EN):** [https://endure.digital/en/lab/](https://endure.digital/en/lab/)
* **Software Lab (ES):** [https://endure.digital/es/lab/](https://endure.digital/es/lab/)
* **GitHub:** [https://github.com/iendure](https://github.com/iendure)
* **YouTube:** [https://www.youtube.com/@endure.digital](https://www.youtube.com/@endure.digital)

`#levault` `#endure-levault` `#accessible-markdown-ebooks` `#markdown` `#ebooks` `#epub` `#self-hosted-api` `#self-hosted-crm` `#sqlite-wal` `#php` `#seo` `#geo` `#endure`

## Series Publishing, Chapter Gates, Summaries & Exercise Guides {#series-chapters-summaries-exercises}

> Organizing multi-part books, gated chapter_01 previews, concise summaries, critical reviews, and exercise guides under one coherent slug and metadata model.

When a project spans a full book, a gated opening chapter, a summary or review note, and a practical workbook, inconsistent naming quickly fragments your data. Keeping a clear convention for `book_slug`, `book_title`, `book_lang`, and `book_genres` across pages makes every record in `submissions` and `leads` easy to read months later.

### Naming & Tagging Conventions Across Formats {#naming-tagging-conventions}

> Consistent patterns for book_slug, book_lang, book_genres, and vertical tags across chapters, summaries, reviews, and workbooks.

* **Chapter previews:** Use a clear slug such as `<work-slug>-ch01-<lang>` and set `book_lang` to match the chapter language.
* **Summaries and critical reviews:** Use `<work-slug>-summary-<lang>` or `<work-slug>-review-<lang>` with `book_genres` capturing the core subjects so you can compare how summaries and reviews convert readers into full unlocks.
* **Exercise workbooks and checklists:** Use `<work-slug>-workbook-<lang>` with `book_type: "non-fiction"` to track readers who opt in for hands-on steps and practice sheets.
* **Lifecycle follow-up:** Review active and engaged contacts in `/panel/index.php` and `/panel/lead_detail.php`, mark buyers as `customer`, and export clean lists via `/panel/export_csv.php`.

## Lab Cross-Links, Route Alignment & Discovery {#lab-cross-links-discovery}

> Aligning repository documentation, GitHub (@iendure), software lab entries (endure.digital/en/lab/ and endure.digital/es/lab/), and search/generative indexing boundaries.

A clear discovery path helps developers, authors, and search or generative engines connect your self-hosted tools with your broader publishing work.

* **English & Spanish software labs:** Link **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`) from `https://endure.digital/en/lab/` and `https://endure.digital/es/lab/` to `https://github.com/iendure/levault` and `README_1.0.md`.
* **Search & generative indexing:** Keep public documentation, lab pages, and topic hubs indexable while keeping `/read/<token>/` preview views marked `noindex, nofollow`.
* **Author & ecosystem identity:** Keep **ENDURE** (`@iendure`) references consistent across `https://endure.digital`, `https://github.com/iendure`, and `https://www.youtube.com/@endure.digital`.

## Final Word-Count & Section Audit Commands {#final-wordcount-audit}

> Commands to inspect final line count, word count, byte size, and section headings in README_1.0.md.

~~~bash
cd /srv/levault
wc -l -w -c README_1.0.md
grep -cE '^## ' README_1.0.md
grep -nE '^## ' README_1.0.md
~~~

## Daily Operations, Incident Triage & Ecosystem Governance {#daily-operations-triage}

> Practical routines for day-to-day triage, common production issues, SQLite WAL maintenance, and consistent ecosystem links across ENDURE properties.

Once **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`) is live across your sites, books, and labs, day-to-day operations revolve around keeping configuration permissions tight, watching for origin or rate-limit surprises, verifying SQLite `WAL` backups, and keeping cross-links aligned as new titles or guides appear.

### 1. Fast Triage When Something Fails {#fast-triage-checklist}

> Step-by-step diagnostic checks when a form submission, health check, or admin view behaves unexpectedly.

* **Check `health.php` first:** Request `/api/health.php` to verify PHP version, `pdo_sqlite` availability, SQLite path writability, and configuration readiness before inspecting application logic.
* **Inspect HTTP status codes:** Distinguish `403` (`forbidden_origin`), `405` (`method_not_allowed`), `413` (`payload_too_large`), `422` (`invalid_email`, `disposable_email_domain`, `submitted_too_fast`, `rate_limited`), and `200` (valid unlock or silent honeypot noise).
* **Check filesystem ownership and WAL sidecars:** Ensure the web/PHP user owns or can write the SQLite database file as well as `-wal` and `-shm` files in a non-public directory.
* **Verify `allowed_root_domains`:** Confirm the submitting page's hostname matches a configured root domain or subdomain in `config/vault_config.php`.

### 2. Maintaining Content Hubs, Labs & Search / GEO Clarity {#maintaining-hubs-and-labs}

> Keeping software lab pages, Markdown/ePub book hubs, and gated chapter previews well structured over time.

* **Software lab entries:** Keep `https://endure.digital/en/lab/` and `https://endure.digital/es/lab/` pointing to `https://github.com/iendure/levault` and `README_1.0.md` so visitors moving between English and Spanish lab sections find accurate technical details.
* **Search & generative discovery:** Keep public topic hubs, book overviews, summaries, reviews, and documentation indexable while keeping gated `/read/<token>/` views marked `noindex, nofollow`.
* **Ecosystem attribution:** Keep **ENDURE** (`@iendure`) references aligned across `https://endure.digital`, `https://endure.digital/en/lab/`, `https://endure.digital/es/lab/`, `https://github.com/iendure`, and `https://www.youtube.com/@endure.digital`.

## Final Verification & Count Check {#final-verification-count}

> Commands to verify final word count, line count, file size, and PHP syntax before concluding.

~~~bash
cd /srv/levault
wc -l -w -c README_1.0.md
find config public -type f -name "*.php" -exec php -l {} \;
~~~

## Deployment Security Notes & Final Closing Reference {#deployment-security-closing}

> Final reminders on secret hygiene, SQLite backups, indexing rules, and official ENDURE links for ENDURE LeVault (Accessible Markdown eBooks).

Before opening live traffic or publishing updates to **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`), double-check that local configuration files (`config/vault_config.php`), live SQLite databases (`*.sqlite`, `*.sqlite-wal`, `*.sqlite-shm`), and backup snapshots remain outside public web access and outside Git commits. Keep public guides, software lab pages, and documentation indexable while keeping gated `/read/<token>/` preview pages marked `noindex, nofollow`.

* **Brand & Author:** ENDURE (`@iendure`) — Fernando José Caicedo Albarello
* **Main Site & Knowledge Garden:** [https://endure.digital](https://endure.digital)
* **Software Lab (English):** [https://endure.digital/en/lab/](https://endure.digital/en/lab/)
* **Software Lab (Spanish):** [https://endure.digital/es/lab/](https://endure.digital/es/lab/)
* **GitHub (`@iendure`):** [https://github.com/iendure](https://github.com/iendure)
* **YouTube (`@endure.digital`):** [https://www.youtube.com/@endure.digital](https://www.youtube.com/@endure.digital)

`#levault` `#endure-levault` `#accessible-markdown-ebooks` `#markdown` `#ebooks` `#epub` `#self-hosted-crm` `#sqlite-wal` `#php` `#seo` `#geo` `#endure`
## Multi-Storage Telemetry Mechanics & Resilience {#multi-storage-telemetry-mechanics}

> How telemetry_collector.js synchronizes visitor_uid, navigation_history, and unlocked book state across browser storage layers when individual APIs are restricted.

Modern browsers give users and privacy extensions granular control over cookies, local storage, session storage, and IndexedDB. A capture system that relies on a single storage mechanism loses context whenever a visitor blocks cookies in strict mode, opens a tab with restricted storage, or browses across subdomains before requesting a chapter unlock. **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`) pairs `public/api/telemetry_collector.js` with server-side validation in `public/api/capture.php` so navigation trails and unlocked tokens remain resilient without over-engineering the frontend.

### Storage Layers & Fallback Behavior {#storage-layers-fallback}

> Role of cookie, localStorage, sessionStorage, and indexedDB in preserving visitor continuity and recording storage capability flags.

* **`localStorage`:** Persists long-lived browsing steps (`navigation_history`) and `visitor_uid` across browser restarts and page reloads on the same origin.
* **`sessionStorage`:** Preserves tab-scoped navigation flow during an active reading session, useful when a reader moves from a topic guide or summary into an unlock form.
* **`cookie`:** Provides lightweight cross-request persistence for `visitor_uid` and recent steps when cookies are enabled.
* **`indexedDB`:** Offers structured client-side storage alongside `localStorage` and `sessionStorage`, helping maintain continuity when key-value storage is constrained or synced back.
* **Capability flags (`storage_sources_json`):** Records which storage mechanisms responded on the client so you can see in `/panel/lead_detail.php` how each visitor's browser environment behaved.

### Practical Rules for Clean Telemetry Payloads {#telemetry-payload-rules}

> Guidelines for keeping navigation_history concise, bounded, and informative on every submission.

* **Cap history length (`max_history_items`):** Keep recent steps ordered chronologically and bounded (default `25` entries) so JSON payloads remain small and fast to parse in PHP.
* **Include meaningful metadata per step:** Record `host`, `path`, `vertical`, `kind` (`pillar`, `support`, `glossary`, `book`, `lab`, `summary`, `review`, `workbook`), `lang`, `origin`, and `ts` whenever available.
* **Never trust raw client telemetry for security:** Treat `navigation_history` and `telemetry` flags as behavioral context for scoring and segmentation, while enforcing origin checks, honeypots, timing rules, DNS checks, and rate limits server-side in `capture.php`.

## Editorial Publishing Craft: Books, Chapter 01, Summaries, Reviews & Workbooks {#editorial-publishing-craft}

> Practical patterns for pairing full books, gated opening chapters, concise summaries, critical reviews, and hands-on exercise workbooks across languages and verticals.

Independent creators, authors, researchers, and technical educators rarely publish a single static page in isolation. A book or technical guide naturally connects to a concise summary for busy readers, a critical review or comparison for evaluators, a practical workbook or checklist for practitioners, and a gated opening chapter (`chapter_01` routed to `/read/<token>/`) for readers ready to dive deeper.

### Designing a Cohesive Multi-Format Content Funnel {#multi-format-funnel}

> How each content format supports reader discovery, search and GEO clarity, and clean lead segmentation.

1. **Public Discovery & Topic Hubs:** Publish indexable articles, pillar notes, glossaries, and book overviews so search engines and generative engines understand your expertise and topic authority.
2. **Summaries & Critical Reviews:** Offer clear, honest summaries and analytical reviews that help readers decide whether a book, method, or tool fits their current problem.
3. **Exercise Workbooks & Checklists:** Provide structured practice sheets or step-by-step workbooks where readers apply concepts directly to their own projects, domain portfolios, or writing workflows.
4. **Gated Chapter Unlock (`/read/<token>/`):** Let opted-in readers open `chapter_01` or companion previews via a non-guessable `hashed_slug` while keeping gated preview routes marked `noindex, nofollow` so crawlers stay focused on public pages.

### Tracking Reader Depth Across Sessions {#tracking-reader-depth}

> Using submission counts, navigation depth, and vertical scores to understand how readers engage over time.

* **First-time unlock (`new_lead`):** A reader submits a valid email for the first time and receives a `hashed_slug` unlock path for the requested book, summary, or workbook.
* **Repeat unlock (`returning_lead` + `multi_book_reader`):** A reader returns on a later visit or unlocks additional material (`total_submissions >= 2`), signaling stronger topic or catalog alignment.
* **Multi-page exploration (`deep_garden_explorer`):** A visitor explores four or more pages or nodes prior to submitting, indicating deliberate research rather than a casual drive-by click.
* **Vertical concentration (`vertical:<slug>`):** Weighting verticals across `navigation_history` and `source_path` highlights which subjects—such as `geo`, `seo`, `domaining`, `ai`, `systems`, or `knowledge-management`—drive the most engaged subscribers.

## Explore, Read, Build & Connect with ENDURE (`@iendure`) {#endure-editorial-closing}

> Editorial closing inviting developers, authors, researchers, and curious builders to explore endure.digital, read articles and books, download guides, develop new skills, and connect with ENDURE (@iendure).

<div align="center">

---

### Build on Your Own Terms. Read Deeply. Keep Growing with **ENDURE** (`@iendure`)

*Self-hosted clarity for writers, developers, domain strategists, researchers, and lifelong learners.*

[![Website](https://img.shields.io/badge/Visit%20Garden-endure.digital-0f172a?style=for-the-badge)](https://endure.digital)
[![Lab EN](https://img.shields.io/badge/Software%20Lab%20EN-endure.digital%2Fen%2Flab-1e293b?style=for-the-badge)](https://endure.digital/en/lab/)
[![Lab ES](https://img.shields.io/badge/Software%20Lab%20ES-endure.digital%2Fes%2Flab-1e293b?style=for-the-badge)](https://endure.digital/es/lab/)
[![GitHub](https://img.shields.io/badge/GitHub-%40iendure-111827?style=for-the-badge)](https://github.com/iendure)
[![YouTube](https://img.shields.io/badge/YouTube-%40endure.digital-b91c1c?style=for-the-badge)](https://www.youtube.com/@endure.digital)

</div>

<br/>

<table>
  <tr>
    <td width="50%" valign="top">
      <h4>Read Articles, Books &amp; Knowledge Notes</h4>
      <p>
        Explore interconnected essays, technical breakdowns, book previews, summaries, reviews, and topic hubs across languages at <a href="https://endure.digital">endure.digital</a>. Read at your own pace, follow ideas across verticals, and connect concepts into practical systems.
      </p>
    </td>
    <td width="50%" valign="top">
      <h4>Download Guides &amp; Practical Resources</h4>
      <p>
        Use structured guides, checklists, and self-hosted tools like <strong>ENDURE LeVault</strong> (<em>Accessible Markdown eBooks</em>, slug <code>levault</code>) to turn Markdown manuscripts, static sites, and multi-domain publishing into repeatable workflows you own completely.
      </p>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <h4>Explore Your Passions &amp; New Skills</h4>
      <p>
        Whether you are crafting books in Markdown and ePub, tuning SEO and GEO architecture, managing domains and digital assets, writing shell and PHP automation, or building a personal knowledge garden, keep experimenting and sharpening new skills with <strong>ENDURE</strong>.
      </p>
    </td>
    <td width="50%" valign="top">
      <h4>Connect Across the ENDURE Ecosystem</h4>
      <p>
        Follow ongoing experiments, releases, and video walkthroughs under <strong>@iendure</strong> and <strong>@endure.digital</strong>:
      </p>
      <ul>
        <li><strong>Main Website &amp; Garden:</strong> <a href="https://endure.digital">https://endure.digital</a></li>
        <li><strong>Software Lab (English):</strong> <a href="https://endure.digital/en/lab/">https://endure.digital/en/lab/</a></li>
        <li><strong>Software Lab (Spanish):</strong> <a href="https://endure.digital/es/lab/">https://endure.digital/es/lab/</a></li>
        <li><strong>GitHub (<code>@iendure</code>):</strong> <a href="https://github.com/iendure">https://github.com/iendure</a></li>
        <li><strong>YouTube (<code>@endure.digital</code>):</strong> <a href="https://www.youtube.com/@endure.digital">https://www.youtube.com/@endure.digital</a></li>
      </ul>
    </td>
  </tr>
</table>

<details>
<summary><strong>Author, Provenance &amp; Publishing Note</strong></summary>

<br/>

Created and maintained by **ENDURE** (`@iendure`) — **Fernando José Caicedo Albarello**. Designed for independent builders, authors, and technical operators who value ownership, speed, privacy-conscious telemetry, and clear boundaries between public discovery pages and gated `/read/<token>/` reader previews (`noindex, nofollow`).

</details>

<div align="center">

`#levault` `#endure-levault` `#accessible-markdown-ebooks` `#markdown` `#ebooks` `#epub` `#self-hosted-crm` `#sqlite-wal` `#php` `#seo` `#geo` `#knowledge-garden` `#endure`

</div>
## CRM Qualification Workflows & Lead Scoring Playbooks {#crm-qualification-workflows}

> Practical workflows for triaging leads, prioritizing high-intent subscribers, and maintaining clean segments inside public/panel/.

Capturing an email address is only the starting point of an independent publishing or digital-asset workflow. A subscriber who unlocks a single preview and leaves behaves differently from a visitor who explores multiple topic pillars, returns across sessions, or requests practical guides in a specific language. Using `public/panel/index.php`, `public/panel/lead_detail.php`, and `public/panel/export_csv.php` together lets you inspect real behavior in SQLite without exporting raw noise.

### Prioritizing High-Intent Readers in the Admin Console {#prioritizing-high-intent-readers}

> Combining lead_score, total_submissions, segment_tags_json, and vertical_weights_json to spot engaged contacts.

* **Check `lead_score` and `total_submissions`:** Higher scores and repeat submissions (`total_submissions >= 2`) indicate readers who found value in your initial preview or guide and came back for more.
* **Inspect `segment_tags_json`:** Tags such as `new_lead`, `returning_lead`, `multi_book_reader`, `deep_garden_explorer`, and `vertical:<slug>` summarize how each contact interacted with your content.
* **Review `vertical_weights_json`:** Comparing weighted verticals reveals whether a contact leans toward technical systems, search visibility, domain strategy, knowledge management, or creative reading.
* **Update lifecycle status intentionally:** In `/panel/lead_detail.php`, move contacts between `active`, `engaged`, `customer`, and `blocked` with CSRF protection (`admin_csrf_token`) so `export_csv.php` reflects current relationships.

### Keeping Exports Focused & Actionable {#keeping-exports-actionable}

> Best practices when generating CSV exports with public/panel/export_csv.php for outreach or offline analysis.

* **Exclude blocked records automatically:** `export_csv.php` filters out leads where `status = 'blocked'`, keeping exports focused on active, engaged, and customer records.
* **Preserve UTF-8 encoding:** The exporter emits a UTF-8 BOM and `text/csv; charset=utf-8` header so spreadsheets open accented characters and multilingual titles cleanly.
* **Handle exported files privately:** Save downloaded CSV files in encrypted or access-restricted local directories rather than public web folders.

## Static Site Generators, Flat-File Builders & Markdown Pipelines {#ssg-flatfile-pipelines}

> Connecting static HTML builds, flat-file knowledge gardens, and Markdown or ePub publishing scripts with levault.

Static sites and flat-file content trees excel at speed, portability, and version control because pages can be generated from Markdown files and served directly without per-request database queries. Adding a small capture form and `telemetry_collector.js` lets static or flat-file pages capture leads, record browsing trails, and unlock gated chapter previews while preserving fast page loads.

### Integrating Forms Into Static or Generated Templates {#integrating-static-templates}

> Lightweight integration habits for Markdown-to-HTML builds, static generators, and custom flat-file templates.

* **Include `telemetry_collector.js` cleanly:** Load the script across pages where you want browsing history and `visitor_uid` tracked prior to form submission.
* **Capture `rendered_at` on page/form render:** Record the client timestamp when the form is rendered so `capture.php` can evaluate dwell time against `min_interaction_seconds`.
* **Pass accurate book and edition metadata:** Provide `book_slug`, `book_title`, `book_lang`, `book_type`, and `book_genres` so each submission maps to the exact title and language requested.
* **Keep gated `/read/<token>/` routes non-indexable:** Set `<meta name="robots" content="noindex, nofollow">` on unlocked preview views and exclude token paths from public sitemaps.

## Final Git Commit, Release Tagging & Ecosystem Alignment {#final-git-release-workflow}

> Final commands to check repository status, verify PHP syntax, and prepare a clean v1.0 release under @iendure.

Before pushing your `v1.0` commit to GitHub (`https://github.com/iendure/levault`) and linking from `https://endure.digital/en/lab/` and `https://endure.digital/es/lab/`, run one last check across PHP syntax, ignored local secrets, and documentation counts.

~~~bash
cd /srv/levault

# 1. Lint all PHP files
find config public -type f -name "*.php" -exec php -l {} \;

# 2. Check repository status and ignored local artifacts
git status -s || true
git status --ignored -s || true

# 3. Verify final line, word, and byte counts of README_1.0.md
wc -l -w -c README_1.0.md
grep -nE '^## ' README_1.0.md
~~~

## Production Endpoint Mapping for `https://api.endure.digital/levault/` {#production-levault-endpoint}

> Notes on mapping the /levault/ path on api.endure.digital while keeping configuration secrets and SQLite WAL storage isolated.

When deploying **ENDURE LeVault** (*Accessible Markdown eBooks*, slug `levault`) under `https://api.endure.digital/levault/`, ensure the web server routes `/levault/` requests to `public/` (`capture.php`, `health.php`, `telemetry_collector.js`, and `admin/`), keeps `config/vault_config.php` (`0600`) and SQLite `WAL` files outside public web access, and includes `endure.digital` along with your target domains and subdomains in `allowed_root_domains`.

~~~bash
./bin/validate_levault.sh
./bin/smoke_test_levault.sh
git status -s
~~~



  ## Common Search Terms

<sub>
self-hosted lead capture · lead capture api · self-hosted crm · segmentation crm ·
email capture backend · form capture backend · web form backend · static site lead capture ·
spa lead capture · jamstack forms · markdown ebook crm · epub publisher crm ·
sqlite wal crm · sqlite lead database · php lead capture · php sqlite crm ·
hmac unlock route · gated chapter unlock · markdown book preview gate ·
anti-noise form filter · honeypot form filter · honeypot spam filter ·
timing attack filter · disposable email filter · mx validation form ·
rate limiting form · multi-domain lead capture · multilingual lead capture ·
multi-subdomain telemetry · cross-domain telemetry · browser telemetry storage ·
localstorage telemetry · sessionstorage telemetry · indexeddb telemetry ·
cookie telemetry sync · navigation history tracking · visitor uid tracking ·
lead scoring crm · vertical weighting crm · segment tagging crm ·
csv export leads · self-hosted marketing crm · open source crm ·
php crm · sqlite crm · no saas crm · privacy-first crm ·
lead capture without saas · own your email list · self-hosted email list ·
seo geo lead capture · generative engine optimization crm ·
knowledge garden crm · markdown publisher tools · epub publisher tools ·
self-hosted lead capture for publishers · open source lead capture api
</sub>

## Tags

<sub>
lead-capture · self-hosted-crm · segmentation-crm · email-capture · form-capture ·
static-site · spa · jamstack · markdown · epub · ebook-publisher ·
sqlite · sqlite-wal · php · pdo-sqlite · argon2id ·
hmac · hashed-slug · gated-chapter · anti-noise · honeypot ·
rate-limiting · mx-validation · disposable-email · csrf · telemetry ·
navigation-history · visitor-uid · lead-scoring · segment-tags · vertical-weights ·
multi-domain · multilingual · subdomain · csv-export · crm-dashboard ·
open-source-crm · privacy-first · no-saas · knowledge-garden · geo ·
seo · generative-engine-optimization · endure · built-to-last
</sub>

## Part of ENDURE

<p align="center"><a href="https://endure.digital/" title="ENDURE Digital Web Portal"><img src="https://raw.githubusercontent.com/iendure/iendure/refs/heads/main/logo.svg" alt="ENDURE Digital" width="240" /></a></p>

**ENDURE LeVault is built and maintained by [ENDURE](https://endure.digital/)**,
a house of focused, durable tools. Discover the full catalogue at
[endure.digital/brands](https://endure.digital/brands).

<p align="center">
  <a href="https://endure.digital/">Website</a> ·
  <a href="https://endure.digital/brands">ENDURE brands</a> ·
  <a href="https://github.com/iendure">GitHub</a> ·
  <a href="https://contact.endure.digital/">Contact ENDURE Digital</a> ·
  <a href="https://w.endure.digital/">WhatsApp</a>
</p>

## ENDURE Ecosystem

<p align="center">
  <a href="https://endure.digital/en/lab/">Software Lab (EN)</a> ·
  <a href="https://endure.digital/es/lab/">Software Lab (ES)</a> ·
  <a href="https://www.instagram.com/endure.digital/">Instagram</a> ·
  <a href="https://www.facebook.com/endure.digital/">Facebook</a> ·
  <a href="https://www.youtube.com/@endure.digital/">YouTube</a> ·
  <a href="https://www.youtube.com/channel/UCQv4j7F_mHMTt1unTHj_t9Q?sub_confirmation=1">Subscribe</a> ·
  <a href="https://x.com/endure_digital">X</a>
</p>

<sub>© ENDURE (@iendure) — Fernando José Caicedo Albarello · [endure.digital](https://endure.digital/)</sub>
