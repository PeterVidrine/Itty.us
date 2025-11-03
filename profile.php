<?php
require __DIR__ . '/db.php';
require_login();

$err = $msg = '';
$uid = (int)$_SESSION['UserID'];

// Load current data
$row = $db->querySingle("SELECT UserName, UserEmail FROM users WHERE UserID = {$uid}", true);
if (!$row) die("User not found.");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    $pass2 = trim($_POST['password2'] ?? '');

    if ($name === '' || $email === '') {
        $err = "Name and email are required.";
    } elseif ($pass !== '' && $pass !== $pass2) {
        $err = "Passwords do not match.";
    } else {
        $sql = "UPDATE users SET UserName = :n, UserEmail = :e";
        if ($pass !== '') $sql .= ", UserPassword = :p";
        $sql .= " WHERE UserID = :id";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':n', $name, SQLITE3_TEXT);
        $stmt->bindValue(':e', $email, SQLITE3_TEXT);
        $stmt->bindValue(':id', $uid, SQLITE3_INTEGER);
        if ($pass !== '') $stmt->bindValue(':p', password_hash($pass, PASSWORD_DEFAULT), SQLITE3_TEXT);

        try {
            $stmt->execute();
            $_SESSION['UserName'] = $name;
            $_SESSION['UserEmail'] = $email;
            $msg = "Profile updated successfully.";
        } catch (Exception $ex) {
            $err = "Error: " . htmlspecialchars($ex->getMessage());
        }
    }
}

page_header("My Profile · itty.us");
?>
<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card shadow-sm">
      <div class="card-body">
        <h1 class="h5 mb-3">My Profile</h1>
        <?php if ($msg): ?><div class="alert alert-success"><?=$msg?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger"><?=$err?></div><?php endif; ?>
        <form method="post" autocomplete="off">
          <?=csrf_field()?>
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input name="name" class="form-control" required value="<?=htmlspecialchars($row['UserName'])?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" required value="<?=htmlspecialchars($row['UserEmail'])?>">
          </div>
          <hr>
          <div class="mb-3">
            <label class="form-label">New Password</label>
            <input name="password" type="password" class="form-control" placeholder="Leave blank to keep current">
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <input name="password2" type="password" class="form-control" placeholder="Repeat new password">
          </div>
          <button class="btn btn-primary">Save Changes</button>
          <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </form>
      </div>
    </div>
  </div>
</div>
<?php page_footer(); ?>
