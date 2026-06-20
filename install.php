<?php
// Run this once to create the ecommerce database, tables, and initial admin user.
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$sqlFile = __DIR__ . '/database.sql';

if (!file_exists($sqlFile)) {
    die('database.sql not found.');
}

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql = file_get_contents($sqlFile);
    $statements = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));
    foreach ($statements as $statement) {
        if ($statement) {
            $pdo->exec($statement);
        }
    }
    echo "<h1>Install complete</h1>";
    echo "<p>The ecommerce database has been created and seeded.</p>";
    echo "<p>Admin login: <strong>admin@example.com</strong> / <strong>admin123</strong></p>";
    echo "<p><a href=\"login.php\">Go to Login</a></p>";
} catch (Exception $e) {
    echo '<h1>Error</h1>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
}
