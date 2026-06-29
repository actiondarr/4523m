<?php

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/../Connections/db.php';

require_once __DIR__ . '/../includes/functions.php';



requireStaffLogin();



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: ../staff_furniture_inventory.php');

    exit;

}



$fid = (int) ($_POST['fid'] ?? 0);

$fname = trim($_POST['furnitureName'] ?? '');

$fdesc = trim($_POST['description'] ?? '');

$fprice = (float) ($_POST['price'] ?? 0);

$mids = $_POST['mid'] ?? [];

$pmqtys = $_POST['pmqty'] ?? [];



if ($fid <= 0 || $fname === '' || $fdesc === '' || $fprice <= 0) {

    header('Location: ../staff_furniture_inventory.php?error=update');

    exit;

}



$fimage = null;

if (!empty($_FILES['image']['name'])) {

    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);

    $filename = 'images/furn_' . time() . '.' . $ext;

    if (move_uploaded_file($_FILES['image']['tmp_name'], dirname(__DIR__) . '/' . $filename)) {

        $fimage = $filename;

    }

}



mysqli_begin_transaction($conn);

try {

    if ($fimage) {

        $stmt = mysqli_prepare($conn, "UPDATE Furnitures SET fname = ?, fdesc = ?, fprice = ?, fimage = ? WHERE fid = ?");

        mysqli_stmt_bind_param($stmt, 'ssdsi', $fname, $fdesc, $fprice, $fimage, $fid);

    } else {

        $stmt = mysqli_prepare($conn, "UPDATE Furnitures SET fname = ?, fdesc = ?, fprice = ? WHERE fid = ?");

        mysqli_stmt_bind_param($stmt, 'ssdi', $fname, $fdesc, $fprice, $fid);

    }

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);



    $del = mysqli_prepare($conn, "DELETE FROM FurnitureMaterials WHERE fid = ?");

    mysqli_stmt_bind_param($del, 'i', $fid);

    mysqli_stmt_execute($del);

    mysqli_stmt_close($del);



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



    mysqli_commit($conn);

    header('Location: ../staff_furniture_inventory.php?success=updated');

    exit;

} catch (Exception $e) {

    mysqli_rollback($conn);

    header('Location: ../staff_furniture_inventory.php?error=update');

    exit;

}

