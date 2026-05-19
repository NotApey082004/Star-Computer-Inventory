<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header("Location: login.php"); exit; }
require_once 'db.php';
$currency = getenv('CURRENCY_SYMBOL') ?: '₱';
$stmt = $pdo->query("CALL sp_get_total_value(@total)");
$stmt = $pdo->query("SELECT @total AS total");
$total = $stmt->fetchColumn();
$parts = $pdo->query("SELECT * FROM computer_parts ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Star Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .header-bg{background:#1e3c72;color:white;padding:1rem 0;}
    </style>
</head>

<body>
    <div class="header-bg">
        <div class="container d-flex justify-content-between">
            <h3><i class="fas fa-microchip"></i> Star Computer Inventory</h3>
            <div><span class="badge bg-success me-2">Total: <?= $currency ?> <?= number_format($total,2) ?></span><a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a></div>
        </div>
    </div>
    <div class="container my-4">
        <div class="mb-3"><a href="add_part.php" class="btn btn-primary">Add Part</a> <a href="stock_in.php" class="btn btn-success">Stock In</a> <a href="stock_out.php" class="btn btn-danger">Stock Out</a> <a href="reorder.php" class="btn btn-warning">Reorder</a> <a href="bulk_update.php"
            class="btn btn-info">Bulk Update</a> <a href="stock_history.php" class="btn btn-secondary">History</a>
            <?php if($_SESSION['role'] === 'admin') echo '<a href="admin_panel.php" class="btn btn-dark">Admin Panel</a>'; ?></div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Part Name</th>
                                <th>Type</th>
                                <th>Manufacturer</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Added</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($parts as $p): ?>
                                <tr>
                                    <td>
                                        <?= $p['id'] ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($p['part_name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($p['part_type']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($p['manufacturer']) ?>
                                    </td>
                                    <td>
                                        <?= $p['quantity'] < 5 ? '<span class="badge bg-danger">'.$p['quantity'].'</span>' : $p['quantity'] ?>
                                    </td>
                                    <td>
                                        <?= $currency ?>
                                            <?= number_format($p['price'],2) ?>
                                    </td>
                                    <td>
                                        <?= date('Y-m-d', strtotime($p['date_added'])) ?>
                                    </td>
                                    <td><a href="edit_part.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning">Edit</a> <a href="delete_part.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Del</a></td>
                                </tr>
                                <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>

</html>