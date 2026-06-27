<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../Connections/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isCustomerLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

initCart();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        $fid = (int) ($_POST['fid'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        $stmt = mysqli_prepare($conn, "SELECT fid, fname, fprice, fimage FROM Furnitures WHERE fid = ?");
        mysqli_stmt_bind_param($stmt, 'i', $fid);
        mysqli_stmt_execute($stmt);
        $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }
        $stock = getFurnitureStock($conn, $fid);
        if ($qty > $stock) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            exit;
        }
        $img = furnitureImagePath($fid, $product['fimage']);
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['fid'] === $fid) {
                $item['qty'] = min($stock, $item['qty'] + $qty);
                $item['totalAmount'] = $item['qty'] * (float) $product['fprice'];
                $found = true;
                break;
            }
        }
        unset($item);
        if (!$found) {
            $_SESSION['cart'][] = [
                'fid' => $fid,
                'fname' => $product['fname'],
                'price' => (float) $product['fprice'],
                'qty' => $qty,
                'totalAmount' => $qty * (float) $product['fprice'],
                'img' => $img,
            ];
        }
        echo json_encode(['success' => true]);
        break;

    case 'update':
        $index = (int) ($_POST['index'] ?? -1);
        $change = (int) ($_POST['change'] ?? 0);
        if (!isset($_SESSION['cart'][$index])) {
            echo json_encode(['success' => false]);
            exit;
        }
        $item = &$_SESSION['cart'][$index];
        $stock = getFurnitureStock($conn, $item['fid']);
        $item['qty'] = max(1, min($stock, $item['qty'] + $change));
        $item['totalAmount'] = $item['qty'] * $item['price'];
        echo json_encode(['success' => true]);
        break;

    case 'remove':
        $index = (int) ($_POST['index'] ?? -1);
        if (isset($_SESSION['cart'][$index])) {
            array_splice($_SESSION['cart'], $index, 1);
        }
        echo json_encode(['success' => true]);
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
