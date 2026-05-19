<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') { header("Location: login.php"); exit; }
require_once 'db.php';
$id = (int)$_GET['id'];
$check = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$check->execute([$id]);
$user = $check->fetch();
if ($user && $user['username'] !== 'admin') {
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
}
header("Location: admin_panel.php");
exit;
?>