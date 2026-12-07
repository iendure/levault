<?php
declare(strict_types=1);
require_once __DIR__ . '/_vault_panel.php';
require_once dirname(__DIR__, 2) . '/debug/_vault_debug.php';

set_exception_handler(static function (Throwable $ex): void {
    vault_debug_record('error', 'Panel submissions export exception', [
        'type' => $ex::class,
        'message' => $ex->getMessage(),
        'file' => basename($ex->getFile()),
        'line' => $ex->getLine(),
    ]);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo "Submissions export error logged: " . $ex->getMessage() . "\n";
});

$cfg = vault_panel_config();
vault_panel_require_auth($cfg);
$pdo = vault_panel_pdo($cfg);

$format = strtolower(trim((string)($_GET['format'] ?? 'csv')));
if (!in_array($format, ['csv', 'tsv', 'json'], true)) {
    $format = 'csv';
}

$scope = strtolower(trim((string)($_GET['scope'] ?? 'filtered')));
$q = trim((string)($_GET['q'] ?? ''));
$useRegex = !empty($_GET['regex']);
$lang = trim((string)($_GET['lang'] ?? ''));
$noiseFilter = strtolower(trim((string)($_GET['noise'] ?? '')));

$subCols = vault_panel_table_columns($pdo, 'submissions');
$orderCol = in_array('id', $subCols, true) ? 'id DESC' : 'rowid DESC';
$rows = $subCols !== [] ? $pdo->query("SELECT * FROM submissions ORDER BY {$orderCol}")->fetchAll() : [];

$filtered = [];
foreach ($rows as $r) {
    if ($scope !== 'all') {
        $rLang = (string)($r['book_lang'] ?? '');
        if ($lang !== '' && strcasecmp($rLang, $lang) !== 0) {
            continue;
        }
        $isNoise = !empty($r['is_noise']) ? 1 : 0;
        if ($noiseFilter === 'clean' && $isNoise !== 0) {
            continue;
        }
        if ($noiseFilter === 'noise' && $isNoise !== 1) {
            continue;
        }
        if ($q !== '') {
            $haystack = implode(' | ', [
                (string)($r['book_slug'] ?? ''),
                (string)($r['book_title'] ?? ''),
                (string)($r['source_host'] ?? ''),
                (string)($r['source_url'] ?? ''),
                (string)($r['hashed_slug'] ?? ''),
                (string)($r['visitor_uid'] ?? ''),
                (string)($r['noise_reason'] ?? ''),
            ]);
            if (!vault_panel_matches_text_filter($haystack, $q, $useRegex)) {
                continue;
            }
        }
    }
    $filtered[] = $r;
}

$cols = [
    'id', 'lead_id', 'is_noise', 'noise_reason', 'source_host',
    'source_url', 'book_slug', 'book_lang', 'book_type',
    'hashed_slug', 'visitor_uid', 'created_at',
];

$stamp = gmdate('Ymd_His');

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"endure_vault_submissions_{$stamp}.json\"");
    $out = [];
    foreach ($filtered as $r) {
        $item = [];
        foreach ($cols as $c) {
            $item[$c] = $r[$c] ?? '';
        }
        $out[] = $item;
    }
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    exit;
}

$delimiter = $format === 'tsv' ? "\t" : ',';
$ext = $format === 'tsv' ? 'tsv' : 'csv';
$mime = $format === 'tsv' ? 'text/tab-separated-values; charset=utf-8' : 'text/csv; charset=utf-8';

header("Content-Type: {$mime}");
header("Content-Disposition: attachment; filename=\"endure_vault_submissions_{$stamp}.{$ext}\"");

$fp = fopen('php://output', 'wb');
if ($fp === false) {
    http_response_code(500);
    exit;
}
fputcsv($fp, $cols, $delimiter, '"', "\\");
foreach ($filtered as $r) {
    $line = [];
    foreach ($cols as $c) {
        $line[] = vault_panel_safe_cell($r[$c] ?? '');
    }
    fputcsv($fp, $line, $delimiter, '"', "\\");
}
fclose($fp);
