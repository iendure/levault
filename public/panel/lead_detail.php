<?php
declare(strict_types=1);
require_once __DIR__ . '/_vault_panel.php';
require_once dirname(__DIR__, 2) . '/debug/_vault_debug.php';

set_exception_handler(static function (Throwable $ex): void {
    vault_debug_record('error', 'Panel lead_detail exception', [
        'type' => $ex::class,
        'message' => $ex->getMessage(),
        'file' => basename($ex->getFile()),
        'line' => $ex->getLine(),
    ]);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo "Lead detail error logged: " . $ex->getMessage() . "\n";
});

$cfg = vault_panel_config();
vault_panel_require_auth($cfg);
$pdo = vault_panel_pdo($cfg);
$csrfToken = vault_panel_csrf_token();

$leadCols = vault_panel_table_columns($pdo, 'leads');
$subCols = vault_panel_table_columns($pdo, 'submissions');

$leadId = max(0, (int)($_GET['id'] ?? 0));
$flash = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!vault_panel_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo "Invalid CSRF token.\n";
        exit;
    }
    $postedId = (int)($_POST['lead_id'] ?? $leadId);
    $newStatus = (string)($_POST['status'] ?? '');
    $allowedStatuses = ['active', 'engaged', 'customer', 'blocked'];
    if ($postedId > 0 && in_array($newStatus, $allowedStatuses, true) && in_array('status', $leadCols, true)) {
        $sqlUpd = in_array('updated_at', $leadCols, true)
            ? 'UPDATE leads SET status = :status, updated_at = :now WHERE id = :id'
            : 'UPDATE leads SET status = :status WHERE id = :id';
        $paramsUpd = [':status' => $newStatus, ':id' => $postedId];
        if (str_contains($sqlUpd, ':now')) {
            $paramsUpd[':now'] = gmdate('c');
        }
        $stmt = $pdo->prepare($sqlUpd);
        $stmt->execute($paramsUpd);
        $leadId = $postedId;
        $flash = 'Updated lead status to ' . htmlspecialchars($newStatus, ENT_QUOTES, 'UTF-8') . '.';
    }
}

$leadStmt = $pdo->prepare('SELECT * FROM leads WHERE id = :id LIMIT 1');
$leadStmt->execute([':id' => $leadId]);
$rawLead = $leadStmt->fetch();

if (!is_array($rawLead)) {
    http_response_code(404);
    vault_panel_render_head('ENDURE Vault — Lead Not Found');
    echo '<div class="card"><p>Lead not found.</p><p><a href="index.php">Back to Dashboard</a></p></div>';
    vault_panel_render_footer();
    echo '</div></body></html>';
    exit;
}

$lead = vault_panel_enrich_lead_row($pdo, $rawLead, $leadCols, $subCols);

$submissions = [];
if ($subCols !== []) {
    if (in_array('lead_id', $subCols, true)) {
        $subStmt = $pdo->prepare('SELECT * FROM submissions WHERE lead_id = :lid ORDER BY id DESC LIMIT 100');
        $subStmt->execute([':lid' => $leadId]);
        $submissions = $subStmt->fetchAll();
    } elseif (in_array('email', $subCols, true) && $lead['email'] !== '') {
        $subStmt = $pdo->prepare('SELECT * FROM submissions WHERE email = :em ORDER BY id DESC LIMIT 100');
        $subStmt->execute([':em' => $lead['email']]);
        $submissions = $subStmt->fetchAll();
    }
}

vault_panel_render_head('ENDURE Vault — Lead #' . (int)$lead['id']);
?>
<div class="topbar">
  <div class="brand">
    <span class="brand-badge">EV</span>
    <span>FULL LEAD &amp; TELEMETRY INSPECTOR <small style="color:var(--muted);font-weight:400;">#<?= (int)$lead['id'] ?></small></span>
  </div>
  <nav class="nav">
    <a href="index.php?tab=dashboard">Dashboard</a>
    <a href="index.php?tab=records">All Records</a>
    <a href="index.php?tab=views">Saved Tabs CRUD</a>
    <a href="index.php?tab=export">Multi-Format Export</a>
  </nav>
</div>

<?php if ($flash !== ''): ?>
  <div class="notice"><?= $flash ?></div>
<?php endif; ?>

<div class="card">
  <h2 style="margin-top:0;color:var(--accent);"><?= htmlspecialchars($lead['email'], ENT_QUOTES, 'UTF-8') ?></h2>
  <div class="row-gap" style="margin-bottom:12px;">
    <span>Visitor UID: <code><?= htmlspecialchars($lead['visitor_uid'], ENT_QUOTES, 'UTF-8') ?></code></span>
    <span>Status: <code><?= htmlspecialchars($lead['status'], ENT_QUOTES, 'UTF-8') ?></code></span>
    <span>Score: <strong><?= (int)$lead['lead_score'] ?></strong></span>
    <span>Submissions: <strong><?= (int)$lead['total_submissions'] ?></strong></span>
  </div>
  <div class="row-gap" style="margin-bottom:14px;">
    <span>Verticals: <code><?= htmlspecialchars($lead['verticals'], ENT_QUOTES, 'UTF-8') ?></code></span>
    <span>Segments: <code><?= htmlspecialchars($lead['segments'], ENT_QUOTES, 'UTF-8') ?></code></span>
    <span>Book: <code><?= htmlspecialchars($lead['book_slug'], ENT_QUOTES, 'UTF-8') ?></code></span>
    <span>Unlocked Slug: <code><?= htmlspecialchars($lead['hashed_slug'], ENT_QUOTES, 'UTF-8') ?></code></span>
  </div>

  <form method="post" action="lead_detail.php?id=<?= (int)$lead['id'] ?>" class="row-gap">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="lead_id" value="<?= (int)$lead['id'] ?>">
    <label>Update Status:
      <select name="status">
        <?php foreach (['active', 'engaged', 'customer', 'blocked'] as $st): ?>
          <option value="<?= $st ?>" <?= ($lead['status'] === $st) ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="submit">Save Status</button>
  </form>

  <details style="margin-top:14px;">
    <summary style="cursor:pointer;color:var(--accent);font-weight:600;">Raw Lead Record JSON</summary>
    <pre style="margin-top:8px;padding:12px;background:var(--surface-2);border:1px solid var(--border);border-radius:8px;overflow:auto;font-size:0.9rem;"><?= htmlspecialchars((string)json_encode($rawLead, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?></pre>
  </details>
</div>

<div class="card">
  <h3 style="margin-top:0;color:var(--accent);">Captured Browser Telemetry &amp; Submissions (<?= count($submissions) ?>)</h3>
  <?php if ($submissions === []): ?>
    <p style="color:var(--muted);">No submissions recorded for this lead.</p>
  <?php else: foreach ($submissions as $sub):
      $rawTel = (string)($sub['telemetry_json'] ?? $sub['raw_meta_json'] ?? '');
      $decodedTel = $rawTel !== '' ? json_decode($rawTel, true) : null;
      $rawStorage = (string)($sub['storage_sources_json'] ?? '');
      $decodedStorage = $rawStorage !== '' ? json_decode($rawStorage, true) : null;
      if (is_array($decodedTel) && is_array($decodedStorage)) {
          foreach (['cookie', 'localStorage', 'sessionStorage', 'indexedDB'] as $sk) {
              if (!array_key_exists($sk, $decodedTel) && array_key_exists($sk, $decodedStorage)) {
                  $decodedTel[$sk] = $decodedStorage[$sk];
              }
          }
      }
      $navSteps = (is_array($decodedTel) && isset($decodedTel['navigation_history']) && is_array($decodedTel['navigation_history']))
          ? $decodedTel['navigation_history']
          : [];
  ?>
    <div class="card" style="background:var(--surface-2);margin-bottom:14px;">
      <div class="row-gap" style="justify-content:space-between;margin-bottom:8px;">
        <div>
          <strong>Submission #<?= (int)($sub['id'] ?? 0) ?></strong>
          <span>— Book: <code><?= htmlspecialchars((string)($sub['book_slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></span>
          <span>(<code><?= htmlspecialchars((string)($sub['book_lang'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code>)</span>
        </div>
        <div>
          <span>Unlocked: <code><?= htmlspecialchars((string)($sub['hashed_slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></span>
          <span>— Noise: <code><?= !empty($sub['is_noise']) ? htmlspecialchars((string)($sub['noise_reason'] ?? 'noise'), ENT_QUOTES, 'UTF-8') : 'clean' ?></code></span>
        </div>
      </div>

      <div class="row-gap" style="margin-bottom:10px;font-size:0.9rem;">
        <span>Source URL: <code><?= htmlspecialchars((string)($sub['source_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></span>
        <span>Created: <code><?= htmlspecialchars((string)($sub['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></span>
      </div>

      <?php if (is_array($decodedTel)): ?>
        <div class="row-gap" style="margin-bottom:10px;font-size:0.9rem;">
          <span>Storage Flags:</span>
          <?php foreach (['cookie', 'localStorage', 'sessionStorage', 'indexedDB'] as $storeKey):
              $flagVal = array_key_exists($storeKey, $decodedTel) ? (bool)$decodedTel[$storeKey] : false;
          ?>
            <code><?= $storeKey ?>=<?= $flagVal ? 'true' : 'false' ?></code>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($navSteps !== []): ?>
        <div style="margin-bottom:10px;" class="table-wrap">
          <div style="font-size:0.9rem;color:var(--accent);font-weight:600;margin-bottom:6px;">Navigation History Trail (<?= count($navSteps) ?> steps)</div>
          <table>
            <thead>
              <tr><th>#</th><th>Host</th><th>Path</th><th>Vertical</th><th>Kind</th><th>Lang</th><th>Origin Store</th><th>Timestamp</th></tr>
            </thead>
            <tbody>
              <?php foreach ($navSteps as $idx => $st):
                  if (!is_array($st)) { continue; }
              ?>
                <tr>
                  <td><?= (int)$idx + 1 ?></td>
                  <td><code><?= htmlspecialchars((string)($st['host'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                  <td><code><?= htmlspecialchars((string)($st['path'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                  <td><code><?= htmlspecialchars((string)($st['vertical'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                  <td><?= htmlspecialchars((string)($st['kind'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string)($st['lang'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><code><?= htmlspecialchars((string)($st['origin'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                  <td><?= htmlspecialchars((string)($st['ts'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <details>
        <summary style="cursor:pointer;color:var(--accent);font-weight:600;">Full Captured Submission &amp; Telemetry Payload JSON</summary>
        <pre style="margin-top:8px;padding:12px;background:var(--bg);border:1px solid var(--border);border-radius:8px;overflow:auto;font-size:0.88rem;"><?= htmlspecialchars((string)json_encode([
            'submission' => $sub,
            'decoded_telemetry' => $decodedTel,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?></pre>
      </details>
    </div>
  <?php endforeach; endif; ?>
</div>
<?php vault_panel_render_footer(); ?>
</div></body></html>
