<?php
declare(strict_types=1);

/**
 * ============================================================================
 * Project     : endure_lead_vault
 * File        : public/api/capture.php
 * Version     : 1.0
 * Author      : ENDURE (@iendure)
 * Website     : https://endure.digital
 * GitHub      : https://github.com/iendure
 * YouTube     : https://www.youtube.com/@endure.digital
 * Description : Secure, rate-limited, anti-noise lead ingestion API backed by
 *               SQLite (WAL mode). Accepts JSON or form POST payloads containing
 *               lead email, book context, and client storage/cookie telemetry.
 * ============================================================================
 */

// ---------------------------------------------------------------------------
// 1. Load Configuration & Bootstrap SQLite
// ---------------------------------------------------------------------------

$configPath = __DIR__ . '/../../config/vault_config.php';
if (!is_file($configPath)) {
    $configPath = __DIR__ . '/../../config/vault_config.example.php';
}
/** @var array<string, mixed> $cfg */
$cfg = require $configPath;

function respond_json(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function extract_host_from_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    $host = parse_url($url, PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        // Handle bare hostname strings
        $candidate = preg_replace('#^https?://#i', '', $url);
        $candidate = explode('/', (string)$candidate, 2)[0];
        $host = explode(':', $candidate, 2)[0];
    }
    return strtolower(trim($host, '.'));
}

function is_allowed_host(string $host, array $allowedRootDomains): bool
{
    if ($host === '') {
        return false;
    }
    foreach ($allowedRootDomains as $root) {
        $root = strtolower(trim((string)$root, '.'));
        if ($root === '') {
            continue;
        }
        if ($host === $root || str_ends_with($host, '.' . $root)) {
            return true;
        }
    }
    return false;
}

function get_client_ip(): string
{
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['HTTP_X_REAL_IP'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '',
    ];
    foreach ($candidates as $ip) {
        $ip = trim((string)$ip);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return $ip;
        }
    }
    return '0.0.0.0';
}

function hash_ip_daily(string $ip, string $pepper): string
{
    $day = gmdate('Y-m-d');
    return hash('sha256', $day . '|' . $ip . '|' . $pepper);
}

function init_sqlite(string $dbPath): PDO
{
    $dir = dirname($dbPath);
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Unable to create SQLite storage directory.');
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA synchronous = NORMAL;');
    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS leads (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    lang TEXT NOT NULL DEFAULT 'und',
    status TEXT NOT NULL DEFAULT 'active',
    lead_score INTEGER NOT NULL DEFAULT 10,
    segment_tags_json TEXT NOT NULL DEFAULT '[]',
    vertical_weights_json TEXT NOT NULL DEFAULT '{}',
    total_submissions INTEGER NOT NULL DEFAULT 0,
    first_seen_at TEXT NOT NULL,
    last_seen_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS submissions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lead_id INTEGER,
    is_noise INTEGER NOT NULL DEFAULT 0,
    noise_reason TEXT,
    source_host TEXT NOT NULL,
    source_url TEXT NOT NULL,
    source_path TEXT NOT NULL,
    book_slug TEXT NOT NULL,
    book_title TEXT NOT NULL DEFAULT '',
    book_lang TEXT NOT NULL DEFAULT 'und',
    book_type TEXT NOT NULL DEFAULT 'non-fiction',
    book_genres_json TEXT NOT NULL DEFAULT '[]',
    hashed_slug TEXT NOT NULL,
    visitor_uid TEXT NOT NULL DEFAULT '',
    storage_sources_json TEXT NOT NULL DEFAULT '[]',
    ip_hash TEXT NOT NULL,
    user_agent TEXT NOT NULL DEFAULT '',
    raw_meta_json TEXT NOT NULL DEFAULT '{}',
    created_at TEXT NOT NULL,
    FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS navigation_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    submission_id INTEGER NOT NULL,
    lead_id INTEGER,
    step_order INTEGER NOT NULL,
    host TEXT NOT NULL,
    path TEXT NOT NULL,
    vertical TEXT NOT NULL DEFAULT '',
    node_kind TEXT NOT NULL DEFAULT '',
    lang TEXT NOT NULL DEFAULT '',
    origin_store TEXT NOT NULL DEFAULT 'cookie',
    visited_at TEXT NOT NULL,
    FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_submissions_ip_created ON submissions(ip_hash, created_at);
CREATE INDEX IF NOT EXISTS idx_submissions_lead_created ON submissions(lead_id, created_at);
CREATE INDEX IF NOT EXISTS idx_nav_lead_id ON navigation_events(lead_id);
CREATE INDEX IF NOT EXISTS idx_leads_status ON leads(status);
SQL);

    return $pdo;
}

// ---------------------------------------------------------------------------
// 2. Method, Payload Size & Origin / CORS Validation
// ---------------------------------------------------------------------------

$allowedRoots = is_array($cfg['allowed_root_domains'] ?? null) ? $cfg['allowed_root_domains'] : [];
$originHeader = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
$refererHeader = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
$requestHost = extract_host_from_url($originHeader !== '' ? $originHeader : $refererHeader);

if ($originHeader !== '' && is_allowed_host($requestHost, $allowedRoots)) {
    header('Access-Control-Allow-Origin: ' . $originHeader);
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Endure-Signature, X-Endure-Timestamp');
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond_json(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

$maxBytes = (int)($cfg['max_payload_bytes'] ?? 65536);
$rawBody = file_get_contents('php://input');
if (!is_string($rawBody) || $rawBody === '' || strlen($rawBody) > $maxBytes) {
    respond_json(413, ['ok' => false, 'error' => 'invalid_or_oversized_payload']);
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
$input = [];
if (str_contains($contentType, 'application/json')) {
    $decoded = json_decode($rawBody, true);
    if (!is_array($decoded)) {
        respond_json(400, ['ok' => false, 'error' => 'malformed_json']);
    }
    $input = $decoded;
} else {
    parse_str($rawBody, $parsed);
    if (is_array($parsed) && $parsed !== []) {
        $input = $parsed;
    } else {
        $input = $_POST;
    }
}

$requireOrigin = !((bool)($cfg['allow_missing_origin_with_valid_hmac'] ?? false));
if ($requireOrigin && !is_allowed_host($requestHost, $allowedRoots)) {
    respond_json(403, ['ok' => false, 'error' => 'forbidden_origin']);
}

// ---------------------------------------------------------------------------
// 3. Extract Fields & Anti-Noise / Anti-Bot Checks
// ---------------------------------------------------------------------------

$emailRaw = trim((string)($input['email'] ?? ''));
$email = strtolower($emailRaw);
$honeypot = trim((string)($input['website_url'] ?? $input['hp_field'] ?? ''));
$bookSlug = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($input['book_slug'] ?? ''));
$bookSlug = substr((string)$bookSlug, 0, 128);
$bookTitle = mb_substr(trim((string)($input['book_title'] ?? '')), 0, 255);
$bookLang = strtolower(preg_replace('/[^a-zA-Z-]/', '', (string)($input['book_lang'] ?? 'und')) ?: 'und');
$bookType = in_array(strtolower((string)($input['book_type'] ?? '')), ['fiction', 'non-fiction'], true)
    ? strtolower((string)$input['book_type'])
    : 'non-fiction';

$sourceUrl = mb_substr(trim((string)($input['source_url'] ?? $refererHeader)), 0, 1024);
$sourceHost = extract_host_from_url($sourceUrl);
if ($sourceHost === '' && $requestHost !== '') {
    $sourceHost = $requestHost;
}
$sourcePath = mb_substr((string)(parse_url($sourceUrl, PHP_URL_PATH) ?: '/'), 0, 512);

$visitorUid = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($input['visitor_uid'] ?? ''));
$visitorUid = substr((string)$visitorUid, 0, 128);

$formRenderedAt = (float)($input['rendered_at'] ?? 0);
$clientSignature = trim((string)($input['signature'] ?? ($_SERVER['HTTP_X_ENDURE_SIGNATURE'] ?? '')));
$clientNonce = trim((string)($input['nonce'] ?? ''));

$ipHash = hash_ip_daily(get_client_ip(), (string)($cfg['ip_hash_pepper'] ?? 'default_pepper'));
$userAgent = mb_substr(trim((string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 400);
$nowIso = gmdate('c');
$nowTs = microtime(true);

try {
    $pdo = init_sqlite((string)$cfg['sqlite_path']);
} catch (Throwable $e) {
    respond_json(500, ['ok' => false, 'error' => 'storage_unavailable']);
}

$noiseReason = null;

// Honeypot check
if ($honeypot !== '') {
    $noiseReason = 'honeypot_triggered';
}

// Timing check (too fast = bot/script)
$minSec = (float)($cfg['min_interaction_seconds'] ?? 1.5);
$maxSkew = (float)($cfg['max_future_skew_seconds'] ?? 120);
$maxAge = (float)($cfg['max_token_age_seconds'] ?? 86400);
if ($noiseReason === null && $formRenderedAt > 0) {
    // Support milliseconds or seconds
    $renderedSec = $formRenderedAt > 1e11 ? ($formRenderedAt / 1000.0) : $formRenderedAt;
    $elapsed = $nowTs - $renderedSec;
    if ($renderedSec > ($nowTs + $maxSkew)) {
        $noiseReason = 'timestamp_in_future';
    } elseif ($elapsed < $minSec) {
        $noiseReason = 'submitted_too_fast';
    } elseif ($elapsed > $maxAge) {
        $noiseReason = 'stale_form_token';
    }
}

// Optional HMAC verification if signature is supplied or enforced
$hmacSecret = (string)($cfg['hmac_secret'] ?? '');
if ($noiseReason === null && $hmacSecret !== '' && $hmacSecret !== 'REPLACE_WITH_64_CHAR_RANDOM_HEX_SECRET') {
    if ($clientSignature !== '') {
        $baseString = $bookSlug . '|' . $sourceHost . '|' . (string)(int)$formRenderedAt . '|' . $clientNonce;
        $expectedSig = hash_hmac('sha256', $baseString, $hmacSecret);
        if (!hash_equals($expectedSig, $clientSignature)) {
            $noiseReason = 'invalid_hmac_signature';
        }
    }
}

// Email validation & disposable check
$emailDomain = '';
if ($noiseReason === null) {
    if ($email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $noiseReason = 'invalid_email_format';
    } else {
        $parts = explode('@', $email, 2);
        $emailDomain = $parts[1] ?? '';
        $disposable = array_map('strtolower', (array)($cfg['disposable_domains'] ?? []));
        if ($emailDomain === '' || in_array($emailDomain, $disposable, true)) {
            $noiseReason = 'disposable_email_domain';
        } elseif (!checkdnsrr($emailDomain, 'MX') && !checkdnsrr($emailDomain, 'A')) {
            $noiseReason = 'domain_no_mx_or_a';
        }
    }
}

// Rate limit by IP hash (last 10 minutes)
if ($noiseReason === null) {
    $ipLimit = (int)($cfg['rate_limit_ip_per_10min'] ?? 8);
    $cutoffIp = gmdate('c', time() - 600);
    $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM submissions WHERE ip_hash = :ip_hash AND created_at >= :cutoff AND is_noise = 0');
    $stmt->execute([':ip_hash' => $ipHash, ':cutoff' => $cutoffIp]);
    if ((int)($stmt->fetchColumn() ?: 0) >= $ipLimit) {
        $noiseReason = 'rate_limit_ip_exceeded';
    }
}

// Rate limit by email (last 1 hour)
if ($noiseReason === null) {
    $emailLimit = (int)($cfg['rate_limit_email_per_1hr'] ?? 5);
    $cutoffEmail = gmdate('c', time() - 3600);
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS cnt FROM submissions s
         JOIN leads l ON l.id = s.lead_id
         WHERE l.email = :email AND s.created_at >= :cutoff AND s.is_noise = 0'
    );
    $stmt->execute([':email' => $email, ':cutoff' => $cutoffEmail]);
    if ((int)($stmt->fetchColumn() ?: 0) >= $emailLimit) {
        $noiseReason = 'rate_limit_email_exceeded';
    }
}

// ---------------------------------------------------------------------------
// 4. Parse Telemetry (Cookies, localStorage, sessionStorage, IndexedDB)
// ---------------------------------------------------------------------------

$telemetry = is_array($input['telemetry'] ?? null) ? $input['telemetry'] : [];
$storageSources = [];
foreach (['cookie', 'localStorage', 'sessionStorage', 'indexedDB'] as $srcKey) {
    if (!empty($telemetry[$srcKey])) {
        $storageSources[] = $srcKey;
    }
}

$rawHistory = [];
if (is_array($input['navigation_history'] ?? null)) {
    $rawHistory = $input['navigation_history'];
} elseif (is_array($telemetry['navigation_history'] ?? null)) {
    $rawHistory = $telemetry['navigation_history'];
} elseif (is_string($input['navigation_history'] ?? null) && ($input['navigation_history'] ?? '') !== '') {
    $decodedHist = json_decode($input['navigation_history'], true);
    if (is_array($decodedHist)) {
        $rawHistory = $decodedHist;
    }
}

$maxHist = (int)($cfg['max_history_items'] ?? 25);
$cleanHistory = [];
$verticalWeights = [];
$seenPaths = [];

foreach (array_slice($rawHistory, 0, $maxHist) as $idx => $item) {
    if (!is_array($item)) {
        continue;
    }
    $hHost = extract_host_from_url((string)($item['host'] ?? $item['url'] ?? $sourceHost));
    $hPath = mb_substr(trim((string)($item['path'] ?? '/')), 0, 512);
    if ($hPath === '') {
        $hPath = (string)(parse_url((string)($item['url'] ?? ''), PHP_URL_PATH) ?: '/');
    }
    $hVert = strtolower(preg_replace('/[^a-z0-9_-]/', '', (string)($item['vertical'] ?? '')) ?: '');
    $hKind = strtolower(preg_replace('/[^a-z0-9_-]/', '', (string)($item['kind'] ?? $item['node_kind'] ?? '')) ?: '');
    $hLang = strtolower(preg_replace('/[^a-zA-Z-]/', '', (string)($item['lang'] ?? '')) ?: '');
    $hStore = preg_replace('/[^a-zA-Z]/', '', (string)($item['origin'] ?? $item['store'] ?? 'cookie')) ?: 'cookie';
    $hTime = mb_substr(trim((string)($item['ts'] ?? $item['visited_at'] ?? $nowIso)), 0, 64);

    // Infer vertical from URL structure like /en/topics/vertical/geo/ or /en/learn/domaining/
    if ($hVert === '' && $hPath !== '') {
        if (preg_match('#/topics/vertical/([a-z0-9_-]+)#i', $hPath, $m)) {
            $hVert = strtolower($m[1]);
        } elseif (preg_match('#/learn/([a-z0-9_-]+)#i', $hPath, $m)) {
            $hVert = strtolower($m[1]);
        }
    }

    if ($hVert !== '') {
        $verticalWeights[$hVert] = ($verticalWeights[$hVert] ?? 0) + 1;
    }

    $dedupKey = $hHost . '|' . $hPath;
    if (!isset($seenPaths[$dedupKey])) {
        $seenPaths[$dedupKey] = true;
    }

    $cleanHistory[] = [
        'step_order' => count($cleanHistory) + 1,
        'host' => $hHost,
        'path' => $hPath,
        'vertical' => $hVert,
        'node_kind' => $hKind,
        'lang' => $hLang,
        'origin_store' => $hStore,
        'visited_at' => $hTime,
    ];
}

// Include current source_path vertical inference as well
if ($sourcePath !== '') {
    if (preg_match('#/topics/vertical/([a-z0-9_-]+)#i', $sourcePath, $m)) {
        $v = strtolower($m[1]);
        $verticalWeights[$v] = ($verticalWeights[$v] ?? 0) + 2;
    } elseif (preg_match('#/learn/([a-z0-9_-]+)#i', $sourcePath, $m)) {
        $v = strtolower($m[1]);
        $verticalWeights[$v] = ($verticalWeights[$v] ?? 0) + 2;
    }
}

$genresList = [];
if (is_array($input['book_genres'] ?? null)) {
    foreach ($input['book_genres'] as $g) {
        $gs = mb_substr(trim((string)$g), 0, 64);
        if ($gs !== '') {
            $genresList[] = $gs;
        }
    }
}

// Compute hashed-slug for Chapter 1 unlock
$slugSalt = (string)($cfg['hashed_slug_salt'] ?? 'default_slug_salt');
$slugPrefix = (string)($cfg['hashed_slug_prefix'] ?? '/read/');
$slugKey = $bookSlug !== '' ? $bookSlug : md5($sourceUrl);
$hashedToken = substr(hash_hmac('sha256', $slugKey . '|' . $bookLang, $slugSalt), 0, 24);
$hashedSlug = rtrim($slugPrefix, '/') . '/' . $hashedToken . '/';

// ---------------------------------------------------------------------------
// 5. Persist Submission, Navigation History & Segment Lead
// ---------------------------------------------------------------------------

try {
    $pdo->beginTransaction();

    $leadId = null;
    $segmentTags = [];

    if ($noiseReason === null) {
        $selectLead = $pdo->prepare('SELECT * FROM leads WHERE email = :email LIMIT 1');
        $selectLead->execute([':email' => $email]);
        $existingLead = $selectLead->fetch();

        if ($existingLead) {
            $leadId = (int)$existingLead['id'];
            $prevWeights = json_decode((string)$existingLead['vertical_weights_json'], true);
            if (is_array($prevWeights)) {
                foreach ($prevWeights as $k => $v) {
                    $verticalWeights[$k] = ($verticalWeights[$k] ?? 0) + (int)$v;
                }
            }
            arsort($verticalWeights);

            $newSubCount = (int)$existingLead['total_submissions'] + 1;
            $newScore = (int)$existingLead['lead_score'] + 10 + min(20, count($cleanHistory));

            $segmentTags = ['returning_lead'];
            if ($newSubCount >= 2) {$segmentTags[] = 'multi_book_reader';
            }
            if (count($cleanHistory) >= 4) {$segmentTags[] = 'deep_garden_explorer';
            }
            $topVerticals = array_slice(array_keys($verticalWeights), 0, 3);
            foreach ($topVerticals as$tv) {
                $segmentTags[] = 'vertical:' .$tv;
            }
            $segmentTags = array_values(array_unique($segmentTags));

            $updLead = $pdo->prepare(
                'UPDATE leads
                 SET lang = :lang,
                     lead_score = :score,
                     segment_tags_json = :tags,
                     vertical_weights_json = :weights,
                     total_submissions = :subs,
                     last_seen_at = :now
                 WHERE id = :id'
            );$updLead->execute([
                ':lang' => $bookLang,
                ':score' => $newScore,
                ':tags' => json_encode($segmentTags, JSON_UNESCAPED_UNICODE),
                ':weights' => json_encode($verticalWeights, JSON_UNESCAPED_UNICODE),
                ':subs' => $newSubCount,
                ':now' => $nowIso,
                ':id' => $leadId,
            ]);
        } else {
            arsort($verticalWeights);$segmentTags = ['new_lead'];
            if (count($cleanHistory) >= 4) {$segmentTags[] = 'deep_garden_explorer';
            }
            foreach (array_slice(array_keys($verticalWeights), 0, 3) as$tv) {
                $segmentTags[] = 'vertical:' .$tv;
            }
            $segmentTags = array_values(array_unique($segmentTags));

            $insLead = $pdo->prepare(
                'INSERT INTO leads (
                    email, lang, status, lead_score, segment_tags_json,
                    vertical_weights_json, total_submissions, first_seen_at, last_seen_at
                 ) VALUES (
                    :email, :lang, :status, :score, :tags,
                    :weights, 1, :now, :now
                 )'
            );$insLead->execute([
                ':email' => $email,
                ':lang' => $bookLang,
                ':status' => 'active',
                ':score' => 15 + min(20, count($cleanHistory)),
                ':tags' => json_encode($segmentTags, JSON_UNESCAPED_UNICODE),
                ':weights' => json_encode($verticalWeights, JSON_UNESCAPED_UNICODE),
                ':now' => $nowIso,
            ]);
            $leadId = (int)$pdo->lastInsertId();
        }
    }

    $insSub =$pdo->prepare(
        'INSERT INTO submissions (
            lead_id, is_noise, noise_reason, source_host, source_url, source_path,
            book_slug, book_title, book_lang, book_type, book_genres_json,
            hashed_slug, visitor_uid, storage_sources_json, ip_hash, user_agent,
            raw_meta_json, created_at
         ) VALUES (
            :lead_id, :is_noise, :noise_reason, :source_host, :source_url, :source_path,
            :book_slug, :book_title, :book_lang, :book_type, :book_genres_json,
            :hashed_slug, :visitor_uid, :storage_sources_json, :ip_hash, :user_agent,
            :raw_meta_json, :created_at
         )'
    );

    $rawMeta = [
        'telemetry_keys' => array_keys($telemetry),
        'cookie_present' => !empty($telemetry['cookie']),
        'local_storage_present' => !empty($telemetry['localStorage']),
        'session_storage_present' => !empty($telemetry['sessionStorage']),
        'indexed_db_present' => !empty($telemetry['indexedDB']),
        'utm' => is_array($input['utm'] ?? null) ? $input['utm'] : [],
        'referrer' => $refererHeader,
    ];

    $insSub->execute([
        ':lead_id' => $leadId,
        ':is_noise' => $noiseReason !== null ? 1 : 0,
        ':noise_reason' => $noiseReason,
        ':source_host' => $sourceHost,
        ':source_url' => $sourceUrl,
        ':source_path' => $sourcePath,
        ':book_slug' => $bookSlug,
        ':book_title' => $bookTitle,
        ':book_lang' => $bookLang,
        ':book_type' => $bookType,
        ':book_genres_json' => json_encode($genresList, JSON_UNESCAPED_UNICODE),
        ':hashed_slug' => $hashedSlug,
        ':visitor_uid' => $visitorUid,
        ':storage_sources_json' => json_encode($storageSources, JSON_UNESCAPED_UNICODE),
        ':ip_hash' => $ipHash,
        ':user_agent' => $userAgent,
        ':raw_meta_json' => json_encode($rawMeta, JSON_UNESCAPED_UNICODE),
        ':created_at' => $nowIso,
    ]);

    $submissionId = (int)$pdo->lastInsertId();

    if ($cleanHistory !== []) {
        $insNav =$pdo->prepare(
            'INSERT INTO navigation_events (
                submission_id, lead_id, step_order, host, path,
                vertical, node_kind, lang, origin_store, visited_at
             ) VALUES (
                :submission_id, :lead_id, :step_order, :host, :path,
                :vertical, :node_kind, :lang, :origin_store, :visited_at
             )'
        );
        foreach ($cleanHistory as $ev) {$insNav->execute([
                ':submission_id' => $submissionId,
                ':lead_id' => $leadId,
                ':step_order' => $ev['step_order'],
                ':host' => $ev['host'],
                ':path' => $ev['path'],
                ':vertical' => $ev['vertical'],
                ':node_kind' => $ev['node_kind'],
                ':lang' => $ev['lang'],
                ':origin_store' => $ev['origin_store'],
                ':visited_at' => $ev['visited_at'],
            ]);
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {$pdo->rollBack();
    }
    respond_json(500, ['ok' => false, 'error' => 'persist_failed']);
}

// Honeypot / noise responses return silent 200 without unlocking real slug
if ($noiseReason !== null) {
    if ($honeypot !== '') {
        respond_json(200, [
            'ok' => true,
            'unlocked' => true,
            'hashed_slug' => '/read/preview/',
        ]);
    }
    respond_json(422, [
        'ok' => false,
        'error' => $noiseReason,
    ]);
}

respond_json(200, [
    'ok' => true,
    'unlocked' => true,
    'hashed_slug' => $hashedSlug,
    'segments' => $segmentTags,
    'top_verticals' => array_slice(array_keys($verticalWeights), 0, 3),
]);
