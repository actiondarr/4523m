<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../Connections/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireStaffLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../staff_delete_furniture.php');
    exit;
}

$fid = (int) ($_POST['fid'] ?? 0);

if ($fid <= 0) {
    header('Location: ../staff_delete_furniture.php?error=deletefailed');
    exit;
}

$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM OrderFurnitures WHERE fid = ?");
mysqli_stmt_bind_param($countStmt, 'i', $fid);
mysqli_stmt_execute($countStmt);
$countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt));
mysqli_stmt_close($countStmt);

if ((int) $countRow['cnt'] > 0) {
    header('Location: ../staff_delete_furniture.php?error=hasorders');
    exit;
}

$bomStmt = mysqli_prepare($conn, "DELETE FROM FurnitureMaterials WHERE fid = ?");
mysqli_stmt_bind_param($bomStmt, 'i', $fid);
$bomOk = mysqli_stmt_execute($bomStmt);
mysqli_stmt_close($bomStmt);

$furnitureStmt = mysqli_prepare($conn, "DELETE FROM Furnitures WHERE fid = ?");
mysqli_stmt_bind_param($furnitureStmt, 'i', $fid);
$furnitureOk = mysqli_stmt_execute($furnitureStmt) && mysqli_stmt_affected_rows($furnitureStmt) > 0;
mysqli_stmt_close($furnitureStmt);

if ($bomOk && $furnitureOk) {
    header('Location: ../staff_delete_furniture.php?success=deleted');
} else {
    header('Location: ../staff_delete_furniture.php?error=deletefailed');
}
exit;
