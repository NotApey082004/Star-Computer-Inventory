<?php
session_start();
if (!isset($_SESSION['logged_in'])) { header("Location: login.php"); exit; }
require_once 'db.php';
require_once 'csrf.php';
require_once 'pusher_config.php';
$currency = getenv('CURRENCY_SYMBOL') ?: '₱';
$mode = isset($_GET['mode']) && $_GET['mode'] === 'price' ? 'price' : 'quantity';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_bulk'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF validation failed.");
    $updates = $_POST['parts'] ?? [];
    $json = [];
    foreach ($updates as $id => $data) {
        if ($mode === 'quantity' && isset($data['quantity']) && $data['quantity'] >= 0)
            $json[] = ['id' => (int)$id, 'quantity' => (int)$data['quantity']];
        elseif ($mode === 'price' && isset($data['price']) && $data['price'] >= 0)
            $json[] = ['id' => (int)$id, 'price' => (float)$data['price']];
    }
    if (!empty($json)) {
        $jsonStr = json_encode($json);
        if ($mode === 'quantity') $pdo->prepare("CALL sp_bulk_update_quantity(?)")->execute([$jsonStr]);
        else $pdo->prepare("CALL sp_bulk_update_price(?)")->execute([$jsonStr]);
        $message = "Bulk update applied.";
    } else $message = "No valid changes.";
}
$parts = $pdo->query("SELECT * FROM computer_parts ORDER BY part_name")->fetchAll();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Bulk Update</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between">
            <h3>Bulk Update (<?= ucfirst($mode) ?>)</h3>
            <div><a href="?mode=quantity" class="btn btn-primary">Quantity Mode</a> <a href="?mode=price" class="btn btn-info">Price Mode</a> <a href="index.php" class="btn btn-secondary">Back</a></div>
        </div>
        <?php if($message) echo "<div class='alert alert-info'>$message</div>"; ?>
            <form method="post">
                <?= csrf_field() ?>
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Part</th>
                                <th>Current</th>
                                <th>New Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($parts as $p): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($p['part_name']) ?>
                                    </td>
                                    <td>
                                        <?= $mode==='quantity' ? $p['quantity'] : $currency.' '.number_format($p['price'],2) ?>
                                    </td>
                                    <td>
                                        <input type="hidden" name="parts[<?= $p['id'] ?>][id]" value="<?= $p['id'] ?>">
                                        <input type="number" name="parts[<?= $p['id'] ?>][<?= $mode ?>]" class="form-control" value="<?= $mode==='quantity' ? $p['quantity'] : $p['price'] ?>" min="0" step="<?= $mode==='quantity'?1:0.01 ?>">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                        </tbody>
                    </table>
                    <button type="submit" name="update_bulk" class="btn btn-success">Apply Changes</button>
            </form>
    </div>
</body>

</html>