<?php
require __DIR__ . '/db.php';
require_admin();
check_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { header('Location: register.php'); exit; }

// Safety: don't let an admin delete themselves
if ($id === (int)($_SESSION['UserID'] ?? 0)) {
    header('Location: register.php?m=' . urlencode('Cannot delete yourself.'));
    exit;
}

// Delete user’s redirects, then the user
$db->exec("DELETE FROM redirects WHERE UserID={$id}");
$db->exec("DELETE FROM users WHERE UserID={$id}");

header('Location: register.php?m=' . urlencode('User and their short codes deleted.'));
exit;
