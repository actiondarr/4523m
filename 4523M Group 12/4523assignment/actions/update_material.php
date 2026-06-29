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

$name = trim($_POST['materialName'] ?? '');

$unit = trim($_POST['unit'] ?? '');



if (updateMaterialMetadata($conn, $mid, $name, $unit)) {

    header('Location: ../staff_material_inventory.php?success=updated');

    exit;

}



header('Location: ../staff_material_inventory.php?error=update');

exit;

