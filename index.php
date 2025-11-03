<?php
require __DIR__ . '/db.php';

// Requested slug (strip leading slash)
$code = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

// Empty? Show a minimal landing page with Login link
if ($code === '') {
    ?>
    <!doctype html>
    <html lang="en"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>itty.us</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="bg-light">
    <div class="container py-5 text-center">
      <h1 class="display-6">itty.us</h1>
      <p class="lead">Tiny, fast, and under your control.</p>
      <a class="btn btn-primary" href="login.php">Login</a>
    </div>
    </body></html>
    <?php
    exit;
}

// Lookup (case-insensitive)
$stmt = $db->prepare('SELECT URL FROM redirects WHERE lower(Code) = :c');
$stmt->bindValue(':c', strtolower($code), SQLITE3_TEXT);
$row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

if ($row) {
    header('Location: ' . $row['URL'], true, 302);
    exit;
}

http_response_code(404);
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Not found · itty.us</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-5">
  <div class="alert alert-warning">
    <strong>404.</strong> No redirect found for <code><?=htmlspecialchars($code)?></code>.
    <?php if (!empty($_SESSION['UserID'])): ?>
      <a href="dashboard.php" class="alert-link">Create it?</a>
    <?php else: ?>
      <a href="login.php" class="alert-link">Login</a>
    <?php endif; ?>
  </div>
</div>
</body></html>
