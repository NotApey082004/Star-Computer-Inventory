<?php
session_start();
if (!isset($_SESSION['logged_in'])) { header("Location: login.php"); exit; }
require_once 'db.php';
$limit = 100;
$stmt = $pdo->prepare("CALL sp_get_all_stock_history(?)");
$stmt->execute([$limit]);
$history = $stmt->fetchAll();
$stmt->nextRowset();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Stock History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-4">
        <h3>Stock Transaction History</h3>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Part</th>
                    <th>Type</th>
                    <th>Qty</th>
                    <th>Reason</th>
                    <th>Staff</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($history as $h): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($h['part_name']) ?>
                        </td>
                        <td>
                            <?= $h['type']=='in' ? '<span class="badge bg-success">IN</span>' : '<span class="badge bg-danger">OUT</span>' ?></td>
                        <td>
                            <?= $h['quantity'] ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($h['reason']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($h['created_by']) ?>
                        </td>
                        <td>
                            <?= $h['created_at'] ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
            </tbody>
        </table><a href="index.php" class="btn btn-secondary">Back</a></div>
</body>

</html>