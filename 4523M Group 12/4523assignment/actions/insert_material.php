<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../Connections/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireStaffLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../staff_material_inventory.php');
    exit;
}

$name = trim($_POST['materialName'] ?? '');
$qty = (int) ($_POST['quantity'] ?? 0);
$unit = trim($_POST['unit'] ?? '');

if (insertMaterial($conn, $name, $qty, $unit)) {
    header('Location: ../staff_material_inventory.php?success=inserted');
} else {
    header('Location: ../staff_material_inventory.php?error=insert');
}
exit;
