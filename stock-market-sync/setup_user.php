<?php
require_once 'api/db.php';

// Add role column if not exists
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('admin','user') NOT NULL DEFAULT 'user' AFTER email");
    echo "Role column added.<br>";
} catch(Exception $e) {
    echo "Role column already exists.<br>";
}

// Make admin user an admin
$pdo->exec("UPDATE users SET role='admin' WHERE username='admin'");
echo "Admin role set.<br>";

// Insert NIHARIKA user
$hash = password_hash('NIHARIKA123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (username, email, role, password) VALUES ('NIHARIKA', 'niharika@stocksync.com', 'user', :pw) ON DUPLICATE KEY UPDATE password=VALUES(password), role='user'");
$stmt->execute([':pw' => $hash]);
echo "NIHARIKA user created/updated.<br>";

// Verify
$rows = $pdo->query("SELECT id, username, email, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($rows);
echo "</pre>";
echo "Done!";
?>
