<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../Connections/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireStaffLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../staff_furniture_inventory.php');
    exit;
}

$fname = trim($_POST['furnitureName'] ?? '');
$fdesc = trim($_POST['description'] ?? '');
$fprice = (float) ($_POST['price'] ?? 0);
$mids = $_POST['mid'] ?? [];
$pmqtys = $_POST['pmqty'] ?? [];

$fimage = null;
if (!empty($_FILES['image']['name'])) {
    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $filename = 'images/furn_' . time() . '.' . $ext;
    if (move_uploaded_file($_FILES['image']['tmp_name'], dirname(__DIR__) . '/' . $filename)) {
        $fimage = $filename;
    }
}

if ($fname && $fdesc && $fprice > 0 && $fimage) {
    $stmt = mysqli_prepare($conn, "INSERT INTO Furnitures (fname, fdesc, fprice, fimage) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'ssds', $fname, $fdesc, $fprice, $fimage);
    if (mysqli_stmt_execute($stmt)) {
        $fid = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        foreach ($mids as $i => $mid) {
            $mid = (int) $mid;
            $pmqty = (int) ($pmqtys[$i] ?? 0);
            if ($mid > 0 && $pmqty > 0) {
                $ins = mysqli_prepare($conn, "INSERT INTO FurnitureMaterials (fid, mid, pmqty) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($ins, 'iii', $fid, $mid, $pmqty);
                mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
            }
        }
        header('Location: ../staff_furniture_inventory.php?success=inserted');
        exit;
    }
    mysqli_stmt_close($stmt);
}

header('Location: ../staff_furniture_inventory.php?error=insert');
exit;
