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
        $result = addItemToCart($conn, $fid, $qty);
        echo json_encode($result['success']
            ? ['success' => true]
            : ['success' => false, 'message' => $result['message']]);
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
        if ($stock <= 0) {
            array_splice($_SESSION['cart'], $index, 1);
            echo json_encode(['success' => true, 'removed' => true]);
            break;
        }
        $newQty = max(1, min($stock, $item['qty'] + $change));
        if ($newQty < 1) {
            array_splice($_SESSION['cart'], $index, 1);
            echo json_encode(['success' => true, 'removed' => true]);
            break;
        }
        $item['qty'] = $newQty;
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
