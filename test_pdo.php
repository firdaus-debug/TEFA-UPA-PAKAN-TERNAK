<?php
// Load Database class langsung
require_once 'config/Database.php';

echo "Class exists: " . (class_exists('Database') ? 'YES' : 'NO') . "\n";

$db  = Database::getInstance();
$pdo = $db->getConnection();

echo "PDO type: " . get_class($pdo) . "\n";

$count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
echo "Users: $count\n";
echo "DONE!\n";
