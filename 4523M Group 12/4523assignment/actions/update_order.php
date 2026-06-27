<?php

require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__ . '/../Connections/db.php';

require_once __DIR__ . '/../includes/functions.php';



requireStaffLogin();

header('Content-Type: application/json');



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    echo json_encode(['success' => false]);

    exit;

}



$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$oid = (int) ($data['oid'] ?? 0);

$fid = (int) ($data['fid'] ?? 0);

$qty = max(1, (int) ($data['qty'] ?? 1));

$status = orderStatusCode($data['status'] ?? 'Open');



$orderStmt = mysqli_prepare($conn,

    "SELECT ostatus, odeliveryoption, opaymentmethod, oexpecteddeliverydate, odeliverydate FROM Orders WHERE oid = ? LIMIT 1");

mysqli_stmt_bind_param($orderStmt, 'i', $oid);

mysqli_stmt_execute($orderStmt);

$orderRow = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));

mysqli_stmt_close($orderStmt);



if (!$orderRow) {

    echo json_encode(['success' => false, 'message' => 'Order not found']);

    exit;

}



$oldStatus = (int) $orderRow['ostatus'];



$lineStmt = mysqli_prepare($conn, "SELECT oqty FROM OrderFurnitures WHERE oid = ? AND fid = ?");

mysqli_stmt_bind_param($lineStmt, 'ii', $oid, $fid);

mysqli_stmt_execute($lineStmt);

$line = mysqli_fetch_assoc(mysqli_stmt_get_result($lineStmt));

mysqli_stmt_close($lineStmt);



if ($oldStatus !== 3 && $line && (int) $line['oqty'] !== $qty) {

    $diff = $qty - (int) $line['oqty'];

    if ($diff > 0) {

        if (!decreaseMaterialsForOrder($conn, $fid, $diff)) {

            echo json_encode(['success' => false, 'message' => 'Insufficient materials']);

            exit;

        }

    } else {

        restoreMaterialsForOrder($conn, $oid);

        decreaseMaterialsForOrder($conn, $fid, $qty);

    }

}



$updLine = mysqli_prepare($conn, "UPDATE OrderFurnitures SET oqty = ? WHERE oid = ? AND fid = ?");

mysqli_stmt_bind_param($updLine, 'iii', $qty, $oid, $fid);

mysqli_stmt_execute($updLine);

mysqli_stmt_close($updLine);



$deliveryOption = $orderRow['odeliveryoption'] ?? 'free';

$paymentMethod = $orderRow['opaymentmethod'] ?? 'bank';



$sumResult = mysqli_query($conn,

    "SELECT SUM(ofu.oqty * f.fprice) AS total FROM OrderFurnitures ofu

     INNER JOIN Furnitures f ON ofu.fid = f.fid WHERE ofu.oid = $oid");

$sumRow = mysqli_fetch_assoc($sumResult);

$subtotal = (float) ($sumRow['total'] ?? 0);

$total = calcOrderTotal($subtotal, $deliveryOption, $paymentMethod);



if ($status === 3 && $oldStatus !== 3) {

    restoreMaterialsForOrder($conn, $oid);

}



if ($oldStatus === 3 && $status !== 3) {

    if (!deductMaterialsForWholeOrder($conn, $oid)) {

        echo json_encode(['success' => false, 'message' => 'Insufficient materials to reactivate order']);

        exit;

    }

}



if ($status === 2 && empty($orderRow['odeliverydate']) && !empty($orderRow['oexpecteddeliverydate'])) {

    $updOrder = mysqli_prepare($conn,

        "UPDATE Orders SET ostatus = ?, ototalamount = ?, odeliverydate = ? WHERE oid = ?");

    $confirmedDate = $orderRow['oexpecteddeliverydate'];

    mysqli_stmt_bind_param($updOrder, 'idsi', $status, $total, $confirmedDate, $oid);

} else {

    $updOrder = mysqli_prepare($conn, "UPDATE Orders SET ostatus = ?, ototalamount = ? WHERE oid = ?");

    mysqli_stmt_bind_param($updOrder, 'idi', $status, $total, $oid);

}

mysqli_stmt_execute($updOrder);

mysqli_stmt_close($updOrder);



echo json_encode(['success' => true]);


