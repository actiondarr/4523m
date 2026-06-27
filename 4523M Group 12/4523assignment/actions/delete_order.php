<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../Connections/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireCustomerLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../customer_order_list.php');
    exit;
}

$oid = (int) ($_POST['oid'] ?? 0);
$cid = (int) ($_SESSION['user']['cid'] ?? 0);

if ($oid <= 0) {
    header('Location: ../customer_order_list.php?error=notfound');
    exit;
}

$stmt = mysqli_prepare($conn,
    "SELECT oid, cid, odeliverydate, oexpecteddeliverydate, odeliveryoption, ostatus FROM Orders WHERE oid = ? AND cid = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ii', $oid, $cid);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$order) {
    header('Location: ../customer_order_list.php?error=notfound');
    exit;
}

$deliveryOption = $order['odeliveryoption'] ?? 'free';
$statusCode = (int) $order['ostatus'];

if (!canCustomerCancelOrder(
    $statusCode,
    $deliveryOption,
    $order['oexpecteddeliverydate'] ?? null,
    $order['odeliverydate'] ?? null
)) {
    if ($statusCode === 3) {
        $error = 'rejected';
    } elseif ($deliveryOption === 'express') {
        $error = 'express';
    } else {
        $error = 'locked';
    }
    header('Location: ../customer_order_list.php?error=' . $error);
    exit;
}

restoreMaterialsForOrder($conn, $oid);

$linesStmt = mysqli_prepare($conn, "DELETE FROM OrderFurnitures WHERE oid = ?");
mysqli_stmt_bind_param($linesStmt, 'i', $oid);
$linesOk = mysqli_stmt_execute($linesStmt);
mysqli_stmt_close($linesStmt);

$orderStmt = mysqli_prepare($conn, "DELETE FROM Orders WHERE oid = ? AND cid = ?");
mysqli_stmt_bind_param($orderStmt, 'ii', $oid, $cid);
$orderOk = mysqli_stmt_execute($orderStmt) && mysqli_stmt_affected_rows($orderStmt) > 0;
mysqli_stmt_close($orderStmt);

if ($linesOk && $orderOk) {
    header('Location: ../customer_order_list.php?success=cancelled');
} else {
    header('Location: ../customer_order_list.php?error=cancelfailed');
}
exit;
