<?php
declare(strict_types=1);
require_once __DIR__ . '/_vault_panel.php';
require_once dirname(__DIR__, 2) . '/debug/_vault_debug.php';

set_exception_handler(static function (Throwable $ex): void {
    vault_debug_record('error', 'Panel unhandled exception', [
        'type' => $ex::class,
        'message' => $ex->getMessage(),
        'file' => basename($ex->getFile()),
        'line' => $ex->getLine(),
    ]);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo "Panel error logged: " . $ex->getMessage() . " (" . basename($ex->getFile()) . ":" . $ex->getLine() . ")\n";
});

$cfg = vault_panel_config();
vault_panel_require_auth($cfg);
$pdo = vault_panel_pdo($cfg);
$csrfToken = vault_panel_csrf_token();
$allColumns = vault_panel_exportable_columns();

$leadCols = vault_panel_table_columns($pdo, 'leads');
$subCols = vault_panel_table_columns($pdo, 'submissions');

$colLang = vault_panel_pick_col($leadCols, ['lang', 'last_book_lang', 'book_lang']);
$colStatus = vault_panel_pick_col($leadCols, ['status', 'lead_status', 'state']);
$colScore = vault_panel_pick_col($leadCols, ['lead_score', 'score']);
$colLastSeen = vault_panel_pick_col($leadCols, ['last_seen_at', 'last_seen', 'updated_at', 'id']);
$colNoise = vault_panel_pick_col($subCols, ['is_noise', 'noise']);

$flash = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!vault_panel_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo "Invalid CSRF token.\n";
        exit;
    }

    $action = (string)($_POST['panel_action'] ?? '');
    $now = gmdate('c');

    if ($action === 'save_view') {
        $viewId = (int)($_POST['view_id'] ?? 0);
        $name = trim((string)($_POST['view_name'] ?? ''));
        if ($name !== '') {
            $slug = vault_panel_slugify($name);
            $fq = trim((string)($_POST['view_q'] ?? ''));
            $flang = trim((string)($_POST['view_lang'] ?? ''));
            $fvert = trim((string)($_POST['view_vertical'] ?? ''));
            $fstatus = trim((string)($_POST['view_status'] ?? ''));
            $vSortBy = (string)($_POST['view_sort_by'] ?? 'last_seen_at');
            if (!array_key_exists($vSortBy, $allColumns)) {
                $vSortBy = 'last_seen_at';
            }
            $vSortDir = strtolower((string)($_POST['view_sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
            $cols = vault_panel_sanitize_columns($_POST['view_columns'] ?? array_keys($allColumns));
            $colsJson = json_encode($cols, JSON_UNESCAPED_SLASHES) ?: '[]';

            if ($viewId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE panel_views
                     SET name = :name, slug = :slug, filter_q = :fq, filter_lang = :flang, filter_vertical = :fvert, filter_status = :fstatus, sort_by = :sort_by, sort_dir = :sort_dir, selected_columns_json = :cols, updated_at = :now
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':name' => $name,
                    ':slug' => $slug,
                    ':fq' => $fq,
                    ':flang' => $flang,
                    ':fvert' => $fvert,
                    ':fstatus' => $fstatus,
                    ':sort_by' => $vSortBy,
                    ':sort_dir' => $vSortDir,
                    ':cols' => $colsJson,
                    ':now' => $now,
                    ':id' => $viewId,
                ]);
                $flash = 'Updated tab view: ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO panel_views (name, slug, filter_q, filter_lang, filter_vertical, filter_status, sort_by, sort_dir, selected_columns_json, created_at, updated_at)
                     VALUES (:name, :slug, :fq, :flang, :fvert, :fstatus, :sort_by, :sort_dir, :cols, :now, :now)'
                );
                $stmt->execute([
                    ':name' => $name,
                    ':slug' => $slug,
                    ':fq' => $fq,
                    ':flang' => $flang,
                    ':fvert' => $fvert,
                    ':fstatus' => $fstatus,
                    ':sort_by' => $vSortBy,
                    ':sort_dir' => $vSortDir,
                    ':cols' => $colsJson,
                    ':now' => $now,
                ]);
                $flash = 'Created tab view: ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            }
        }
    } elseif ($action === 'delete_view') {
        $viewId = (int)($_POST['view_id'] ?? 0);
        if ($viewId > 0) {
            $stmt = $pdo->prepare('DELETE FROM panel_views WHERE id = :id');
            $stmt->execute([':id' => $viewId]);
            $flash = 'Deleted saved tab view #' . $viewId . '.';
        }
    }
}

$views = $pdo->query('SELECT * FROM panel_views ORDER BY id ASC')->fetchAll();

$editViewId = (int)($_GET['edit_view'] ?? 0);
$editingView = null;
if ($editViewId > 0) {
    foreach ($views as $v) {
        if ((int)$v['id'] === $editViewId) {
            $editingView = $v;
            break;
        }
    }
}

$activeTab = (string)($_GET['tab'] ?? 'dashboard');
$activeView = null;
if (str_starts_with($activeTab, 'view:')) {
    $targetSlug = substr($activeTab, 5);
    foreach ($views as $v) {
        if ($v['slug'] === $targetSlug) {
            $activeView = $v;
            break;
        }
    }
}

$emailQ = trim((string)($_GET['email_q'] ?? ($_GET['q'] ?? ($activeView['filter_q'] ?? ''))));
$emailRegex = !empty($_GET['email_regex']);
$otherQ = trim((string)($_GET['other_q'] ?? ''));
$otherRegex = !empty($_GET['other_regex']);
$lang = trim((string)($_GET['lang'] ?? ($activeView['filter_lang'] ?? '')));
$vertical = trim((string)($_GET['vertical'] ?? ($activeView['filter_vertical'] ?? '')));
$country = strtoupper(trim((string)($_GET['country'] ?? '')));
$status = trim((string)($_GET['status'] ?? ($activeView['filter_status'] ?? '')));

$defaultSortBy = (string)($activeView['sort_by'] ?? 'last_seen_at');
$defaultSortDir = (string)($activeView['sort_dir'] ?? 'desc');
$sortBy = (string)($_GET['sort_by'] ?? $defaultSortBy);
$allowedSortKeys = array_keys($allColumns);
if (!in_array($sortBy, $allowedSortKeys, true)) {
    $sortBy = 'last_seen_at';
}
$sortDir = strtolower((string)($_GET['sort_dir'] ?? $defaultSortDir)) === 'asc' ? 'asc' : 'desc';

$defaultCols = array_keys($allColumns);
if ($activeView !== null && !empty($activeView['selected_columns_json'])) {
    $decoded = json_decode((string)$activeView['selected_columns_json'], true);
    if (is_array($decoded)) {
        $defaultCols = vault_panel_sanitize_columns($decoded);
    }
}
$selectedExportCols = isset($_GET['export_columns']) && is_array($_GET['export_columns'])
    ? vault_panel_sanitize_columns($_GET['export_columns'])
    : $defaultCols;

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($lang !== '' && $colLang !== null) {
    $where[] = "{$colLang} = :lang";
    $params[':lang'] = $lang;
}
if ($status !== '' && $colStatus !== null) {
    $where[] = "{$colStatus} = :status";
    $params[':status'] = $status;
}
$whereSql = $where !== [] ? (' WHERE ' . implode(' AND ', $where)) : '';

$totalLeads = $leadCols !== [] ? (int)$pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn() : 0;
$totalSubs = $subCols !== [] ? (int)$pdo->query('SELECT COUNT(*) FROM submissions')->fetchColumn() : 0;
$noiseSubs = ($colNoise !== null)
    ? (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE {$colNoise} = 1")->fetchColumn()
    : 0;
$avgScore = ($colScore !== null)
    ? round((float)$pdo->query("SELECT COALESCE(AVG({$colScore}), 0) FROM leads")->fetchColumn(), 1)
    : 0.0;

$orderSql = ($colLastSeen !== null && $colLastSeen !== 'id') ? "{$colLastSeen} DESC, id DESC" : 'id DESC';
$stmtAll = $pdo->prepare('SELECT * FROM leads' . $whereSql . ' ORDER BY ' . $orderSql);
$stmtAll->execute($params);
$rawMatched = $stmtAll->fetchAll();

$langOptions = [];
$verticalOptions = [];
$countryOptions = [];
$statusOptions = ['active', 'engaged', 'customer', 'blocked'];

$enrichedAll = [];
foreach ($rawMatched as $raw) {
    $row = vault_panel_enrich_lead_row($pdo, $raw, $leadCols, $subCols);
    if ($row['lang'] !== '' && !in_array($row['lang'], $langOptions, true)) {
        $langOptions[] = $row['lang'];
    }
    if ($row['country'] !== '' && !in_array($row['country'], $countryOptions, true)) {
        $countryOptions[] = $row['country'];
    }
    if ($row['status'] !== '' && !in_array($row['status'], $statusOptions, true)) {
        $statusOptions[] = $row['status'];
    }
    if ($row['verticals'] !== '') {
        foreach (explode(',', $row['verticals']) as $vp) {
            $vName = trim(preg_replace('/\s*\([^)]*\)/', '', $vp) ?? $vp);
            if ($vName !== '' && !in_array($vName, $verticalOptions, true)) {
                $verticalOptions[] = $vName;
            }
        }
    }
    $enrichedAll[] = $row;
}
sort($langOptions);
sort($verticalOptions);
sort($countryOptions);

$enrichedMatched = [];
$verticalStats = [];
foreach ($enrichedAll as $row) {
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

    if ($row['verticals'] !== '') {
        foreach (explode(',', $row['verticals']) as $vp) {
            $vName = trim(preg_replace('/\s*\([^)]*\)/', '', $vp) ?? $vp);
            if ($vName !== '') {
                $verticalStats[$vName] = ($verticalStats[$vName] ?? 0) + 1;
            }
        }
    }
    $enrichedMatched[] = $row;
}
arsort($verticalStats);
$bookStats = [];
foreach ($enrichedAll as $rAll) {
    if ($rAll['book_slug'] !== '') {
        $bookStats[$rAll['book_slug']] = ($bookStats[$rAll['book_slug']] ?? 0) + 1;
    }
}
arsort($bookStats);
$noiseRate = $totalSubs > 0 ? round(($noiseSubs / $totalSubs) * 100, 1) : 0.0;

usort($enrichedMatched, static function (array $a, array $b) use ($sortBy, $sortDir): int {
    $va = $a[$sortBy] ?? '';
    $vb = $b[$sortBy] ?? '';
    if (is_numeric($va) && is_numeric($vb)) {
        $cmp = ((float)$va <=> (float)$vb);
    } else {
        $cmp = strnatcasecmp((string)$va, (string)$vb);
    }
    return $sortDir === 'asc' ? $cmp : -$cmp;
});

$filteredCount = count($enrichedMatched);
$totalPages = max(1, (int)ceil($filteredCount / $perPage));
$leads = array_slice($enrichedMatched, $offset, $perPage);

$colsCsvParam = urlencode(implode(',', $selectedExportCols));
$filterQueryBase = 'tab=' . urlencode($activeTab)
    . '&email_q=' . urlencode($emailQ)
    . ($emailRegex ? '&email_regex=1' : '')
    . '&other_q=' . urlencode($otherQ)
    . ($otherRegex ? '&other_regex=1' : '')
    . '&lang=' . urlencode($lang)
    . '&vertical=' . urlencode($vertical)
    . '&country=' . urlencode($country)
    . '&status=' . urlencode($status)
    . '&sort_by=' . urlencode($sortBy)
    . '&sort_dir=' . urlencode($sortDir);

$exportQueryBase = 'scope=filtered'
    . '&email_q=' . urlencode($emailQ)
    . ($emailRegex ? '&email_regex=1' : '')
    . '&other_q=' . urlencode($otherQ)
    . ($otherRegex ? '&other_regex=1' : '')
    . '&lang=' . urlencode($lang)
    . '&vertical=' . urlencode($vertical)
    . '&country=' . urlencode($country)
    . '&status=' . urlencode($status)
    . '&sort_by=' . urlencode($sortBy)
    . '&sort_dir=' . urlencode($sortDir)
    . '&columns=' . $colsCsvParam;

$sortUrl = static function (string $colKey) use ($filterQueryBase, $sortBy, $sortDir): string {
    $nextDir = ($sortBy === $colKey && $sortDir === 'asc') ? 'desc' : 'asc';
    $baseWithoutSort = preg_replace('/&(sort_by|sort_dir)=[^&]*/', '', $filterQueryBase) ?? $filterQueryBase;
    return '?' . $baseWithoutSort . '&sort_by=' . urlencode($colKey) . '&sort_dir=' . $nextDir;
};

$sortMarker = static function (string $colKey) use ($sortBy, $sortDir): string {
    if ($sortBy !== $colKey) {
        return '↕';
    }
    return $sortDir === 'asc' ? '↑' : '↓';
};

vault_panel_render_head('ENDURE Vault — Panel');
?>
<div class="topbar">
  <div class="brand">
    <span class="brand-badge">EV</span>
    <span>ENDURE VAULT <small style="color:var(--muted);font-weight:400;">/panel</small></span>
  </div>
  <div class="topbar-right">
    <nav class="nav">
      <a href="?tab=dashboard" class="<?= $activeTab === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="?tab=records" class="<?= $activeTab === 'records' ? 'active' : '' ?>">All Records</a>
      <a href="?tab=views" class="<?= $activeTab === 'views' ? 'active' : '' ?>">Saved Tabs CRUD (<?= count($views) ?>)</a>
      <a href="?tab=export" class="<?= $activeTab === 'export' ? 'active' : '' ?>">Multi-Format Export</a>
    </nav>
    <button type="button" class="notif-pin-btn" onclick="vaultToggleNotifDrawer()" title="Notification Log & Pin" aria-label="Notification Log">
      <span>📌</span>
      <span>Alerts</span>
      <span id="vault-notif-count" class="notif-badge">0</span>
    </button>
  </div>
</div>

<?php vault_panel_render_notif_ui($flash); ?>

<div class="row-gap" style="margin-bottom:16px;">
  <a class="tab-link <?= $activeTab === 'records' ? 'active' : '' ?>" href="?tab=records">Tab: All Leads</a>
  <?php foreach ($views as $v):
      $vTabKey = 'view:' . $v['slug'];
  ?>
    <a class="tab-link <?= $activeTab === $vTabKey ? 'active' : '' ?>" href="?tab=<?= urlencode($vTabKey) ?>">
      <?= htmlspecialchars((string)$v['name'], ENT_QUOTES, 'UTF-8') ?>
    </a>
  <?php endforeach; ?>
  <a class="tab-link" href="?tab=views">+ New Filter Tab</a>
</div>

<div class="grid-kpis">
  <div class="card"><div class="kpi-lbl">Total Leads</div><div class="kpi-val"><?= $totalLeads ?></div></div>
  <div class="card"><div class="kpi-lbl">Total Submissions</div><div class="kpi-val"><?= $totalSubs ?></div></div>
  <div class="card"><div class="kpi-lbl">Avg Lead Score</div><div class="kpi-val"><?= $avgScore ?></div></div>
  <div class="card"><div class="kpi-lbl">Filtered Matches</div><div class="kpi-val"><?= $filteredCount ?></div></div>
</div>

<?php if ($activeTab === 'views'):
    $editCols = array_keys($allColumns);
    if ($editingView !== null && !empty($editingView['selected_columns_json'])) {
        $decEdit = json_decode((string)$editingView['selected_columns_json'], true);
        if (is_array($decEdit)) {
            $editCols = vault_panel_sanitize_columns($decEdit);
        }
    }
?>
  <div class="card">
    <h2 style="margin-top:0;color:var(--accent);"><?= $editingView !== null ? 'Edit Saved Tab View #' . (int)$editingView['id'] : 'Create Saved Filtered Tab View (CRUD)' ?></h2>
    <form method="post" action="?tab=views">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="panel_action" value="save_view">
      <input type="hidden" name="view_id" value="<?= (int)($editingView['id'] ?? 0) ?>">
      <div class="row-gap">
        <input type="text" name="view_name" value="<?= htmlspecialchars((string)($editingView['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Tab Name" required>
        <input type="text" name="view_q" value="<?= htmlspecialchars((string)($editingView['filter_q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Email / filter query">
        <select name="view_lang">
          <option value="">All Languages</option>
          <?php foreach ($langOptions as $lo): ?>
            <option value="<?= htmlspecialchars($lo, ENT_QUOTES, 'UTF-8') ?>" <?= ((string)($editingView['filter_lang'] ?? '') === $lo) ? 'selected' : '' ?>><?= htmlspecialchars($lo, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
        <select name="view_vertical">
          <option value="">All Verticals</option>
          <?php foreach ($verticalOptions as $vo): ?>
            <option value="<?= htmlspecialchars($vo, ENT_QUOTES, 'UTF-8') ?>" <?= ((string)($editingView['filter_vertical'] ?? '') === $vo) ? 'selected' : '' ?>><?= htmlspecialchars($vo, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
        <select name="view_status">
          <?php $curVStatus = (string)($editingView['filter_status'] ?? ''); ?>
          <option value="" <?= $curVStatus === '' ? 'selected' : '' ?>>All Statuses</option>
          <?php foreach ($statusOptions as $st): ?>
            <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= $curVStatus === $st ? 'selected' : '' ?>><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit"><?= $editingView !== null ? 'Update Tab View' : 'Save Tab View' ?></button>
        <?php if ($editingView !== null): ?>
          <a class="btn btn-muted" href="?tab=views">Cancel Edit</a>
        <?php endif; ?>
      </div>
      <div class="row-gap" style="margin-top:12px;">
        <button type="button" class="btn-muted" onclick="vaultToggleCols(true)">Select All Columns</button>
        <button type="button" class="btn-muted" onclick="vaultToggleCols(false)">Deselect All Columns</button>
      </div>
      <div class="cols-grid" id="vault-cols-box">
        <?php foreach ($allColumns as $colKey => $colLabel):
            $isChecked = in_array($colKey, $editCols, true) ? 'checked' : '';
        ?>
          <label class="col-opt">
            <input type="checkbox" class="vault-col-cb" name="view_columns[]" value="<?= htmlspecialchars($colKey, ENT_QUOTES, 'UTF-8') ?>" <?= $isChecked ?>>
            <span><?= htmlspecialchars($colLabel, ENT_QUOTES, 'UTF-8') ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </form>

    <div class="table-wrap" style="margin-top:14px;">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Name</th><th>Slug</th><th>Filters</th><th>Updated (UTC)</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($views as $v): ?>
            <tr>
              <td><?= (int)$v['id'] ?></td>
              <td><a href="?tab=<?= urlencode('view:' . $v['slug']) ?>"><?= htmlspecialchars((string)$v['name'], ENT_QUOTES, 'UTF-8') ?></a></td>
              <td><code><?= htmlspecialchars((string)$v['slug'], ENT_QUOTES, 'UTF-8') ?></code></td>
              <td>
                q=<code><?= htmlspecialchars((string)$v['filter_q'], ENT_QUOTES, 'UTF-8') ?></code>
                lang=<code><?= htmlspecialchars((string)$v['filter_lang'], ENT_QUOTES, 'UTF-8') ?></code>
                vert=<code><?= htmlspecialchars((string)$v['filter_vertical'], ENT_QUOTES, 'UTF-8') ?></code>
                status=<code><?= htmlspecialchars((string)$v['filter_status'], ENT_QUOTES, 'UTF-8') ?></code>
              </td>
              <td><?= htmlspecialchars((string)$v['updated_at'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="row-gap">
                <a class="btn btn-muted" href="?tab=views&edit_view=<?= (int)$v['id'] ?>">Edit</a>
                <form method="post" action="?tab=views" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="panel_action" value="delete_view">
                  <input type="hidden" name="view_id" value="<?= (int)$v['id'] ?>">
                  <button type="submit" class="btn-muted">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'export'): ?>
  <div class="card">
    <h2 style="margin-top:0;color:var(--accent);">Export Leads (CSV, TSV, JSON)</h2>
    <form method="get" action="export.php">
      <div class="row-gap">
        <label>Format:
          <select name="format">
            <option value="csv">CSV</option>
            <option value="tsv">TSV</option>
            <option value="json">JSON</option>
          </select>
        </label>
        <label>Scope:
          <select name="scope">
            <option value="filtered">Filtered / Active View</option>
            <option value="all">All Records (Unfiltered)</option>
          </select>
        </label>
        <input type="text" name="email_q" value="<?= htmlspecialchars($emailQ, ENT_QUOTES, 'UTF-8') ?>" placeholder="Email filter">
        <label class="regex-toggle"><input type="checkbox" name="email_regex" value="1" <?= $emailRegex ? 'checked' : '' ?>><span>Email Regex</span></label>
        <input type="text" name="other_q" value="<?= htmlspecialchars($otherQ, ENT_QUOTES, 'UTF-8') ?>" placeholder="Other fields filter">
        <label class="regex-toggle"><input type="checkbox" name="other_regex" value="1" <?= $otherRegex ? 'checked' : '' ?>><span>Other Regex</span></label>
      </div>

      <div class="row-gap" style="margin-top:12px;">
        <button type="button" class="btn-muted" onclick="vaultToggleCols(true)">Select All Columns</button>
        <button type="button" class="btn-muted" onclick="vaultToggleCols(false)">Deselect All Columns</button>
      </div>

      <div class="cols-grid" id="vault-cols-box">
        <?php foreach ($allColumns as $colKey => $colLabel):
            $checked = in_array($colKey, $selectedExportCols, true) ? 'checked' : '';
        ?>
          <label class="col-opt">
            <input type="checkbox" class="vault-col-cb" name="columns[]" value="<?= htmlspecialchars($colKey, ENT_QUOTES, 'UTF-8') ?>" <?= $checked ?>>
            <span><?= htmlspecialchars($colLabel, ENT_QUOTES, 'UTF-8') ?></span>
          </label>
        <?php endforeach; ?>
      </div>

      <button type="submit">Download Export</button>
    </form>
  </div>

  <div class="card">
    <h2 style="margin-top:0;color:var(--accent);">Export Submissions Level (CSV, TSV, JSON)</h2>
    <form method="get" action="export_submissions.php" class="row-gap">
      <select name="format">
        <option value="csv">CSV</option>
        <option value="tsv">TSV</option>
        <option value="json">JSON</option>
      </select>
      <select name="scope">
        <option value="filtered">Filtered</option>
        <option value="all">All Submissions</option>
      </select>
      <select name="noise">
        <option value="">All (Clean + Noise)</option>
        <option value="clean">Clean Only</option>
        <option value="noise">Noise Only</option>
      </select>
      <input type="text" name="lang" value="<?= htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') ?>" placeholder="Lang" style="width:100px;">
      <input type="text" name="q" placeholder="Book / host / slug / uid">
      <label class="regex-toggle"><input type="checkbox" name="regex" value="1"><span>Regex</span></label>
      <button type="submit">Download Submissions</button>
    </form>
  </div>

<?php else: ?>
  <?php if ($activeTab === 'dashboard'): ?>
    <div class="card">
      <h2 style="margin-top:0;color:var(--accent);">Dashboard Overview &amp; Distribution</h2>
      <div class="row-gap" style="align-items:flex-start;">
        <div style="flex:1;min-width:260px;">
          <div style="color:var(--accent);font-weight:700;margin-bottom:8px;">Top Verticals</div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Vertical</th><th>Leads</th></tr></thead>
              <tbody>
                <?php if ($verticalStats === []): ?>
                  <tr><td colspan="2" style="color:var(--muted);">No verticals recorded yet. Run CMS simulation cases.</td></tr>
                <?php else: foreach ($verticalStats as $vKey => $vCnt): ?>
                  <tr>
                    <td><code><?= htmlspecialchars((string)$vKey, ENT_QUOTES, 'UTF-8') ?></code></td>
                    <td><?= (int)$vCnt ?></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div style="flex:1;min-width:250px;">
          <div style="color:var(--accent);font-weight:700;margin-bottom:8px;">Top Books &amp; Noise Rate (<?= $noiseRate ?>%)</div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Book Slug</th><th>Leads</th></tr></thead>
              <tbody>
                <?php if ($bookStats === []): ?>
                  <tr><td colspan="2" style="color:var(--muted);">No book slugs yet.</td></tr>
                <?php else: foreach (array_slice($bookStats, 0, 6, true) as $bKey => $bCnt): ?>
                  <tr>
                    <td><code><?= htmlspecialchars((string)$bKey, ENT_QUOTES, 'UTF-8') ?></code></td>
                    <td><?= (int)$bCnt ?></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div style="flex:1;min-width:240px;">
          <div style="color:var(--accent);font-weight:700;margin-bottom:8px;">Countries &amp; Languages</div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Country</th><th>Languages</th></tr></thead>
              <tbody>
                <tr>
                  <td><code><?= htmlspecialchars(implode(', ', $countryOptions ?: ['UN']), ENT_QUOTES, 'UTF-8') ?></code></td>
                  <td><code><?= htmlspecialchars(implode(', ', $langOptions ?: ['und']), ENT_QUOTES, 'UTF-8') ?></code></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="card">
    <form method="get" action="" id="vault-filter-form">
      <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="sort_by" value="<?= htmlspecialchars($sortBy, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="sort_dir" value="<?= htmlspecialchars($sortDir, ENT_QUOTES, 'UTF-8') ?>">

      <div class="row-gap" style="margin-bottom:12px;">
        <input type="text" name="email_q" value="<?= htmlspecialchars($emailQ, ENT_QUOTES, 'UTF-8') ?>" placeholder="Filter email">
        <label class="regex-toggle"><input type="checkbox" name="email_regex" value="1" <?= $emailRegex ? 'checked' : '' ?>><span>Email Regex</span></label>

        <input type="text" name="other_q" value="<?= htmlspecialchars($otherQ, ENT_QUOTES, 'UTF-8') ?>" placeholder="Filter segments, verticals, slug, meta">
        <label class="regex-toggle"><input type="checkbox" name="other_regex" value="1" <?= $otherRegex ? 'checked' : '' ?>><span>Other Regex</span></label>

        <select name="country">
          <option value="">All Countries</option>
          <?php foreach ($countryOptions as $co): ?>
            <option value="<?= htmlspecialchars($co, ENT_QUOTES, 'UTF-8') ?>" <?= $country === $co ? 'selected' : '' ?>><?= htmlspecialchars($co, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>

        <select name="lang">
          <option value="">All Languages</option>
          <?php foreach ($langOptions as $lo): ?>
            <option value="<?= htmlspecialchars($lo, ENT_QUOTES, 'UTF-8') ?>" <?= $lang === $lo ? 'selected' : '' ?>><?= htmlspecialchars($lo, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>

        <select name="vertical">
          <option value="">All Verticals</option>
          <?php foreach ($verticalOptions as $vo): ?>
            <option value="<?= htmlspecialchars($vo, ENT_QUOTES, 'UTF-8') ?>" <?= $vertical === $vo ? 'selected' : '' ?>><?= htmlspecialchars($vo, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>

        <select name="status">
          <option value="">All Statuses</option>
          <?php foreach ($statusOptions as $st): ?>
            <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $st ? 'selected' : '' ?>><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>

        <button type="submit">Apply Filters</button>
        <a class="btn btn-muted" href="?tab=<?= urlencode($activeTab) ?>">Reset</a>
      </div>

      <details style="margin-top:8px;">
        <summary style="cursor:pointer;color:var(--accent);font-weight:700;">Export Column Selection &amp; Quick Download (CSV / TSV / JSON)</summary>
        <div class="row-gap" style="margin-top:10px;">
          <button type="button" class="btn-muted" onclick="vaultToggleCols(true)">Select All</button>
          <button type="button" class="btn-muted" onclick="vaultToggleCols(false)">Deselect All</button>
          <button type="button" onclick="vaultTriggerExport('csv')">Export CSV</button>
          <button type="button" onclick="vaultTriggerExport('tsv')">Export TSV</button>
          <button type="button" onclick="vaultTriggerExport('json')">Export JSON</button>
        </div>
        <div class="cols-grid" id="vault-cols-box">
          <?php foreach ($allColumns as $colKey => $colLabel):
              $checked = in_array($colKey, $selectedExportCols, true) ? 'checked' : '';
          ?>
            <label class="col-opt">
              <input type="checkbox" class="vault-col-cb" name="export_columns[]" value="<?= htmlspecialchars($colKey, ENT_QUOTES, 'UTF-8') ?>" <?= $checked ?>>
              <span><?= htmlspecialchars($colLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </details>
    </form>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>View</th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('id'), ENT_QUOTES, 'UTF-8') ?>">ID <?= $sortMarker('id') ?></a></th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('email'), ENT_QUOTES, 'UTF-8') ?>">Email <?= $sortMarker('email') ?></a></th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('country'), ENT_QUOTES, 'UTF-8') ?>">Country <?= $sortMarker('country') ?></a></th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('status'), ENT_QUOTES, 'UTF-8') ?>">Status <?= $sortMarker('status') ?></a></th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('lead_score'), ENT_QUOTES, 'UTF-8') ?>">Score <?= $sortMarker('lead_score') ?></a></th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('total_submissions'), ENT_QUOTES, 'UTF-8') ?>">Subs <?= $sortMarker('total_submissions') ?></a></th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('verticals'), ENT_QUOTES, 'UTF-8') ?>">Verticals, Segments &amp; Meta <?= $sortMarker('verticals') ?></a></th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('book_slug'), ENT_QUOTES, 'UTF-8') ?>">Book / Unlocked <?= $sortMarker('book_slug') ?></a></th>
            <th><a class="sort-link" href="<?= htmlspecialchars($sortUrl('last_seen_at'), ENT_QUOTES, 'UTF-8') ?>">Last Seen <?= $sortMarker('last_seen_at') ?></a></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($leads === []): ?>
            <tr><td colspan="10" style="color:var(--muted);">No matching leads found.</td></tr>
          <?php else: foreach ($leads as $lead): ?>
            <tr>
              <td>
                <a class="view-icon-btn" href="lead_detail.php?id=<?= (int)$lead['id'] ?>" title="View Lead #<?= (int)$lead['id'] ?>" aria-label="View Lead #<?= (int)$lead['id'] ?>">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </a>
              </td>
              <td><?= (int)$lead['id'] ?></td>
              <td>
                <div><strong><?= htmlspecialchars($lead['email'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                <?php if ($lead['lang'] !== ''): ?>
                  <small style="color:var(--muted);">Lang: <code><?= htmlspecialchars($lead['lang'], ENT_QUOTES, 'UTF-8') ?></code></small>
                <?php endif; ?>
              </td>
              <td><code><?= htmlspecialchars($lead['country'], ENT_QUOTES, 'UTF-8') ?></code></td>
              <td><code><?= htmlspecialchars($lead['status'], ENT_QUOTES, 'UTF-8') ?></code></td>
              <td><strong><?= (int)$lead['lead_score'] ?></strong></td>
              <td><?= (int)$lead['total_submissions'] ?></td>
              <td>
                <div><?= $lead['verticals'] !== '' ? '<code>' . htmlspecialchars($lead['verticals'], ENT_QUOTES, 'UTF-8') . '</code>' : '<span style="color:var(--muted);">—</span>' ?></div>
                <?php if ($lead['segments'] !== ''): ?>
                  <div style="margin-top:4px;font-size:0.86rem;color:var(--muted);"><?= htmlspecialchars($lead['segments'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($lead['metadata'] !== ''): ?>
                  <div style="margin-top:4px;font-size:0.82rem;color:var(--accent);"><?= htmlspecialchars($lead['metadata'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div><?= htmlspecialchars($lead['book_slug'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php if ($lead['hashed_slug'] !== ''): ?>
                  <code><?= htmlspecialchars($lead['hashed_slug'], ENT_QUOTES, 'UTF-8') ?></code>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($lead['last_seen_at'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <div class="row-gap" style="margin-top:14px;justify-content:space-between;">
      <span style="color:var(--muted);">Page <?= $page ?> of <?= $totalPages ?> (<?= $filteredCount ?> leads, noise submissions: <?= $noiseSubs ?>)</span>
      <div class="row-gap">
        <?php if ($page > 1): ?>
          <a class="btn btn-muted" href="?<?= $filterQueryBase ?>&page=<?= $page - 1 ?>">Previous</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
          <a class="btn btn-muted" href="?<?= $filterQueryBase ?>&page=<?= $page + 1 ?>">Next</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<script>
function vaultToggleCols(checked) {
  document.querySelectorAll('.vault-col-cb').forEach(function(cb) {
    cb.checked = checked;
  });
}
function vaultTriggerExport(fmt) {
  const form = document.getElementById('vault-filter-form');
  const params = new URLSearchParams();
  params.set('format', fmt);
  params.set('scope', 'filtered');
  if (form) {
    ['email_q', 'other_q', 'country', 'lang', 'vertical', 'status', 'sort_by', 'sort_dir'].forEach(function(name) {
      const el = form.querySelector('[name="' + name + '"]');
      if (el && el.value) params.set(name, el.value);
    });
    ['email_regex', 'other_regex'].forEach(function(cbName) {
      const cb = form.querySelector('[name="' + cbName + '"]');
      if (cb && cb.checked) params.set(cbName, '1');
    });
  }
  const chosen = [];
  document.querySelectorAll('.vault-col-cb:checked').forEach(function(cb) {
    chosen.push(cb.value);
  });
  if (chosen.length > 0) {
    params.set('columns', chosen.join(','));
  }
  if (window.vaultPushToast) {
    window.vaultPushToast('Starting ' + fmt.toUpperCase() + ' export with ' + (chosen.length || 'all') + ' columns...', 6000);
  }
  window.location.href = 'export.php?' + params.toString();
}
</script>
<?php vault_panel_render_footer(); ?>
</div></body></html>
