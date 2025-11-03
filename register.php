<?php
require __DIR__ . '/db.php';
require_admin();

$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $type  = ($_POST['type'] ?? 'User') === 'Admin' ? 'Admin' : 'User';
    $pass  = (string)($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $pass === '') {
        $err = 'All fields are required.';
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $db->prepare('INSERT INTO users (UserName, UserEmail, UserPassword, UserType) VALUES (:n,:e,:p,:t)');
        $stmt->bindValue(':n', $name,  SQLITE3_TEXT);
        $stmt->bindValue(':e', $email, SQLITE3_TEXT);
        $stmt->bindValue(':p', $hash,  SQLITE3_TEXT);
        $stmt->bindValue(':t', $type,  SQLITE3_TEXT);
        try {
            $stmt->execute();
            $msg = "User created.";
        } catch (Exception $ex) {
            $err = 'Error: ' . htmlspecialchars($ex->getMessage());
        }
    }
}

page_header('Users · itty.us');
?>
<div class="row">
  <div class="col-lg-6">
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h5">Create User</h2>
        <?php if ($msg): ?><div class="alert alert-success"><?=$msg?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger"><?=$err?></div><?php endif; ?>
        <form method="post" autocomplete="off">
          <?=csrf_field()?>
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input name="password" type="password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="type" class="form-select">
              <option value="User">User</option>
              <option value="Admin">Admin</option>
            </select>
          </div>
          <button class="btn btn-primary">Create</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h5">All Users</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Type</th></tr></thead>
            <tbody>
            <?php
            $rows = $db->query('SELECT UserID, UserName, UserEmail, UserType FROM users ORDER BY UserID ASC');
            while ($u = $rows->fetchArray(SQLITE3_ASSOC)):
            ?>
              <tr>
                <td><?= (int)$u['UserID'] ?></td>
                <td><?= htmlspecialchars($u['UserName']) ?></td>
                <td><?= htmlspecialchars($u['UserEmail']) ?></td>
                <td>
                  <span class="badge bg-<?= $u['UserType']==='Admin'?'danger':'secondary' ?>">
                    <?= htmlspecialchars($u['UserType']) ?>
                  </span>
                </td>
                <td class="text-nowrap">
                  <a href="edit_user.php?id=<?= (int)$u['UserID'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                  <form method="post" action="delete_user.php" class="d-inline" onsubmit="return confirm('Delete this user?');">
                    <?=csrf_field()?>
                    <input type="hidden" name="id" value="<?= (int)$u['UserID'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="mt-2 text-muted small">
        <?= count($users) ? '' : 'No users found.' ?>
      </div>
    </div>
  </div>
</div>
<?php page_footer(); ?>
