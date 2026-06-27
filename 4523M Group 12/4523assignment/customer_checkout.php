<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireCustomerLogin();
initCart();

$cid = (int) $_SESSION['user']['cid'];
$orderSuccess = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['cart'])) {
        $error = 'Your cart is empty.';
    } else {
        $block = trim($_POST['block'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $address = trim($block . ', ' . $district);
        $deliveryOption = $_POST['delivery'] ?? 'free';
        $deliveryDate = calcDeliveryDateTime($deliveryOption);
        $firstName = trim($_POST['firstName'] ?? '');
        $lastName = trim($_POST['lastName'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        $subtotal = 0;
        foreach ($_SESSION['cart'] as $item) {
            $subtotal += $item['totalAmount'];
            if (getFurnitureStock($conn, $item['fid']) < $item['qty']) {
                $error = 'Insufficient stock for ' . h($item['fname']);
                break;
            }
        }

        if (!$error) {
            foreach ($_SESSION['cart'] as $item) {
                if (!decreaseMaterialsForOrder($conn, $item['fid'], $item['qty'])) {
                    $error = 'Insufficient materials for ' . h($item['fname']);
                    break;
                }
            }
        }

        if (!$error) {
            $paymentOption = $_POST['payment'] ?? 'bank';
            $total = calcOrderTotal($subtotal, $deliveryOption, $paymentOption);

            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO Orders (ototalamount, cid, oexpecteddeliverydate, odeliveraddress, odeliveryoption, opaymentmethod, ostatus) VALUES (?, ?, ?, ?, ?, ?, 1)");
                mysqli_stmt_bind_param($stmt, 'idssss', $total, $cid, $deliveryDate, $address, $deliveryOption, $paymentOption);
                mysqli_stmt_execute($stmt);
                $oid = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                foreach ($_SESSION['cart'] as $item) {
                    $lineStmt = mysqli_prepare($conn, "INSERT INTO OrderFurnitures (oid, fid, oqty) VALUES (?, ?, ?)");
                    mysqli_stmt_bind_param($lineStmt, 'iii', $oid, $item['fid'], $item['qty']);
                    mysqli_stmt_execute($lineStmt);
                    mysqli_stmt_close($lineStmt);
                }
                updateCustomerShipping($conn, $cid, [
                    'firstName' => $firstName,
                    'lastName' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'block' => $block,
                    'district' => $district,
                ]);
                mysqli_commit($conn);
                $_SESSION['cart'] = [];
                $orderSuccess = true;
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = 'Order failed. Please try again.';
            }
        }
    }
}

$cart = $_SESSION['cart'];
$cartTotal = array_sum(array_column($cart, 'totalAmount'));
$user = currentUser();
$shipping = getCustomerShippingProfile($conn, $cid) ?? [
    'firstName' => '', 'lastName' => '', 'email' => '', 'phone' => '', 'block' => '', 'district' => '',
];
$orderDate = date('Y-m-d');
$defaultAddress = trim(($shipping['block'] ?? '') . ', ' . ($shipping['district'] ?? ''), ', ');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Checkout</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .bg-pl-yellow:hover { background-color: #f0c025; }
        .pl-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.75rem; font-size: 0.875rem; outline: none; transition: all 0.2s; }
        .pl-input:focus { border-color: #ffcc29; box-shadow: 0 0 0 3px rgba(255, 204, 41, 0.2); }
        .radio-card:checked + div { border-color: #ffcc29; background-color: #fefce8; }
        .radio-card:checked + div .check-icon { opacity: 1; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased min-h-screen">
    <header class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="text-xl font-bold tracking-tighter text-yellow-500"><i class="fa-solid fa-couch mr-1"></i>Premium Living. <span class="text-gray-400 font-normal text-sm ml-2 hidden sm:inline-block">Secure Checkout</span></div>
            <div class="flex items-center gap-4">
                <a href="about_us.php" class="text-sm text-gray-500 hover:text-gray-900 transition-colors"><i class="fa-solid fa-info-circle"></i> About Us</a>
                <a href="customer_order_list.php" class="text-sm text-gray-500 hover:text-gray-900 transition-colors"><i class="fa-solid fa-arrow-left"></i> Back to Cart</a>
                <a href="logout.php" class="text-gray-400 hover:text-black transition-colors"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </div>
    </header>
    <?php if (empty($cart) && !$orderSuccess): ?>
    <main class="max-w-5xl mx-auto px-4 py-20 text-center">
        <p class="text-gray-500 mb-4">Your cart is empty.</p>
        <a href="customer_product_list.php" class="text-yellow-600 font-bold">Browse Products</a>
    </main>
    <?php else: ?>
    <main class="max-w-5xl mx-auto px-4 py-10">
        <form method="POST" action="customer_checkout.php" id="checkoutForm" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden" onsubmit="return true;">
            <div class="p-8 border-b border-gray-100">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2"><span class="w-6 h-6 rounded-full bg-yellow-100 text-yellow-600 flex items-center justify-center text-sm">1</span> Delivery Options</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php foreach ([['free','Free Delivery','4 - 7 Working Days','Free'],['standard','Standard Delivery','2 - 3 Working Days','+$30'],['express','Express Delivery','Next Working Day','+$150']] as $i => $d): ?>
                    <label class="cursor-pointer relative">
                        <input type="radio" name="delivery" value="<?= $d[0] ?>" class="radio-card peer sr-only" <?= $i === 0 ? 'checked' : '' ?> onchange="updateSummary()">
                        <div class="border-2 border-gray-200 rounded-xl p-5 text-center transition-all hover:border-yellow-400 h-full relative">
                            <i class="fa-solid fa-circle-check check-icon absolute top-3 right-3 text-yellow-500 opacity-0 transition-opacity"></i>
                            <h3 class="font-bold text-gray-900 mb-1"><?= $d[1] ?></h3>
                            <p class="text-xs text-gray-500 mb-3"><?= $d[2] ?></p>
                            <span class="text-sm font-bold text-yellow-600"><?= $d[3] ?></span>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="p-8 border-b border-gray-100 bg-gray-50/50">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2"><span class="w-6 h-6 rounded-full bg-yellow-100 text-yellow-600 flex items-center justify-center text-sm">2</span> Shipping Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                    <div><label class="block text-xs font-bold text-gray-600 mb-1">Last Name *</label><input type="text" name="lastName" required class="pl-input bg-white" placeholder="e.g. Chan" value="<?= h($shipping['lastName']) ?>"></div>
                    <div><label class="block text-xs font-bold text-gray-600 mb-1">First Name *</label><input type="text" name="firstName" required class="pl-input bg-white" placeholder="e.g. Tai Man" value="<?= h($shipping['firstName']) ?>"></div>
                    <div><label class="block text-xs font-bold text-gray-600 mb-1">Email Address *</label><input type="email" name="email" required class="pl-input bg-white" value="<?= h($shipping['email']) ?>"></div>
                    <div><label class="block text-xs font-bold text-gray-600 mb-1">Phone Number *</label><input type="tel" name="phone" required class="pl-input bg-white" value="<?= h($shipping['phone']) ?>"></div>
                    <div><label class="block text-xs font-bold text-gray-600 mb-1">Block / Floor / Flat *</label><input type="text" name="block" required class="pl-input bg-white" value="<?= h($shipping['block']) ?>" oninput="updateSummary()"></div>
                    <div><label class="block text-xs font-bold text-gray-600 mb-1">District / Street / Building *</label><input type="text" name="district" required class="pl-input bg-white" value="<?= h($shipping['district']) ?>" oninput="updateSummary()"></div>
                    <div class="md:col-span-2"><label class="block text-xs font-bold text-gray-600 mb-1">Order Remarks (Optional)</label><textarea name="remarks" class="pl-input bg-white" rows="2"></textarea></div>
                </div>
            </div>
            <div class="p-8 border-b border-gray-100">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2"><span class="w-6 h-6 rounded-full bg-yellow-100 text-yellow-600 flex items-center justify-center text-sm">3</span> Payment Method</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <label class="cursor-pointer relative"><input type="radio" name="payment" value="bank" class="radio-card peer sr-only" checked onchange="updateSummary()"><div class="border-2 border-gray-200 rounded-xl p-5 text-center hover:border-yellow-400 h-full relative"><i class="fa-solid fa-circle-check check-icon absolute top-3 right-3 text-yellow-500 opacity-0"></i><h3 class="font-bold">Bank Transfer / FPS</h3><span class="text-xs text-green-600 font-bold">No Admin Fee</span></div></label>
                    <label class="cursor-pointer relative"><input type="radio" name="payment" value="credit" class="radio-card peer sr-only" onchange="updateSummary()"><div class="border-2 border-gray-200 rounded-xl p-5 text-center hover:border-yellow-400 h-full relative"><i class="fa-solid fa-circle-check check-icon absolute top-3 right-3 text-yellow-500 opacity-0"></i><h3 class="font-bold">Credit Card</h3><span class="text-xs text-gray-500">+3.6% Admin Fee</span></div></label>
                    <label class="cursor-pointer relative"><input type="radio" name="payment" value="cod" class="radio-card peer sr-only" onchange="updateSummary()"><div class="border-2 border-gray-200 rounded-xl p-5 text-center hover:border-yellow-400 h-full relative"><i class="fa-solid fa-circle-check check-icon absolute top-3 right-3 text-yellow-500 opacity-0"></i><h3 class="font-bold">Cash on Delivery</h3><span class="text-xs text-gray-500">+$50 Handling Fee</span></div></label>
                </div>
            </div>
            <div class="p-8 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2"><span class="w-6 h-6 rounded-full bg-yellow-100 text-yellow-600 flex items-center justify-center text-sm">4</span> Confirm Order</h2>
                <div class="bg-white p-4 rounded-xl border border-gray-200 mb-4 text-sm space-y-2">
                    <div class="flex justify-between"><span class="text-gray-500">Customer Code:</span><span class="font-medium"><?= h(formatCustomerCode($cid)) ?></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Order Date:</span><span class="font-medium"><?= h($orderDate) ?></span></div>
                    <div class="flex justify-between gap-4"><span class="text-gray-500 shrink-0">Delivery Address:</span><span class="font-medium text-right" id="sumDeliveryAddress"><?= h($defaultAddress) ?></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Expected Delivery Date:</span><span class="font-medium" id="sumDeliveryDate"><?= h(date('Y-m-d', strtotime('+4 days'))) ?></span></div>
                    <?php foreach ($cart as $item): ?>
                    <div class="flex justify-between border-t border-gray-50 pt-2"><span><?= h($item['fname']) ?> x<?= (int) $item['qty'] ?></span><span>HK$<?= number_format($item['totalAmount'], 0) ?></span></div>
                    <?php endforeach; ?>
                </div>
                <div class="bg-white p-6 rounded-xl border border-gray-200 mb-6">
                    <div class="flex justify-between text-sm mb-3"><span class="text-gray-500">Cart Subtotal:</span><span class="font-medium" id="sumSubtotal">HK$<?= number_format($cartTotal, 0) ?></span></div>
                    <div class="flex justify-between text-sm mb-3"><span class="text-gray-500">Delivery Fee:</span><span class="font-medium" id="sumDelivery">HK$0</span></div>
                    <div class="flex justify-between text-sm mb-4 pb-4 border-b border-gray-100"><span class="text-gray-500">Payment Admin Fee:</span><span class="font-medium" id="sumPayment">HK$0</span></div>
                    <div class="flex justify-between items-end"><span class="font-bold">Total Amount:</span><span class="text-3xl font-black text-red-600" id="sumTotal">HK$<?= number_format($cartTotal, 0) ?></span></div>
                </div>
                <?php if ($error): ?><p class="text-red-600 text-sm mb-4"><?= h($error) ?></p><?php endif; ?>
                <button type="submit" class="w-full bg-pl-yellow hover:bg-yellow-400 text-gray-900 font-bold py-4 rounded-xl shadow-md transition-all text-lg flex items-center justify-center gap-2"><i class="fa-solid fa-lock"></i> Complete Checkout</button>
            </div>
        </form>
    </main>
    <?php endif; ?>
    <div id="successOverlay" class="<?= $orderSuccess ? '' : 'hidden' ?> fixed inset-0 bg-black/60 z-[100] flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-3xl p-10 max-w-sm w-full text-center shadow-2xl">
            <div class="w-20 h-20 bg-green-50 text-green-500 rounded-full flex items-center justify-center mx-auto mb-6"><i class="fa-solid fa-check text-4xl"></i></div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Order Confirmed!</h3>
            <p class="text-sm text-gray-500 mb-8">Thank you! Your order has been placed successfully.</p>
            <button onclick="window.location.href='customer_order_list.php'" class="w-full bg-pl-yellow text-gray-900 font-bold py-3.5 rounded-xl hover:shadow-md transition-all shadow-sm">View My Orders</button>
        </div>
    </div>
    <script>
        const cartTotal = <?= (float) $cartTotal ?>;
        const orderDate = <?= json_encode($orderDate) ?>;

        function calcDeliveryMinDays(option) {
            if (option === 'express') return 1;
            if (option === 'standard') return 2;
            return 4;
        }

        function calcDeliveryDate(option) {
            const days = calcDeliveryMinDays(option);
            const date = new Date(orderDate + 'T00:00:00');
            date.setDate(date.getDate() + days);
            return date.toISOString().split('T')[0];
        }

        function updateDeliveryDateMin(option) {
            const deliveryDateInput = document.getElementById('deliveryDate');
            if (!deliveryDateInput) return;
            const minDate = calcDeliveryDate(option);
            deliveryDateInput.min = minDate;
            if (deliveryDateInput.value && deliveryDateInput.value < minDate) {
                deliveryDateInput.value = minDate;
            }
        }

        function getDeliveryAddress() {
            const block = document.querySelector('input[name="block"]')?.value.trim() || '';
            const district = document.querySelector('input[name="district"]')?.value.trim() || '';
            return [block, district].filter(Boolean).join(', ');
        }

        function updateSummary() {
            const deliveryOption = document.querySelector('input[name="delivery"]:checked')?.value || 'free';
            const paymentOption = document.querySelector('input[name="payment"]:checked')?.value || 'bank';
            let deliveryFee = deliveryOption === 'standard' ? 30 : (deliveryOption === 'express' ? 150 : 0);
            let paymentFee = paymentOption === 'credit' ? Math.round(cartTotal * 0.036) : (paymentOption === 'cod' ? 50 : 0);
            document.getElementById('sumDelivery').textContent = 'HK$' + deliveryFee.toLocaleString();
            document.getElementById('sumPayment').textContent = 'HK$' + paymentFee.toLocaleString();
            document.getElementById('sumTotal').textContent = 'HK$' + (cartTotal + deliveryFee + paymentFee).toLocaleString();
            document.getElementById('sumDeliveryDate').textContent = calcDeliveryDate(deliveryOption);
            document.getElementById('sumDeliveryAddress').textContent = getDeliveryAddress() || '—';
            updateDeliveryDateMin(deliveryOption);
        }
        updateSummary();
    </script>
</body>
</html>
