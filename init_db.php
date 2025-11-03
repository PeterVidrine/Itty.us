<?php
// init_db.php — run once, then delete
require __DIR__ . '/db.php';

// Create tables
$db->exec("
CREATE TABLE IF NOT EXISTS users (
    UserID INTEGER PRIMARY KEY AUTOINCREMENT,
    UserName TEXT NOT NULL,
    UserEmail TEXT UNIQUE NOT NULL,
    UserPassword TEXT NOT NULL,
    UserType TEXT CHECK(UserType IN ('Admin','User')) NOT NULL
);
");

$db->exec("
CREATE TABLE IF NOT EXISTS redirects (
    Code TEXT PRIMARY KEY,
    URL TEXT NOT NULL,
    UserID INTEGER NOT NULL,
    FOREIGN KEY (UserID) REFERENCES users(UserID)
);
");

// Create default admin if missing
$defaultName  = 'Site Admin';
$defaultEmail = 'admin@itty.us';
$defaultPass  = 'ChangeMeNow!';
$hash = password_hash($defaultPass, PASSWORD_DEFAULT);

$stmt = $db->prepare('SELECT COUNT(*) AS c FROM users');
$cnt  = $stmt->execute()->fetchArray(SQLITE3_ASSOC)['c'] ?? 0;

if ((int)$cnt === 0) {
    $ins = $db->prepare('INSERT INTO users (UserName, UserEmail, UserPassword, UserType) VALUES (:n,:e,:p,"Admin")');
    $ins->bindValue(':n', $defaultName,  SQLITE3_TEXT);
    $ins->bindValue(':e', $defaultEmail, SQLITE3_TEXT);
    $ins->bindValue(':p', $hash,         SQLITE3_TEXT);
    $ins->execute();
    echo "Initialized. Admin: {$defaultEmail} / {$defaultPass}\n";
} else {
    echo "Tables already present. No changes.\n";
}
