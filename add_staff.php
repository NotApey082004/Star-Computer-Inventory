<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') { header("Location: login.php"); exit; }
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username']);
    $pass = $_POST['password'];
    $role = $_POST['role'];
    if ($user && $pass) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?,?,?)");
        $stmt->execute([$user, $hash, $role]);
    }
}
header("Location: admin_panel.php");
exit;
?>