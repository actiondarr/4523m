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
$status = orderStatusCode($data['status'] ?? 'Open');

$lines = [];
if (!empty($data['lines']) && is_array($data['lines'])) {
    foreach ($data['lines'] as $line) {
        $fid = (int) ($line['fid'] ?? 0);
        if ($fid > 0) {
            $lines[] = ['fid' => $fid, 'qty' => max(1, (int) ($line['qty'] ?? 1))];
        }
    }
} else {
    $fid = (int) ($data['fid'] ?? 0);
    if ($fid > 0) {
        $lines[] = ['fid' => $fid, 'qty' => max(1, (int) ($data['qty'] ?? 1))];
    }
}

if ($oid <= 0 || empty($lines)) {
    echo json_encode(['success' => false, 'message' => 'Invalid order update request']);
    exit;
}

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
$qtyLocked = orderQuantityChangesLocked($oldStatus);

mysqli_begin_transaction($conn);

try {
    foreach ($lines as $lineItem) {
        $fid = $lineItem['fid'];
        $qty = $lineItem['qty'];

        $lineStmt = mysqli_prepare($conn, "SELECT oqty FROM OrderFurnitures WHERE oid = ? AND fid = ?");
        mysqli_stmt_bind_param($lineStmt, 'ii', $oid, $fid);
        mysqli_stmt_execute($lineStmt);
        $line = mysqli_fetch_assoc(mysqli_stmt_get_result($lineStmt));
        mysqli_stmt_close($lineStmt);

        if (!$line) {
            throw new RuntimeException('Order line not found');
        }

        $currentQty = (int) $line['oqty'];
        if ($currentQty !== $qty) {
            if ($qtyLocked) {
                throw new RuntimeException('Cannot change quantity for Rejected or Delivered orders');
            }

            $diff = $qty - $currentQty;
            if ($diff > 0) {
                if (!decreaseMaterialsForOrder($conn, $fid, $diff)) {
                    throw new RuntimeException('Insufficient materials');
                }
            } else {
                restoreMaterialsForFurniture($conn, $fid, abs($diff));
            }

            $updLine = mysqli_prepare($conn, "UPDATE OrderFurnitures SET oqty = ? WHERE oid = ? AND fid = ?");
            mysqli_stmt_bind_param($updLine, 'iii', $qty, $oid, $fid);
            if (!mysqli_stmt_execute($updLine)) {
                mysqli_stmt_close($updLine);
                throw new RuntimeException('Failed to update order line');
            }
            mysqli_stmt_close($updLine);
        }
    }

    $deliveryOption = $orderRow['odeliveryoption'] ?? 'free';
    $paymentMethod = $orderRow['opaymentmethod'] ?? 'bank';

    $sumStmt = mysqli_prepare($conn,
        "SELECT SUM(ofu.oqty * f.fprice) AS total FROM OrderFurnitures ofu
         INNER JOIN Furnitures f ON ofu.fid = f.fid WHERE ofu.oid = ?");
    mysqli_stmt_bind_param($sumStmt, 'i', $oid);
    mysqli_stmt_execute($sumStmt);
    $sumRow = mysqli_fetch_assoc(mysqli_stmt_get_result($sumStmt));
    mysqli_stmt_close($sumStmt);

    $subtotal = (float) ($sumRow['total'] ?? 0);
    $total = calcOrderTotal($subtotal, $deliveryOption, $paymentMethod);

    if ($status === 3 && $oldStatus !== 3) {
        restoreMaterialsForOrder($conn, $oid);
    }

    if ($oldStatus === 3 && $status !== 3) {
        if (!deductMaterialsForWholeOrder($conn, $oid)) {
            throw new RuntimeException('Insufficient materials to reactivate order');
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

    if (!mysqli_stmt_execute($updOrder)) {
        mysqli_stmt_close($updOrder);
        throw new RuntimeException('Failed to update order');
    }
    mysqli_stmt_close($updOrder);

    mysqli_commit($conn);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
