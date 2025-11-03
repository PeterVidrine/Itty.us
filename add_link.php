<?php
require __DIR__ . '/db.php';
require_login();
check_csrf();

$code = strtolower(trim($_POST['code'] ?? ''));
$url  = trim($_POST['url']  ?? '');

if (!preg_match('/^[a-z0-9-]{1,120}$/', $code)) {
    header('Location: dashboard.php?m=' . urlencode('Invalid code.'));
    exit;
}
if (!filter_var($url, FILTER_VALIDATE_URL)) {
    header('Location: dashboard.php?m=' . urlencode('Invalid URL.'));
    exit;
}

// Does code exist?
$sel = $db->prepare('SELECT Code, UserID FROM redirects WHERE lower(Code) = :c');
$sel->bindValue(':c', strtolower($code), SQLITE3_TEXT);
$found = $sel->execute()->fetchArray(SQLITE3_ASSOC);

if ($found) {
    // Only owner or admin can change
    $owner   = (int)$found['UserID'];
    $me      = (int)$_SESSION['UserID'];
    $isAdmin = ($_SESSION['UserType'] ?? '') === 'Admin';

    if (!$isAdmin && $owner !== $me) {
        // Friendly redirect instead of hard 403
        header('Location: dashboard.php?m=' . urlencode(
            "Sorry, short code '{$code}' is not available. Try another."
        ));
        exit;
    }

    // Owner or admin: update existing link
    $upd = $db->prepare('UPDATE redirects SET URL = :u WHERE lower(Code) = :c');
    $upd->bindValue(':u', $url, SQLITE3_TEXT);
    $upd->bindValue(':c', strtolower($code), SQLITE3_TEXT);
    $upd->execute();
    $msg = 'Updated.';
} else {
    // Insert new with current user as owner
    $ins = $db->prepare('INSERT INTO redirects (Code, URL, UserID) VALUES (:c,:u,:id)');
    $ins->bindValue(':c', $code, SQLITE3_TEXT);
    $ins->bindValue(':u', $url,  SQLITE3_TEXT);
    $ins->bindValue(':id', (int)$_SESSION['UserID'], SQLITE3_INTEGER);
    $ins->execute();
    $msg = 'Created.';
}

header('Location: dashboard.php?m=' . urlencode($msg));
exit;
