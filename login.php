<?php
require __DIR__ . '/db.php';

// If already logged in, bounce to dashboard
if (!empty($_SESSION['UserID'])) {
    header('Location: dashboard.php');
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');

    $stmt = $db->prepare('SELECT UserID, UserName, UserEmail, UserPassword, UserType FROM users WHERE UserEmail = :e');
    $stmt->bindValue(':e', $email, SQLITE3_TEXT);
    $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if ($row && password_verify($pass, $row['UserPassword'])) {
        $_SESSION['UserID']   = (int)$row['UserID'];
        $_SESSION['UserName'] = $row['UserName'];
        $_SESSION['UserEmail']= $row['UserEmail'];
        $_SESSION['UserType'] = $row['UserType'];
        header('Location: dashboard.php');
        exit;
    } else {
        $err = 'Invalid email or password.';
    }
}

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · itty.us</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center" style="min-height: 80vh;">
  <div class="card shadow-sm" style="max-width:480px;width:100%;">
    <div class="card-body">
      <h1 class="h4 mb-3">Login</h1>
      <?php if ($err): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($err)?></div>
      <?php endif; ?>
      <form method="post" autocomplete="off">
        <?=csrf_field()?>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input name="email" type="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input name="password" type="password" class="form-control" required>
        </div>
        <div class="d-grid gap-2">
          <button class="btn btn-primary" type="submit">Sign in</button>
          <a class="btn btn-outline-secondary" href="/">Back to site</a>
        </div>
      </form>
      <p class="text-muted mt-3 mb-0 small">Default admin is created by <code>init_db.php</code>. Delete that file after setup.</p>
    </div>
  </div>
</div>
</body>
</html>
