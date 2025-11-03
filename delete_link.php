<?php
require __DIR__ . '/db.php';
require_login();
check_csrf();

$code = strtolower(trim($_POST['code'] ?? ''));
if ($code === '') {
    header('Location: dashboard.php?m=' . urlencode('Missing code.'));
    exit;
}

$sel = $db->prepare('SELECT UserID FROM redirects WHERE lower(Code) = :c');
$sel->bindValue(':c', $code, SQLITE3_TEXT);
$row = $sel->execute()->fetchArray(SQLITE3_ASSOC);

if (!$row) {
    header('Location: dashboard.php?m=' . urlencode('Not found.'));
    exit;
}

$owner  = (int)$row['UserID'];
$me     = (int)$_SESSION['UserID'];
$isAdmin = ($_SESSION['UserType'] ?? '') === 'Admin';

if (!$isAdmin && $owner !== $me) {
    http_response_code(403);
    exit('Not your link.');
}

$del = $db->prepare('DELETE FROM redirects WHERE lower(Code) = :c');
$del->bindValue(':c', $code, SQLITE3_TEXT);
$del->execute();

header('Location: dashboard.php?m=' . urlencode('Deleted.'));
