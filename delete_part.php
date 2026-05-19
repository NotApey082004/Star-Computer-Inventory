<?php
session_start();
if (!isset($_SESSION['logged_in'])) { header("Location: login.php"); exit; }
require_once 'db.php';
require_once 'csrf.php';
require_once 'pusher_config.php';
$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT part_name FROM computer_parts WHERE id=?");
$stmt->execute([$id]);
$part = $stmt->fetch();
if (!$part) { header("Location: index.php"); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF validation failed.");
    $pdo->prepare("CALL sp_delete_part(?)")->execute([$id]);
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Delete Part</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5">
        <div class="card mx-auto" style="max-width:500px">
            <div class="card-header bg-danger text-white">Confirm Deletion</div>
            <div class="card-body">
                <p>Delete <strong><?= htmlspecialchars($part['part_name']) ?></strong>?</p>
                <form method="post">
                    <?= csrf_field() ?>
                        <button type="submit" name="confirm" class="btn btn-danger">Yes, Delete</button> <a href="index.php" class="btn btn-secondary">Cancel</a></form>
            </div>
        </div>
    </div>
</body>

</html>