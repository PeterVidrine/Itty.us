<?php
require __DIR__ . '/db.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: register.php'); exit; }

$err = $msg = '';
$row = $db->querySingle("SELECT * FROM users WHERE UserID={$id}", true);
if (!$row) {
    die("User not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $type  = ($_POST['type'] ?? 'User') === 'Admin' ? 'Admin' : 'User';
    $pass  = trim($_POST['password'] ?? '');

    if ($name === '' || $email === '') {
        $err = "Name and email are required.";
    } else {
        $sql = 'UPDATE users SET UserName=:n, UserEmail=:e, UserType=:t';
        if ($pass !== '') $sql .= ', UserPassword=:p';
        $sql .= ' WHERE UserID=:id';

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':n', $name, SQLITE3_TEXT);
        $stmt->bindValue(':e', $email, SQLITE3_TEXT);
        $stmt->bindValue(':t', $type, SQLITE3_TEXT);
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        if ($pass !== '') {
            $stmt->bindValue(':p', password_hash($pass, PASSWORD_DEFAULT), SQLITE3_TEXT);
        }

        try {
            $stmt->execute();
            $msg = "User updated successfully.";
            // Refresh data
            $row = $db->querySingle("SELECT * FROM users WHERE UserID={$id}", true);
        } catch (Exception $ex) {
            $err = "Error: " . htmlspecialchars($ex->getMessage());
        }
    }
}

page_header("Edit User · itty.us");
?>
<div class="card shadow-sm">
  <div class="card-body">
    <h1 class="h5 mb-3">Edit User</h1>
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
      <div class="mb-3">
        <label class="form-label">Password (leave blank to keep current)</label>
        <input name="password" type="password" class="form-control">
      </div>
      <div class="mb-3">
        <label class="form-label">Role</label>
        <select name="type" class="form-select">
          <option value="User" <?=$row['UserType']==='User'?'selected':''?>>User</option>
          <option value="Admin" <?=$row['UserType']==='Admin'?'selected':''?>>Admin</option>
        </select>
      </div>
      <button class="btn btn-primary">Save Changes</button>
      <a href="register.php" class="btn btn-secondary">Back</a>
    </form>
  </div>
</div>
<?php page_footer(); ?>
