<?php
// db.php — shared bootstrap
declare(strict_types=1);
session_start();

$dbPath = __DIR__ . '/redirects.db';

try {
    $db = new SQLite3($dbPath, SQLITE3_OPEN_CREATE | SQLITE3_OPEN_READWRITE);
} catch (Exception $e) {
    http_response_code(500);
    exit("DB open failed: " . htmlspecialchars($e->getMessage()));
}

// Safety first
$db->exec('PRAGMA journal_mode=WAL;');
$db->exec('PRAGMA foreign_keys=ON;');

// Simple auth helpers
function require_login(): void {
    if (empty($_SESSION['UserID'])) {
        header('Location: login.php');
        exit;
    }
}
function require_admin(): void {
    require_login();
    if (($_SESSION['UserType'] ?? '') !== 'Admin') {
        http_response_code(403);
        exit('Access denied.');
    }
}

// CSRF helpers
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function csrf_field(): string {
    $t = htmlspecialchars($_SESSION['csrf'], ENT_QUOTES);
    return "<input type='hidden' name='csrf' value='{$t}'>";
}
function check_csrf(): void {
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(400);
        exit('Bad CSRF token.');
    }
}

// Small helper: output Users link only for Admins
function nav_users_button(): string {
    if (($_SESSION['UserType'] ?? '') === 'Admin') {
        return '<a class="btn btn-outline-light btn-sm me-2" href="register.php">Users</a>';
    }
    return '';
}

// Bootstrap header/footer (Bootstrap 5 via CDN)
function page_header(string $title = 'itty.us'): void {
    $t = htmlspecialchars($title);
    echo <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$t}</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.alert-custom-error {
  background-color: #f8d7da;   /* light red background */
  color: #842029;              /* dark red text */
  border: 1px solid #f5c2c7;   /* subtle red border */
  padding: 0.5rem 1rem;
  border-radius: 0.25rem;
  margin-bottom: 1rem;
}
.alert-success {
  padding: 0.5rem 1rem;
  border-radius: 0.25rem;
}

</style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">itty.us</a>
    <div class="d-flex">
      <a class="btn btn-outline-light btn-sm me-2" href="dashboard.php">Dashboard</a>
HTML;

    // Conditionally insert the Users button
    echo nav_users_button();

    echo <<<HTML
      <a class="btn btn-outline-info btn-sm me-2" href="profile.php">My Profile</a>
      <a class="btn btn-warning btn-sm" href="logout.php">Logout</a>
    </div>
  </div>
</nav>
<div class="container my-4">
HTML;
}

function page_footer(): void {
    echo <<<HTML
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
HTML;
}
