<?php
require_once 'db.php';

echo "Testing stored procedures...\n";

// Test add
$pdo->prepare("CALL sp_add_part(?,?,?,?,?)")->execute(['Test CPU', 'CPU', 'Intel', 5, 15000]);

// Test get by ID
$stmt = $pdo->prepare("CALL sp_get_part_by_id(?)");
$stmt->execute([$pdo->lastInsertId()]);
print_r($stmt->fetch());
$stmt->nextRowset();

// Test low stock
$stmt = $pdo->prepare("CALL sp_get_low_stock(?)");
$stmt->execute([10]);
echo "Low stock items:\n";
print_r($stmt->fetchAll());

echo "All procedures work!\n";
?>