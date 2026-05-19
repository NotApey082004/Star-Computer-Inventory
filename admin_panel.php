<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') { header("Location: login.php"); exit; }
require_once 'db.php';
$currency = getenv('CURRENCY_SYMBOL') ?: '₱';
$threshold = getenv('REORDER_THRESHOLD') ?: 5;
// login history
$logins = $pdo->query("SELECT * FROM login_history ORDER BY login_time DESC LIMIT 50")->fetchAll();
// stock transactions
$txns = $pdo->query("SELECT t.*, p.part_name FROM stock_transactions t JOIN computer_parts p ON t.part_id = p.id ORDER BY t.created_at DESC LIMIT 50")->fetchAll();
// low stock
$low = $pdo->prepare("CALL sp_get_low_stock(?)");
$low->execute([$threshold]);
$lowStock = $low->fetchAll();
$low->nextRowset();
// total value
$stmt = $pdo->query("CALL sp_get_total_value(@total)");
$stmt = $pdo->query("SELECT @total AS total");
$total = $stmt->fetchColumn();
// staff list
$staff = $pdo->query("SELECT * FROM users")->fetchAll();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <nav class="navbar navbar-dark bg-dark">
        <div class="container"><span class="navbar-brand"><i class="fas fa-user-shield"></i> Admin Panel - Star Inventory</span>
            <div><a href="index.php" class="btn btn-outline-light btn-sm">Dashboard</a> <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a></div>
        </div>
    </nav>
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <h5>Total Inventory Value</h5>
                        <h3><?= $currency ?> <?= number_format($total,2) ?></h3></div>
                </div>
                <div class="card">
                    <div class="card-header bg-warning">Low Stock (≤
                        <?= $threshold ?>)</div>
                    <ul class="list-group list-group-flush">
                        <?php foreach($lowStock as $l): ?>
                            <li class="list-group-item">
                                <?= htmlspecialchars($l['part_name']) ?> <span class="badge bg-danger float-end"><?= $l['quantity'] ?></span></li>
                            <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header bg-dark text-white">Login History (last 50)</div>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Time</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($logins as $log): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($log['username']) ?>
                                        </td>
                                        <td>
                                            <?= $log['login_time'] ?>
                                        </td>
                                        <td>
                                            <?= $log['ip_address'] ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header bg-dark text-white">Stock Transactions (last 50)</div>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Part</th>
                                    <th>Type</th>
                                    <th>Qty</th>
                                    <th>Reason</th>
                                    <th>By</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($txns as $t): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($t['part_name']) ?>
                                        </td>
                                        <td>
                                            <?= $t['type']=='in'?'<span class="badge bg-success">IN</span>':'<span class="badge bg-danger">OUT</span>' ?></td>
                                        <td>
                                            <?= $t['quantity'] ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($t['reason']) ?>
                                        </td>
                                        <td>
                                            <?= $t['created_by'] ?>
                                        </td>
                                        <td>
                                            <?= $t['created_at'] ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header bg-dark text-white">Manage Staff
                <button class="btn btn-sm btn-success float-end" data-bs-toggle="modal" data-bs-target="#addStaffModal">+ Add Staff</button>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($staff as $u): ?>
                            <tr>
                                <td>
                                    <?= $u['id'] ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($u['username']) ?>
                                </td>
                                <td>
                                    <?= $u['role']=='admin'?'<span class="badge bg-danger">Admin</span>':'<span class="badge bg-secondary">Staff</span>' ?></td>
                                <td>
                                    <?= $u['created_at'] ?>
                                </td>
                                <td>
                                    <?php if($u['username'] !== 'admin'): ?><a href="delete_staff.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete user?')">Delete</a>
                                        <?php else: ?>Protected
                                            <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- Add Staff Modal -->
    <div class="modal fade" id="addStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="add_staff.php">
                    <div class="modal-header bg-success text-white">
                        <h5>Add Staff User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Role</label>
                            <select name="role" class="form-select">
                                <option value="staff">Staff</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>