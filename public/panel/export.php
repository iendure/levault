<?php
declare(strict_types=1);
require_once __DIR__ . '/_vault_panel.php';
require_once dirname(__DIR__, 2) . '/debug/_vault_debug.php';

set_exception_handler(static function (Throwable $ex): void {
    vault_debug_record('error', 'Panel export exception', [
        'type' => $ex::class,
        'message' => $ex->getMessage(),
        'file' => basename($ex->getFile()),
        'line' => $ex->getLine(),
    ]);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo "Export error logged: " . $ex->getMessage() . "\n";
});

$cfg = vault_panel_config();
vault_panel_require_auth($cfg);
$pdo = vault_panel_pdo($cfg);

$format = strtolower(trim((string)($_GET['format'] ?? 'csv')));
if (!in_array($format, ['csv', 'tsv', 'json'], true)) {
    $format = 'csv';
}

$scope = strtolower(trim((string)($_GET['scope'] ?? 'filtered')));
$emailQ = trim((string)($_GET['email_q'] ?? ($_GET['q'] ?? '')));
$emailRegex = !empty($_GET['email_regex']);
$otherQ = trim((string)($_GET['other_q'] ?? ''));
$otherRegex = !empty($_GET['other_regex']);
$lang = trim((string)($_GET['lang'] ?? ''));
$vertical = trim((string)($_GET['vertical'] ?? ''));
$country = strtoupper(trim((string)($_GET['country'] ?? '')));
$status = trim((string)($_GET['status'] ?? ''));

$rawCols = $_GET['columns'] ?? [];
if (is_string($rawCols)) {
    $rawCols = explode(',', $rawCols);
}
$columns = is_array($rawCols)
    ? vault_panel_sanitize_columns($rawCols)
    : array_keys(vault_panel_exportable_columns());

$leadCols = vault_panel_table_columns($pdo, 'leads');
$subCols = vault_panel_table_columns($pdo, 'submissions');
$colLang = vault_panel_pick_col($leadCols, ['lang', 'last_book_lang', 'book_lang']);
$colStatus = vault_panel_pick_col($leadCols, ['status', 'lead_status', 'state']);
$colLastSeen = vault_panel_pick_col($leadCols, ['last_seen_at', 'last_seen', 'updated_at', 'id']);

$where = [];
$params = [];
if ($scope !== 'all') {
    if ($lang !== '' && $colLang !== null) {
        $where[] = "{$colLang} = :lang";
        $params[':lang'] = $lang;
    }
    if ($status !== '' && $colStatus !== null) {
        $where[] = "{$colStatus} = :status";
        $params[':status'] = $status;
    }
}

$whereSql = $where !== [] ? (' WHERE ' . implode(' AND ', $where)) : '';
$orderSql = ($colLastSeen !== null && $colLastSeen !== 'id') ? "{$colLastSeen} DESC, id DESC" : 'id DESC';
$stmt = $pdo->prepare('SELECT * FROM leads' . $whereSql . ' ORDER BY ' . $orderSql);
$stmt->execute($params);
$rawLeads = $stmt->fetchAll();

$rows = [];
foreach ($rawLeads as $raw) {
    $row = vault_panel_enrich_lead_row($pdo, $raw, $leadCols, $subCols);
    if ($scope !== 'all') {
        if ($emailQ !== '' && !vault_panel_matches_text_filter($row['email'], $emailQ, $emailRegex)) {
            continue;
        }
        if ($country !== '' && strtoupper($row['country']) !== $country) {
            continue;
        }
        if ($vertical !== '' && stripos($row['verticals'], $vertical) === false) {
            continue;
        }
        if ($otherQ !== '') {
            $otherHaystack = implode(' | ', [
                $row['visitor_uid'],
                $row['segments'],
                $row['verticals'],
                $row['book_slug'],
                $row['source_url'],
                $row['country'],
                $row['metadata'],
                $row['lang'],
            ]);
            if (!vault_panel_matches_text_filter($otherHaystack, $otherQ, $otherRegex)) {
                continue;
            }
        }
    }
    $rows[] = $row;
}

$sortBy = (string)($_GET['sort_by'] ?? '');
$sortDir = strtolower((string)($_GET['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
if ($sortBy !== '' && $rows !== []) {
    usort($rows, static function (array $a, array $b) use ($sortBy, $sortDir): int {
        $va = $a[$sortBy] ?? '';
        $vb = $b[$sortBy] ?? '';
        if (is_numeric($va) && is_numeric($vb)) {
            $cmp = ((float)$va <=> (float)$vb);
        } else {
            $cmp = strnatcasecmp((string)$va, (string)$vb);
        }
        return $sortDir === 'asc' ? $cmp : -$cmp;
    });
}

$stamp = gmdate('Ymd_His');

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"endure_vault_leads_{$stamp}.json\"");
    $out = [];
    foreach ($rows as $r) {
        $item = [];
        foreach ($columns as $col) {
            $item[$col] = $r[$col] ?? '';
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
header("Content-Disposition: attachment; filename=\"endure_vault_leads_{$stamp}.{$ext}\"");

$fp = fopen('php://output', 'wb');
if ($fp === false) {
    http_response_code(500);
    exit;
}

fputcsv($fp, $columns, $delimiter, '"', "\\");
foreach ($rows as $r) {
    $line = [];
    foreach ($columns as $col) {
        $line[] = vault_panel_safe_cell($r[$col] ?? '');
    }
    fputcsv($fp, $line, $delimiter, '"', "\\");
}
fclose($fp);
