<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../Connections/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireStaffLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../staff_material_inventory.php');
    exit;
}

$mid = (int) ($_POST['mid'] ?? 0);
$addQty = (int) ($_POST['addQty'] ?? 0);

if (restockMaterial($conn, $mid, $addQty)) {
    header('Location: ../staff_material_inventory.php?success=restocked');
} else {
    header('Location: ../staff_material_inventory.php?error=restock');
}
exit;
