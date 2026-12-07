<?php
declare(strict_types=1);

function vault_panel_config(): array
{
    $envCfg = getenv('VAULT_PANEL_CONFIG_FILE');
    if (is_string($envCfg) && $envCfg !== '' && is_file($envCfg)) {
        $cfg = require $envCfg;
        if (is_array($cfg)) {
            return $cfg;
        }
    }

    $candidates = [
        dirname(__DIR__, 2) . '/config/vault_config.php',
        dirname(__DIR__) . '/config/vault_config.php',
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            $cfg = require $path;
            if (is_array($cfg)) {
                return $cfg;
            }
        }
    }
    return [];
}

function vault_panel_extract_basic_auth(): array
{
    $user = (string)($_SERVER['PHP_AUTH_USER'] ?? '');
    $pass = (string)($_SERVER['PHP_AUTH_PW'] ?? '');

    if ($user !== '' || $pass !== '') {
        return [$user, $pass];
    }

    $authHeader = (string)(
        $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? ''
    );

    if ($authHeader === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                if (strtolower((string)$k) === 'authorization') {
                    $authHeader = (string)$v;
                    break;
                }
            }
        }
    }

    if (preg_match('/^Basic\s+([A-Za-z0-9+\/=]+)$/i', trim($authHeader), $m)) {
        $decoded = base64_decode($m[1], true);
        if (is_string($decoded) && str_contains($decoded, ':')) {
            [$u, $pw] = explode(':', $decoded, 2);
            return [$u, $pw];
        }
    }

    return ['', ''];
}

function vault_panel_send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Robots-Tag: noindex, nofollow, noarchive', true);
    header('Cache-Control: no-store, no-cache, must-revalidate, private', true);
    header('Pragma: no-cache', true);
    header('X-Content-Type-Options: nosniff', true);
    header('X-Frame-Options: DENY', true);
    header('Referrer-Policy: no-referrer', true);
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()', true);
}

function vault_panel_check_brute_force(string $ip, bool $recordFail = false): void
{
    $dir = dirname(__DIR__, 2) . '/private_storage';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $stateFile = $dir . '/panel_auth_attempts.json';
    $now = time();
    $window = 600;
    $maxFails = 15;
    $lockSecs = 300;

    $data = [];
    if (is_file($stateFile)) {
        $raw = @file_get_contents($stateFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }

    $entry = is_array($data[$ip] ?? null) ? $data[$ip] : ['fails' => [], 'locked_until' => 0];
    $lockedUntil = (int)($entry['locked_until'] ?? 0);
    if ($lockedUntil > $now) {
        http_response_code(429);
        header('Retry-After: ' . ($lockedUntil - $now), true);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Too many failed authentication attempts.\n";
        exit;
    }

    $recent = [];
    foreach (($entry['fails'] ?? []) as $ts) {
        if (is_int($ts) || is_numeric($ts)) {
            if (($now - (int)$ts) <= $window) {
                $recent[] = (int)$ts;
            }
        }
    }

    if ($recordFail) {
        $recent[] = $now;
        if (count($recent) >= $maxFails) {
            $entry['locked_until'] = $now + $lockSecs;
            $recent = [];
        }
    }

    $entry['fails'] = $recent;
    $data[$ip] = $entry;
    @file_put_contents($stateFile, json_encode($data), LOCK_EX);
}

function vault_panel_require_auth(array $cfg): void
{
    vault_panel_send_security_headers();

    $expectedUser = (string)($cfg['admin_user'] ?? '');
    $expectedHash = (string)($cfg['admin_password_hash'] ?? '');

    if ($expectedUser === '' || $expectedHash === '') {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Panel authentication is not configured.\n";
        exit;
    }

    [$providedUser, $providedPass] = vault_panel_extract_basic_auth();

    $userOk = $providedUser !== '' && hash_equals($expectedUser, $providedUser);
    $passOk = $providedPass !== '' && password_verify($providedPass, $expectedHash);

    $clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    vault_panel_check_brute_force($clientIp, false);

    if (!$userOk || !$passOk) {
        vault_panel_check_brute_force($clientIp, true);
        http_response_code(401);
        header('WWW-Authenticate: Basic realm="ENDURE Vault Panel"', true);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Unauthorized\n";
        exit;
    }
}

function vault_panel_ensure_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
        $tmpDir = sys_get_temp_dir();
        if (is_dir($tmpDir) && is_writable($tmpDir)) {
            @session_save_path($tmpDir);
        }
        @session_start();
    }
}

function vault_panel_csrf_token(): string
{
    vault_panel_ensure_session();
    if (empty($_SESSION['vault_panel_csrf']) || !is_string($_SESSION['vault_panel_csrf'])) {
        $_SESSION['vault_panel_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['vault_panel_csrf'];
}

function vault_panel_verify_csrf(?string $token): bool
{
    vault_panel_ensure_session();
    $expected = $_SESSION['vault_panel_csrf'] ?? '';
    if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

function vault_panel_pdo(array $cfg): PDO
{
    $dbPath = (string)($cfg['sqlite_path'] ?? (dirname(__DIR__, 2) . '/private_storage/endure_leads.sqlite'));
    $dir = dirname($dbPath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);

    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA busy_timeout = 5000;');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS leads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL UNIQUE,
            lang TEXT NOT NULL DEFAULT "und",
            status TEXT NOT NULL DEFAULT "active",
            lead_score INTEGER NOT NULL DEFAULT 10,
            segment_tags_json TEXT NOT NULL DEFAULT "[]",
            vertical_weights_json TEXT NOT NULL DEFAULT "{}",
            total_submissions INTEGER NOT NULL DEFAULT 0,
            first_seen_at TEXT NOT NULL DEFAULT "",
            last_seen_at TEXT NOT NULL DEFAULT ""
        );'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS submissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lead_id INTEGER,
            email TEXT NOT NULL DEFAULT "",
            book_slug TEXT NOT NULL DEFAULT "",
            book_title TEXT NOT NULL DEFAULT "",
            book_lang TEXT NOT NULL DEFAULT "",
            source_url TEXT NOT NULL DEFAULT "",
            hashed_slug TEXT NOT NULL DEFAULT "",
            is_noise INTEGER NOT NULL DEFAULT 0,
            noise_reason TEXT NOT NULL DEFAULT "",
            telemetry_json TEXT NOT NULL DEFAULT "",
            created_at TEXT NOT NULL DEFAULT ""
        );'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS panel_views (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            filter_q TEXT NOT NULL DEFAULT "",
            filter_lang TEXT NOT NULL DEFAULT "",
            filter_vertical TEXT NOT NULL DEFAULT "",
            filter_status TEXT NOT NULL DEFAULT "",
            selected_columns_json TEXT NOT NULL DEFAULT "[]",
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        );'
    );

    $viewCols = vault_panel_table_columns($pdo, 'panel_views');
    if ($viewCols !== [] && !in_array('sort_by', $viewCols, true)) {
        $pdo->exec('ALTER TABLE panel_views ADD COLUMN sort_by TEXT NOT NULL DEFAULT "last_seen_at";');
    }
    if ($viewCols !== [] && !in_array('sort_dir', $viewCols, true)) {
        $pdo->exec('ALTER TABLE panel_views ADD COLUMN sort_dir TEXT NOT NULL DEFAULT "desc";');
    }
    return $pdo;
}

function vault_panel_table_columns(PDO $pdo, string $table): array
{
    $stmt = $pdo->query("PRAGMA table_info({$table})");
    $cols = [];
    if ($stmt) {
        foreach ($stmt->fetchAll() as $row) {
            if (!empty($row['name'])) {
                $cols[] = (string)$row['name'];
            }
        }
    }
    return $cols;
}

function vault_panel_pick_col(array $cols, array $candidates): ?string
{
    foreach ($candidates as $c) {
        if (in_array($c, $cols, true)) {
            return $c;
        }
    }
    return null;
}

function vault_panel_parse_verticals_text(string $rawWeights, string $fallbackVerts = ''): string
{
    if ($rawWeights !== '') {
        $decoded = json_decode($rawWeights, true);
        if (is_array($decoded) && $decoded !== []) {
            arsort($decoded);
            $parts = [];
            foreach ($decoded as $k => $v) {
                $label = trim((string)$k);
                if ($label === '') {
                    continue;
                }
                if (is_numeric($v)) {
                    $parts[] = $label . ' (' . (0 + $v) . ')';
                } else {
                    $parts[] = $label;
                }
            }
            if ($parts !== []) {
                return implode(', ', $parts);
            }
        }
    }
    return trim($fallbackVerts);
}

function vault_panel_parse_segments_text(string $rawSegments, string $fallbackSegments = ''): string
{
    if ($rawSegments !== '') {
        $decoded = json_decode($rawSegments, true);
        if (is_array($decoded) && $decoded !== []) {
            $flat = [];
            foreach ($decoded as $item) {
                if (is_scalar($item) && (string)$item !== '') {
                    $flat[] = (string)$item;
                }
            }
            if ($flat !== []) {
                return implode(', ', $flat);
            }
        }
    }
    return trim($fallbackSegments);
}

function vault_panel_detect_country_and_meta(array $lead, ?array $latestSub, ?array $subTel): array
{
    $country = '';
    $metaParts = [];

    foreach (['country', 'country_code', 'geo_country'] as $k) {
        if (!empty($lead[$k]) && is_scalar($lead[$k])) {
            $country = strtoupper(trim((string)$lead[$k]));
            break;
        }
    }

    if ($country === '' && is_array($subTel)) {
        foreach (['country', 'country_code', 'geo_country', 'region_country'] as $k) {
            if (!empty($subTel[$k]) && is_scalar($subTel[$k])) {
                $country = strtoupper(trim((string)$subTel[$k]));
                break;
            }
        }
        if ($country === '' && !empty($subTel['geo']) && is_array($subTel['geo'])) {
            $gCountry = (string)($subTel['geo']['country'] ?? $subTel['geo']['country_code'] ?? '');
            if ($gCountry !== '') {
                $country = strtoupper(trim($gCountry));
            }
        }
    }

    if ($country === '') {
        foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_GEOIP_COUNTRY_CODE'] as $srvKey) {
            if (!empty($_SERVER[$srvKey]) && is_string($_SERVER[$srvKey])) {
                $cc = strtoupper(trim($_SERVER[$srvKey]));
                if (preg_match('/^[A-Z]{2}$/', $cc) && $cc !== 'XX' && $cc !== 'T1') {
                    $country = $cc;
                    break;
                }
            }
        }
    }

    $srcUrl = is_array($latestSub) ? (string)($latestSub['source_url'] ?? '') : '';
    if ($country === '' && $srcUrl !== '') {
        $host = parse_url($srcUrl, PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            if (str_ends_with($host, '.com.co') || str_ends_with($host, '.co')) {
                $country = 'CO';
            } elseif (str_ends_with($host, '.com.de') || str_ends_with($host, '.de')) {
                $country = 'DE';
            }
        }
    }

    if ($country === '') {
        $country = 'UN';
    }

    if (is_array($subTel)) {
        foreach (['tz', 'timezone', 'locale', 'language', 'platform', 'viewport', 'screen'] as $mk) {
            if (!empty($subTel[$mk]) && is_scalar($subTel[$mk])) {
                $metaParts[] = $mk . ':' . trim((string)$subTel[$mk]);
            }
        }
    }
    if (is_array($latestSub) && !empty($latestSub['book_type'])) {
        $metaParts[] = 'type:' . trim((string)$latestSub['book_type']);
    }

    return [
        'country' => $country,
        'metadata' => implode(' | ', array_slice($metaParts, 0, 5)),
    ];
}

function vault_panel_enrich_lead_row(PDO $pdo, array $lead, array $leadCols, array $subCols): array
{
    $cEmail = vault_panel_pick_col($leadCols, ['email', 'lead_email']);
    $cUid = vault_panel_pick_col($leadCols, ['visitor_uid', 'uid', 'visitor_id']);
    $cLang = vault_panel_pick_col($leadCols, ['lang', 'last_book_lang', 'book_lang']);
    $cStatus = vault_panel_pick_col($leadCols, ['status', 'lead_status', 'state']);
    $cScore = vault_panel_pick_col($leadCols, ['lead_score', 'score']);
    $cSubs = vault_panel_pick_col($leadCols, ['total_submissions', 'submissions_count', 'submission_count']);
    $cSegJson = vault_panel_pick_col($leadCols, ['segment_tags_json']);
    $cSegTxt = vault_panel_pick_col($leadCols, ['segments']);
    $cVertJson = vault_panel_pick_col($leadCols, ['vertical_weights_json']);
    $cVertTxt = vault_panel_pick_col($leadCols, ['top_verticals', 'verticals']);
    $cBook = vault_panel_pick_col($leadCols, ['last_book_slug', 'book_slug']);
    $cHash = vault_panel_pick_col($leadCols, ['last_hashed_slug', 'hashed_slug']);
    $cSrc = vault_panel_pick_col($leadCols, ['last_source_url', 'source_url']);
    $cFirst = vault_panel_pick_col($leadCols, ['first_seen_at', 'created_at']);
    $cLast = vault_panel_pick_col($leadCols, ['last_seen_at', 'last_seen', 'updated_at']);

    $email = $cEmail !== null ? (string)($lead[$cEmail] ?? '') : '';
    $leadId = (int)($lead['id'] ?? 0);

    $latestSub = null;
    if ($subCols !== []) {
        $hasLeadId = in_array('lead_id', $subCols, true);
        $hasSubEmail = in_array('email', $subCols, true);
        if ($hasLeadId && $leadId > 0) {
            $st = $pdo->prepare('SELECT * FROM submissions WHERE lead_id = :lid ORDER BY id DESC LIMIT 1');
            $st->execute([':lid' => $leadId]);
            $row = $st->fetch();
            if (is_array($row)) {
                $latestSub = $row;
            }
        }
        if ($latestSub === null && $hasSubEmail && $email !== '') {
            $st = $pdo->prepare('SELECT * FROM submissions WHERE email = :em ORDER BY id DESC LIMIT 1');
            $st->execute([':em' => $email]);
            $row = $st->fetch();
            if (is_array($row)) {
                $latestSub = $row;
            }
        }
    }

    $rawTelStr = is_array($latestSub)
        ? (string)($latestSub['telemetry_json'] ?? $latestSub['raw_meta_json'] ?? '')
        : '';
    $subTel = $rawTelStr !== '' ? json_decode($rawTelStr, true) : null;
    $subTelArr = is_array($subTel) ? $subTel : null;

    $uid = $cUid !== null ? (string)($lead[$cUid] ?? '') : '';
    if ($uid === '' && is_array($latestSub) && !empty($latestSub['visitor_uid'])) {
        $uid = (string)$latestSub['visitor_uid'];
    }
    if ($uid === '' && is_array($subTelArr)) {
        $uid = (string)($subTelArr['visitor_uid'] ?? '');
    }

    $vertsDisplay = vault_panel_parse_verticals_text(
        $cVertJson !== null ? (string)($lead[$cVertJson] ?? '') : '',
        $cVertTxt !== null ? (string)($lead[$cVertTxt] ?? '') : ''
    );

    if ($vertsDisplay === '' && is_array($subTelArr) && !empty($subTelArr['navigation_history']) && is_array($subTelArr['navigation_history'])) {
        $vCounts = [];
        foreach ($subTelArr['navigation_history'] as $step) {
            if (is_array($step) && !empty($step['vertical'])) {
                $vv = trim((string)$step['vertical']);
                $vCounts[$vv] = ($vCounts[$vv] ?? 0) + 1;
            }
        }
        if ($vCounts !== []) {
            arsort($vCounts);
            $parts = [];
            foreach ($vCounts as $k => $cnt) {
                $parts[] = $k . ' (' . $cnt . ')';
            }
            $vertsDisplay = implode(', ', $parts);
        }
    }

    $segsDisplay = vault_panel_parse_segments_text(
        $cSegJson !== null ? (string)($lead[$cSegJson] ?? '') : '',
        $cSegTxt !== null ? (string)($lead[$cSegTxt] ?? '') : ''
    );

    $bookSlug = $cBook !== null ? (string)($lead[$cBook] ?? '') : '';
    if ($bookSlug === '' && is_array($latestSub)) {
        $bookSlug = (string)($latestSub['book_slug'] ?? '');
    }

    $hashedSlug = $cHash !== null ? (string)($lead[$cHash] ?? '') : '';
    if ($hashedSlug === '' && is_array($latestSub)) {
        $hashedSlug = (string)($latestSub['hashed_slug'] ?? '');
    }

    $sourceUrl = $cSrc !== null ? (string)($lead[$cSrc] ?? '') : '';
    if ($sourceUrl === '' && is_array($latestSub)) {
        $sourceUrl = (string)($latestSub['source_url'] ?? '');
    }

    $geoMeta = vault_panel_detect_country_and_meta($lead, $latestSub, $subTelArr);

    return [
        'id' => $leadId,
        'email' => $email,
        'visitor_uid' => $uid,
        'country' => $geoMeta['country'],
        'metadata' => $geoMeta['metadata'],
        'status' => $cStatus !== null ? (string)($lead[$cStatus] ?? 'active') : 'active',
        'lead_score' => $cScore !== null ? (int)($lead[$cScore] ?? 0) : 0,
        'total_submissions' => $cSubs !== null ? (int)($lead[$cSubs] ?? 0) : 0,
        'verticals' => $vertsDisplay,
        'segments' => $segsDisplay,
        'book_slug' => $bookSlug,
        'lang' => $cLang !== null ? (string)($lead[$cLang] ?? '') : '',
        'source_url' => $sourceUrl,
        'hashed_slug' => $hashedSlug,
        'first_seen_at' => $cFirst !== null ? (string)($lead[$cFirst] ?? '') : '',
        'last_seen_at' => $cLast !== null ? (string)($lead[$cLast] ?? '') : '',
    ];
}

function vault_panel_matches_text_filter(string $haystack, string $needle, bool $useRegex): bool
{
    if ($needle === '') {
        return true;
    }
    if ($useRegex) {
        $pattern = (str_starts_with($needle, '/') && str_ends_with($needle, '/') && strlen($needle) > 2)
            ? $needle . 'i'
            : '/' . str_replace('/', '\/', $needle) . '/i';
        $res = @preg_match($pattern, $haystack);
        if ($res === false) {
            return stripos($haystack, $needle) !== false;
        }
        return $res === 1;
    }
    return stripos($haystack, $needle) !== false;
}

function vault_panel_slugify(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : ('view-' . substr(sha1($name), 0, 8));
}

function vault_panel_exportable_columns(): array
{
    return [
        'id' => 'ID',
        'email' => 'Email',
        'country' => 'Country',
        'lang' => 'Language',
        'status' => 'Status',
        'lead_score' => 'Lead Score',
        'total_submissions' => 'Total Submissions',
        'verticals' => 'Verticals',
        'segments' => 'Segments',
        'metadata' => 'Metadata',
        'book_slug' => 'Book Slug',
        'hashed_slug' => 'Unlocked Slug',
        'source_url' => 'Source URL',
        'visitor_uid' => 'Visitor UID',
        'first_seen_at' => 'First Seen (UTC)',
        'last_seen_at' => 'Last Seen (UTC)',
    ];
}

function vault_panel_sanitize_columns(array $requested): array
{
    $allowed = array_keys(vault_panel_exportable_columns());
    $clean = [];
    foreach ($requested as $col) {
        if (is_string($col) && in_array($col, $allowed, true) && !in_array($col, $clean, true)) {
            $clean[] = $col;
        }
    }
    return $clean !== [] ? $clean : $allowed;
}

function vault_panel_safe_cell(mixed $value): string
{
    $str = (string)($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

function vault_panel_render_head(string $title): void
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $svgFavicon = 'data:image/svg+xml,' . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#070b0a"/><path d="M16 18h32v8H25v6h19v7H25v7h23v8H16z" fill="#00e0af"/></svg>'
    );
    echo <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<title>{$safeTitle}</title>
<link rel="icon" type="image/svg+xml" href="{$svgFavicon}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
  --bg: #070b0a;
  --surface: #0e1614;
  --surface-2: #14201d;
  --border: #1e332d;
  --accent: #00e0af;
  --accent-soft: rgba(0, 224, 175, 0.14);
  --text: #f2fbf8;
  --muted: #a6c2b9;
}
* { box-sizing: border-box; }
html { font-size: 18px; }
body {
  margin: 0;
  background: var(--bg);
  color: var(--text);
  font-family: 'Orbitron', ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, sans-serif;
  font-size: 1rem;
  line-height: 1.6;
}
a { color: var(--accent); text-decoration: none; }
a:hover { text-decoration: underline; }
code {
  background: var(--surface-2);
  border: 1px solid var(--border);
  padding: 3px 8px;
  border-radius: 6px;
  font-size: 0.9rem;
  color: var(--accent);
}
.wrap { max-width: 1520px; margin: 0 auto; padding: 22px; }
.topbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 18px 22px;
  background: var(--surface);
  border: 1px solid var(--accent);
  border-radius: 14px;
  margin-bottom: 20px;
}
.topbar-right { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.brand { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 1.25rem; letter-spacing: 0.05em; }
.brand-badge {
  display: inline-flex; align-items: center; justify-content: center;
  width: 42px; height: 42px; border-radius: 10px;
  background: var(--accent-soft); border: 1px solid var(--accent); color: var(--accent);
  font-weight: 800; font-size: 1.05rem;
}
.nav { display: flex; flex-wrap: wrap; gap: 10px; }
.nav a, .tab-link {
  padding: 10px 15px;
  border-radius: 9px;
  border: 1px solid var(--border);
  background: var(--surface-2);
  color: var(--text);
  font-size: 0.95rem;
  font-weight: 600;
}
.nav a.active, .tab-link.active {
  border-color: var(--accent);
  background: var(--accent-soft);
  color: var(--accent);
}
.notif-pin-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px solid var(--accent);
  background: var(--surface-2);
  color: var(--accent);
  font-size: 0.95rem;
  font-weight: 700;
  cursor: pointer;
}
.notif-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 24px;
  height: 24px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--accent);
  color: #05110d;
  font-size: 0.85rem;
  font-weight: 800;
}
.notif-drawer {
  position: fixed;
  top: 86px;
  right: 22px;
  width: min(440px, calc(100vw - 32px));
  max-height: 70vh;
  overflow-y: auto;
  background: var(--surface);
  border: 1px solid var(--accent);
  border-radius: 14px;
  padding: 16px;
  z-index: 950;
  display: none;
  box-shadow: 0 14px 36px rgba(0, 0, 0, 0.65);
}
.notif-drawer.open { display: block; }
.notif-item {
  padding: 10px 12px;
  border-radius: 10px;
  background: var(--surface-2);
  border: 1px solid var(--border);
  margin-bottom: 10px;
  font-size: 0.88rem;
}
.toast-stack {
  position: fixed;
  right: 22px;
  bottom: 22px;
  width: min(420px, calc(100vw - 32px));
  display: flex;
  flex-direction: column;
  gap: 10px;
  z-index: 960;
}
.toast-card {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--accent);
  color: var(--text);
  font-size: 0.92rem;
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.55);
}
.grid-kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(210px, 1fr));
  gap: 16px;
  margin-bottom: 20px;
}
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 20px;
  margin-bottom: 18px;
}
.kpi-lbl { font-size: 0.88rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
.kpi-val { font-size: 2.25rem; font-weight: 800; color: var(--accent); margin-top: 6px; }
.row-gap { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
input, select, button, .btn {
  background: var(--surface-2);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 9px;
  padding: 11px 15px;
  font-size: 0.95rem;
  font-family: inherit;
}
input, select { min-width: 155px; }
button, .btn {
  cursor: pointer;
  border-color: var(--accent);
  background: var(--accent-soft);
  color: var(--accent);
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
button:hover, .btn:hover { background: var(--accent); color: #05110d; text-decoration: none; }
.btn-muted { border-color: var(--border); background: var(--surface-2); color: var(--text); }
.btn-muted:hover { border-color: var(--accent); color: var(--accent); background: var(--surface-2); }
.regex-toggle {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 10px 12px;
  border-radius: 9px;
  border: 1px solid var(--border);
  background: var(--surface-2);
  font-size: 0.88rem;
  cursor: pointer;
}
.regex-toggle input { min-width: 0; width: 16px; height: 16px; margin: 0; }
.table-wrap { width: 100%; overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 0.96rem; }
th, td {
  padding: 14px 13px;
  border-bottom: 1px solid var(--border);
  text-align: left;
  vertical-align: top;
}
th { color: var(--accent); font-weight: 700; background: var(--surface-2); white-space: nowrap; }
th a.sort-link { color: var(--accent); display: inline-flex; align-items: center; gap: 6px; font-weight: 700; }
.view-icon-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 9px;
  border: 1px solid var(--accent);
  background: var(--accent-soft);
  color: var(--accent);
}
.view-icon-btn:hover { background: var(--accent); color: #06120e; text-decoration: none; }
.notice {
  padding: 14px 18px;
  border-radius: 12px;
  border: 1px solid var(--accent);
  background: var(--accent-soft);
  color: var(--text);
  margin-bottom: 18px;
  font-size: 0.96rem;
}
.cols-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 10px;
  margin: 12px 0 16px;
}
.col-opt {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 9px 12px;
  border: 1px solid var(--border);
  border-radius: 9px;
  background: var(--surface-2);
  font-size: 0.9rem;
}
.col-opt input { min-width: 0; width: 16px; height: 16px; margin: 0; }
.vault-footer {
  margin-top: 32px;
  padding: 20px 22px;
  border-top: 1px solid var(--accent);
  background: var(--surface);
  border-radius: 14px;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  color: var(--muted);
  font-size: 0.95rem;
}
@media (max-width: 1100px) {
  .grid-kpis { grid-template-columns: repeat(2, minmax(180px, 1fr)); }
}
@media (max-width: 680px), (max-aspect-ratio: 3/4) {
  html { font-size: 17px; }
  .wrap { padding: 14px; }
  .grid-kpis { grid-template-columns: 1fr; }
  input, select, button, .btn { width: 100%; }
  .row-gap > .btn, .row-gap > button, .view-icon-btn { width: auto; }
}
@media (min-aspect-ratio: 21/9) {
  .wrap { max-width: 1760px; }
}
</style>
</head>
<body>
<div class="wrap">
HTML;
}

function vault_panel_render_notif_ui(string $initialNotice = ''): void
{
    $safeInit = json_encode($initialNotice, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '""';
    echo <<<HTML
<div id="vault-notif-drawer" class="notif-drawer" aria-live="polite">
  <div class="row-gap" style="justify-content:space-between;margin-bottom:10px;">
    <strong style="color:var(--accent);">Notification Log</strong>
    <button type="button" class="btn-muted" onclick="vaultClearNotifLog()">Clear Log</button>
  </div>
  <div id="vault-notif-log-list"><div style="color:var(--muted);">No notifications yet.</div></div>
</div>
<div id="vault-toast-stack" class="toast-stack" aria-live="polite"></div>
<script>
(function() {
  const STORAGE_KEY = 'endure_vault_notif_log_v1';
  function readLog() {
    try {
      const raw = sessionStorage.getItem(STORAGE_KEY) || localStorage.getItem(STORAGE_KEY);
      const parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) { return []; }
  }
  function writeLog(items) {
    try {
      const str = JSON.stringify(items.slice(0, 50));
      sessionStorage.setItem(STORAGE_KEY, str);
      localStorage.setItem(STORAGE_KEY, str);
    } catch (e) {}
  }
  function updateBadge() {
    const badge = document.getElementById('vault-notif-count');
    const items = readLog();
    if (badge) badge.textContent = String(items.length);
  }
  function renderDrawer() {
    const box = document.getElementById('vault-notif-log-list');
    if (!box) return;
    const items = readLog();
    if (!items.length) {
      box.innerHTML = '<div style="color:var(--muted);">No notifications logged.</div>';
      return;
    }
    box.innerHTML = items.map(function(it) {
      return '<div class="notif-item"><div style="color:var(--accent);font-size:0.8rem;">' +
        escapeHtml(it.ts) + '</div><div>' + escapeHtml(it.msg) + '</div></div>';
    }).join('');
  }
  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function(c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  }
  window.vaultPushToast = function(msg, durationMs) {
    if (!msg) return;
    const ms = durationMs || 6500;
    const items = readLog();
    items.unshift({ ts: new Date().toISOString().replace('T', ' ').slice(0, 19) + ' UTC', msg: String(msg) });
    writeLog(items);
    updateBadge();
    renderDrawer();

    const stack = document.getElementById('vault-toast-stack');
    if (!stack) return;
    const toast = document.createElement('div');
    toast.className = 'toast-card';
    toast.innerHTML = '<div>' + escapeHtml(msg) + '</div>' +
      '<button type="button" class="btn-muted" style="padding:6px 10px;" aria-label="Dismiss">&times;</button>';
    const closeBtn = toast.querySelector('button');
    let timer = setTimeout(removeToast, ms);
    function removeToast() {
      clearTimeout(timer);
      if (toast.parentNode) toast.parentNode.removeChild(toast);
    }
    toast.addEventListener('mouseenter', function() { clearTimeout(timer); });
    toast.addEventListener('mouseleave', function() { timer = setTimeout(removeToast, 3500); });
    if (closeBtn) closeBtn.addEventListener('click', removeToast);
    stack.appendChild(toast);
  };
  window.vaultToggleNotifDrawer = function() {
    const drawer = document.getElementById('vault-notif-drawer');
    if (!drawer) return;
    renderDrawer();
    drawer.classList.toggle('open');
  };
  window.vaultClearNotifLog = function() {
    writeLog([]);
    updateBadge();
    renderDrawer();
  };
  updateBadge();
  renderDrawer();
  const initMsg = {$safeInit};
  if (initMsg) {
    window.vaultPushToast(initMsg, 7000);
  }
})();
</script>
HTML;
}

function vault_panel_render_footer(): void
{
    $year = date('Y');
    echo <<<HTML
<footer class="vault-footer">
  <div>
    <strong>ENDURE: Built to last</strong> — <a href="https://endure.digital" target="_blank" rel="noopener noreferrer">endure.digital</a>
  </div>
  <div>&copy; 2011-{$year} ENDURE</div>
</footer>
HTML;
}
