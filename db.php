<?php
require_once 'load_env.php';
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'star_inventory';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$debug = filter_var(getenv('DEBUG_MODE'), FILTER_VALIDATE_BOOLEAN);
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    if ($debug) die("DB Error: " . $e->getMessage());
    else die("Database connection error.");
}
?>