<?php
session_start();
if (!isset($_SESSION['logged_in'])) { header("Location: login.php"); exit; }
require_once 'db.php';
require_once 'csrf.php';
require_once 'pusher_config.php';
$types = ['CPU','GPU','RAM','Motherboard','Storage','Power Supply','Cooling','Case','Other'];
$currency = getenv('CURRENCY_SYMBOL') ?: '₱';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF validation failed.");
    $name = trim($_POST['part_name']);
    $type = $_POST['part_type'];
    $manu = trim($_POST['manufacturer']);
    $qty = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    if ($name && $qty>=0 && $price>=0) {
        $pdo->prepare("CALL sp_add_part(?,?,?,?,?)")->execute([$name, $type, $manu, $qty, $price]);
        header("Location: index.php");
        exit;
    } else $error = "Invalid input.";
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Add Part</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5">
        <div class="card mx-auto" style="max-width:500px">
            <div class="card-header bg-primary text-white">Add Computer Part</div>
            <div class="card-body">
                <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
                    <form method="post">
                        <?= csrf_field() ?>
                            <div class="mb-3">
                                <label>Part Name</label>
                                <input type="text" name="part_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label>Type</label>
                                <select name="part_type" class="form-select">
                                    <?php foreach($types as $t) echo "<option>$t</option>"; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label>Manufacturer</label>
                                <input type="text" name="manufacturer" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label>Quantity</label>
                                <input type="number" name="quantity" class="form-control" min="0" required>
                            </div>
                            <div class="mb-3">
                                <label>Price (
                                    <?= $currency ?>)</label>
                                <input type="number" step="0.01" name="price" class="form-control" min="0" required>
                            </div>
                            <button type="submit" class="btn btn-success">Save</button> <a href="index.php" class="btn btn-secondary">Cancel</a></form>
            </div>
        </div>
    </div>
</body>

</html>