<?php
require __DIR__ . '/db.php';
require_login();

$msg = $err = $_GET['m'] ?? '';

// Fetch links
if (($_SESSION['UserType'] ?? '') === 'Admin') {
    $q = $db->query('
        SELECT r.Code, r.URL, r.UserID, u.UserName
        FROM redirects r
        LEFT JOIN users u ON r.UserID = u.UserID
        ORDER BY r.Code COLLATE NOCASE
    ');
} else {
    $stmt = $db->prepare('
        SELECT r.Code, r.URL, r.UserID, u.UserName
        FROM redirects r
        LEFT JOIN users u ON r.UserID = u.UserID
        WHERE r.UserID = :u
        ORDER BY r.Code COLLATE NOCASE
    ');
    $stmt->bindValue(':u', (int)$_SESSION['UserID'], SQLITE3_INTEGER);
    $q = $stmt->execute();
}

page_header('Dashboard · itty.us');
?>
<div class="row">
  <div class="col-lg-5">
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h5">Add / Update Short Link</h2>
<?php if (!empty($_GET['m'])):
    $msg = $_GET['m'];
    // Detect if the message sounds like an error
    $isError = preg_match('/\b(Sorry|Invalid|Error|Denied|Not available)\b/i', $msg);
    $class = $isError ? 'alert-custom-error' : 'alert alert-success';
?>
  <div class="<?= $class ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
        <form method="post" action="add_link.php" autocomplete="off">
          <?=csrf_field()?>
          <div class="mb-3">
            <label class="form-label">Short Code</label>
            <div class="input-group">
              <span class="input-group-text"><?=htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'itty.us')?>/</span>
              <input name="code" class="form-control" required placeholder="vo">
            </div>
            <div class="form-text">Letters/numbers/dashes only. Case-insensitive.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Destination URL</label>
            <input name="url" type="url" class="form-control" required placeholder="https://vidrine.org">
          </div>
          <button class="btn btn-primary">Save</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h5 mb-3">Your Links<?= ($_SESSION['UserType']==='Admin' ? ' (All Users)' : '') ?></h2>
        <div class="table-responsive">
          <table class="table table-striped table-hover align-middle">
            <thead><tr><th>Code</th><th>Destination</th><th>Owner</th><th style="width:1%"></th></tr></thead>
            <tbody>
            <?php while ($r = $q->fetchArray(SQLITE3_ASSOC)): ?>
              <tr>
                <td><code><?=htmlspecialchars($r['Code'])?></code></td>
                <td class="text-truncate" style="max-width: 380px;">
                  <a href="<?=htmlspecialchars($r['URL'])?>" target="_blank" rel="noopener"><?=htmlspecialchars($r['URL'])?></a>
                </td>
                <td class="text-nowrap"><?= htmlspecialchars($r['UserName'] ?? '—') ?></td>
                <td class="text-nowrap">
                  <form method="post" action="delete_link.php" onsubmit="return confirm('Delete this link?');" class="d-inline">
                    <?=csrf_field()?>
                    <input type="hidden" name="code" value="<?=htmlspecialchars($r['Code'])?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <p class="text-muted small mb-0">To Edit your links, Re-add the same code with a new URL (upsert behavior).</p>
      </div>
    </div>
  </div>
</div>
<?php page_footer(); ?>
