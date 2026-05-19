<?php
session_start();

// 1. Authentication Check
if (!isset($_SESSION['staff_logged_in'])) {
    header("Location: login.php");
    exit;
}

require_once 'db.php';

// 2. Configuration & State
$threshold = getenv('REORDER_THRESHOLD') ?: 5;
$currency  = getenv('CURRENCY_SYMBOL') ?: '₱';
$appName   = getenv('APP_NAME') ?: 'Star Inventory';

// 3. Fetch Low Stock Data
try {
    $stmt = $pdo->prepare("CALL sp_get_low_stock(?)");
    $stmt->execute([$threshold]);
    $lowStock = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Move to next rowset if the procedure returns multiple
    $stmt->nextRowset(); 
} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reorder Management | <?= $appName ?></title>
    
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --bs-warning-rgb: 255, 193, 7;
        }

        body { background-color: #f8f9fa; font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        
        /* Card & UI Styling */
        .card-reorder { border: none; border-radius: 1rem; overflow: hidden; }
        .table thead { border-top: none; }
        .badge-stock { min-width: 45px; font-weight: 600; }

        /* Print Optimization */
        .print-only { display: none; }
        
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            body { background: white; padding: 0; }
            .card-reorder { box-shadow: none !important; border: 1px solid #eee; }
            .container { max-width: 100% !important; width: 100% !important; margin: 0 !important; }
            .table td, .table th { font-size: 12px; padding: 8px; }
        }
    </style>
</head>
<body>

<!-- Navigation (Hidden on Print) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark no-print shadow-sm">
    <div class="container">
        <span class="navbar-brand d-flex align-items-center">
            <i class="fas fa-boxes me-2 text-warning"></i> 
            <strong>Reorder Management</strong>
        </span>
        <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>
</nav>

<!-- Print Header (Visible only on Print) -->
<div class="container print-only mt-4 text-center">
    <h2 class="mb-1"><?= htmlspecialchars($appName) ?></h2>
    <h4 class="text-secondary">Official Reorder Report</h4>
    <p class="text-muted small">Generated on: <?= date('F j, Y, g:i a') ?> | Threshold: ≤ <?= $threshold ?> units</p>
    <hr>
</div>

<div class="container my-5">
    <div class="card shadow-sm card-reorder">
        <!-- Dashboard Header -->
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <h5 class="mb-0 fw-bold text-dark">
                <i class="fas fa-exclamation-triangle text-warning me-2"></i> 
                Stock Alerts
            </h5>
            <span class="badge bg-light text-dark border no-print">Threshold: <?= $threshold ?></span>
        </div>

        <div class="card-body p-0">
            <?php if (!empty($lowStock)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase small fw-bold">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Part Name</th>
                                <th>Manufacturer</th>
                                <th class="text-center">Stock Level</th>
                                <th>Unit Price</th>
                                <th class="text-end pe-4 no-print">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStock as $item): ?>
                                <tr>
                                    <td class="ps-4 text-muted">#<?= $item['id'] ?></td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($item['part_name']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($item['part_type']) ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($item['manufacturer']) ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-danger badge-stock py-2 px-3">
                                            <?= $item['quantity'] ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold"><?= $currency ?> <?= number_format($item['price'], 2) ?></td>
                                    <td class="text-end pe-4 no-print">
                                        <a href="edit_part.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-success rounded-pill px-3">
                                            <i class="fas fa-plus-circle me-1"></i> Restock
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-5 text-center">
                    <div class="mb-3">
                        <i class="fas fa-check-circle fa-4x text-success opacity-25"></i>
                    </div>
                    <h4>Inventory Healthy</h4>
                    <p class="text-muted">All items are currently above the reorder threshold of <?= $threshold ?> units.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Card Footer (Hidden on Print) -->
        <?php if (!empty($lowStock)): ?>
            <div class="card-footer bg-white border-top py-3 no-print">
                <button onclick="window.print()" class="btn btn-primary rounded-pill px-4 shadow-sm">
                    <i class="fas fa-print me-2"></i> Print Stock List
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>