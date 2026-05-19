<?php
session_start();
if (!isset($_SESSION['logged_in'])) { header("Location: login.php"); exit; }
require_once 'db.php';
require_once 'csrf.php';
$username = $_SESSION['username'];
$parts = $pdo->query("SELECT id, part_name, quantity FROM computer_parts WHERE quantity>0 ORDER BY part_name")->fetchAll();
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF validation failed.");
    $part_id = (int)$_POST['part_id'];
    $qty = (int)$_POST['quantity'];
    $reason = trim($_POST['reason']);
    if ($part_id && $qty>0 && $reason) {
        try {
            $pdo->prepare("CALL sp_stock_out(?,?,?,?)")->execute([$part_id, $qty, $reason, $username]);
            $success = "Stock removed.";
        } catch (PDOException $e) { $error = "Error: " . ($e->getMessage() == 'Insufficient stock' ? 'Not enough stock!' : $e->getMessage()); }
    } else $error = "All fields required.";
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Stock Out</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-5">
        <div class="card mx-auto" style="max-width:500px">
            <div class="card-header bg-danger text-white">Stock Out</div>
            <div class="card-body">
                <?php if($success) echo "<div class='alert alert-success'>$success</div>"; elseif($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
                    <form method="post">
                        <?= csrf_field() ?>
                            <select name="part_id" class="form-select mb-3" required>
                                <option value="">Select Part</option>
                                <?php foreach($parts as $p) echo "<option value='{$p['id']}'>{$p['part_name']} (available: {$p['quantity']})</option>"; ?>
                            </select>
                            <input type="number" name="quantity" class="form-control mb-3" placeholder="Quantity to remove" min="1" required>
                            <input type="text" name="reason" class="form-control mb-3" placeholder="Reason (e.g., Sold, Damaged)" required>
                            <button type="submit" class="btn btn-danger w-100">Remove Stock</button>
                    </form>
            </div>
        </div>
    </div>
</body>

</html>