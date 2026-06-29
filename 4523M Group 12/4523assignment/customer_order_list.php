<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireCustomerLogin();

$toastMsg = '';
if (isset($_GET['cart_added']) && $_GET['cart_added'] === '1') {
    $toastMsg = 'Item added to your cart.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'stock') {
    $toastMsg = 'Could not add item — insufficient stock.';
}

initCart();

$cid = (int) $_SESSION['user']['cid'];
$user = currentUser();
$displayId = isCustomerLoggedIn() ? ($user['display'] ?? '') : '';

$sql = "SELECT o.oid, o.odate, o.ototalamount, o.cid, o.odeliverydate, o.oexpecteddeliverydate,
               o.odeliveryoption, o.odeliveraddress, o.ostatus,
               ofu.fid, ofu.oqty, f.fname, f.fprice, f.fimage
        FROM Orders o
        INNER JOIN OrderFurnitures ofu ON o.oid = ofu.oid
        INNER JOIN Furnitures f ON ofu.fid = f.fid
        WHERE o.cid = ?
        ORDER BY o.odate DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $cid);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$orderGroups = [];
while ($row = mysqli_fetch_assoc($result)) {
    $oid = (int) $row['oid'];
    $fid = (int) $row['fid'];
    $statusCode = (int) $row['ostatus'];

    if (!isset($orderGroups[$oid])) {
        $deliveryDisplay = getOrderDeliveryDisplay(
            $statusCode,
            $row['oexpecteddeliverydate'] ?? null,
            $row['odeliverydate'] ?? null
        );
        $deliveryOption = $row['odeliveryoption'] ?? 'free';
        $canCancel = canCustomerCancelOrder(
            $statusCode,
            $deliveryOption,
            $row['oexpecteddeliverydate'] ?? null,
            $row['odeliverydate'] ?? null
        );
        $orderGroups[$oid] = [
            'orderId' => $oid,
            'orderDate' => date('Y-m-d', strtotime($row['odate'])),
            'orderCode' => formatOrderCode($oid),
            'customerCode' => formatCustomerCode((int) $row['cid']),
            'orderTotal' => (float) $row['ototalamount'],
            'totalAmount' => (float) $row['ototalamount'],
            'deliveryAddress' => $row['odeliveraddress'],
            'deliveryOption' => $deliveryOption,
            'deliveryType' => formatDeliveryOptionLabel($deliveryOption),
            'deliveryDateLabel' => $deliveryDisplay['deliveryDateLabel'],
            'deliveryDateValue' => $deliveryDisplay['deliveryDateValue'],
            'deliveryDate' => $deliveryDisplay['deliveryDateValue'],
            'cancelDeliveryDate' => $deliveryDisplay['cancelDeliveryDate'],
            'canCancel' => $canCancel,
            'lockedReason' => $canCancel ? '' : ($statusCode === 3
                ? 'Order was rejected by staff'
                : ($deliveryOption === 'express'
                    ? 'Express orders cannot be cancelled'
                    : 'Locked (within 2 days of delivery or completed)')),
            'status' => orderStatusLabel($statusCode),
            'statusCode' => $statusCode,
            'items' => [],
        ];
    }

    $orderGroups[$oid]['items'][] = [
        'furnitureId' => $fid,
        'furnitureCode' => formatFurnitureCode($fid),
        'furnitureName' => $row['fname'],
        'img' => furnitureImagePath($fid, $row['fimage']),
        'quantity' => (int) $row['oqty'],
        'lineAmount' => (float) $row['fprice'] * (int) $row['oqty'],
    ];
}
mysqli_stmt_close($stmt);

$orders = array_values($orderGroups);

$cart = array_map(function ($item) {
    $item['itemCode'] = formatFurnitureCode((int) $item['fid']);
    return $item;
}, array_values($_SESSION['cart']));
if ($toastMsg === '' && isset($_GET['success']) && $_GET['success'] === 'cancelled') {
    $toastMsg = 'Order cancelled successfully.';
} elseif ($toastMsg === '' && isset($_GET['error']) && $_GET['error'] === 'express') {
    $toastMsg = 'Express orders cannot be cancelled.';
} elseif ($toastMsg === '' && isset($_GET['error']) && $_GET['error'] === 'rejected') {
    $toastMsg = 'This order was rejected and cannot be cancelled.';
} elseif ($toastMsg === '' && isset($_GET['error']) && $_GET['error'] === 'locked') {
    $toastMsg = 'This order cannot be cancelled (within 2 days of delivery or already completed).';
} elseif ($toastMsg === '' && isset($_GET['error']) && $_GET['error'] === 'notfound') {
    $toastMsg = 'Order not found.';
} elseif ($toastMsg === '' && isset($_GET['error']) && $_GET['error'] === 'cancelfailed') {
    $toastMsg = 'Cancel failed. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - My Orders</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .bg-pl-yellow:hover { background-color: #f0c025; }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover, .nav-active { color: #111827; }
        .nav-active { border-bottom: 2px solid #111827; padding-bottom: 2px; }
        .pl-select { border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 0.5rem 2rem 0.5rem 1rem; font-size: 0.875rem; outline: none; background-color: white; cursor: pointer; }
        .filter-btn { padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; border: 1px solid #e5e7eb; background: white; color: #6b7280; transition: all 0.2s; }
        .filter-btn:hover { border-color: #ffcc29; color: #111827; }
        .filter-btn.active { background-color: #ffcc29; border-color: #ffcc29; color: #111827; }
        input[type=number]::-webkit-inner-spin-button, input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased min-h-screen flex flex-col">
    <header class="bg-white border-b border-gray-100 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-10">
                <div class="text-xl font-bold text-yellow-500 tracking-tighter"><i class="fa-solid fa-couch mr-1"></i>Premium Living.</div>
                <nav class="hidden md:flex gap-6">
                    <a href="customer_product_list.php" class="nav-link">Products</a>
                    <a href="about_us.php" class="nav-link">About Us</a>
                    <a href="customer_order_list.php" class="nav-active">Cart & Orders</a>
                    <a href="customer_profile.php" class="nav-link">Profile</a>
                </nav>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-xs font-bold text-gray-400 uppercase"><?= h($displayId) ?></span>
                <a href="customer_product_list.php" class="text-gray-400 hover:text-black transition-colors" title="Products"><i class="fa-solid fa-couch text-lg"></i></a>
                <a href="logout.php" class="text-gray-400 hover:text-black transition-colors" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </div>
    </header>
    <main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 w-full">
        <div class="mb-16">
            <h2 class="text-2xl font-black text-gray-900 mb-6 flex items-center gap-3"><i class="fa-solid fa-cart-shopping text-yellow-500"></i> My Shopping Cart</h2>
            <div id="cartContainer" class="space-y-4"></div>
            <div id="cartSummary" class="hidden mt-6 bg-white border border-gray-200 rounded-2xl p-6 flex flex-col md:flex-row justify-between items-center gap-6 shadow-sm">
                <div><p class="text-sm text-gray-500 uppercase font-bold mb-1">Subtotal</p><p class="text-3xl font-black text-red-600" id="cartTotal">HK$0</p></div>
                <div class="flex gap-3 w-full md:w-auto">
                    <button onclick="clearCart()" class="px-6 py-3 border border-gray-200 text-gray-600 font-bold rounded-xl hover:bg-gray-50 flex items-center gap-2"><i class="fa-solid fa-trash-can"></i> Clear</button>
                    <a href="customer_checkout.php" class="px-10 py-3 bg-pl-yellow text-gray-900 font-bold rounded-xl hover:shadow-md flex items-center gap-2"><i class="fa-solid fa-credit-card"></i> Proceed to Checkout</a>
                </div>
            </div>
        </div>
        <div class="border-t border-gray-200 pt-10">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-end mb-8 gap-6">
                <div>
                    <h2 class="text-2xl font-black text-gray-900 flex items-center gap-3"><i class="fa-solid fa-box-open text-yellow-500"></i> Order History</h2>
                    <p class="text-sm text-gray-500 mt-1">Track delivery status for your completed orders.</p>
                </div>
                <div class="flex flex-col gap-3 w-full lg:w-auto">
                <div class="flex flex-wrap items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm">
                    <span class="text-xs font-bold text-gray-400 uppercase"><i class="fa-solid fa-filter mr-1"></i> Order Type:</span>
                    <button type="button" class="filter-btn active" data-delivery="all" onclick="setDeliveryFilter('all', this)">All Orders</button>
                    <button type="button" class="filter-btn" data-delivery="free" onclick="setDeliveryFilter('free', this)">Free Delivery</button>
                    <button type="button" class="filter-btn" data-delivery="standard" onclick="setDeliveryFilter('standard', this)">Standard Delivery</button>
                    <button type="button" class="filter-btn" data-delivery="express" onclick="setDeliveryFilter('express', this)">Express Delivery</button>
                </div>
                <div class="flex flex-wrap items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm">
                    <span class="text-xs font-bold text-gray-400 uppercase"><i class="fa-solid fa-arrow-down-a-z mr-1"></i> Sort By:</span>
                    <select id="sortColumn" class="pl-select text-sm font-medium" onchange="renderOrders()">
                        <option value="orderDate">Order Date</option>
                        <option value="totalAmount">Total Amount</option>
                        <option value="deliveryDate">Delivery Date</option>
                    </select>
                    <select id="sortDirection" class="pl-select text-sm font-medium" onchange="renderOrders()">
                        <option value="desc">Descending</option>
                        <option value="asc">Ascending</option>
                    </select>
                </div>
                </div>
            </div>
            <div id="orderListContainer" class="space-y-6"></div>
        </div>
    </main>
    <div id="deleteModal" class="hidden fixed inset-0 bg-black/60 z-[100] flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl p-8 max-w-md w-full shadow-2xl">
            <div class="w-16 h-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mb-6"><i class="fa-solid fa-triangle-exclamation text-3xl"></i></div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Cancel Order?</h3>
            <p class="text-sm text-gray-500 mb-6">Are you sure you want to cancel order <span id="modalOrderId" class="font-bold"></span>? Stock will be released.</p>
            <form id="deleteForm" method="POST" action="actions/delete_order.php" class="flex gap-3">
                <input type="hidden" name="oid" id="deleteOid">
                <button type="button" onclick="closeDeleteModal()" class="flex-1 py-3 px-4 bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold rounded-xl">Keep Order</button>
                <button type="submit" class="flex-1 py-3 px-4 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl flex items-center justify-center gap-2"><i class="fa-solid fa-trash-can"></i> Yes, Cancel</button>
            </form>
        </div>
    </div>
    <div id="toast" class="<?= $toastMsg ? '' : 'hidden' ?> fixed bottom-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl flex items-center gap-3 z-[100]">
        <i class="fa-solid fa-circle-check text-green-400"></i>
        <span id="toastMessage" class="text-sm font-medium"><?= h($toastMsg) ?></span>
    </div>
    <script>
        let cart = <?= json_encode($cart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let orders = <?= json_encode($orders, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let activeDeliveryFilter = 'all';

        document.addEventListener('DOMContentLoaded', () => {
            renderCart();
            renderOrders();
            <?php if ($toastMsg): ?>
            showToast(<?= json_encode($toastMsg) ?>);
            <?php endif; ?>
        });

        function setDeliveryFilter(delivery, btn) {
            activeDeliveryFilter = delivery;
            document.querySelectorAll('.filter-btn').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
            renderOrders();
        }

        function renderCart() {
            const container = document.getElementById('cartContainer');
            const summary = document.getElementById('cartSummary');
            if (cart.length === 0) {
                container.innerHTML = `<div class="text-center py-12 bg-white rounded-2xl border border-dashed"><i class="fa-solid fa-basket-shopping text-5xl text-gray-200 mb-3"></i><h3 class="text-lg font-bold text-gray-600">Your cart is empty</h3><a href="customer_product_list.php" class="inline-block mt-4 px-6 py-2 bg-gray-100 font-bold rounded-lg text-sm">Browse Products</a></div>`;
                summary.classList.add('hidden');
                return;
            }
            summary.classList.remove('hidden');
            let total = 0;
            container.innerHTML = cart.map((item, index) => {
                total += item.totalAmount;
                return `<div class="bg-white border rounded-xl p-5 shadow-sm flex flex-col sm:flex-row items-center gap-6">
                    <div class="w-20 h-20 bg-gray-50 rounded-lg overflow-hidden"><img src="${item.img}" class="w-full h-full object-cover"></div>
                    <div class="flex-1"><h3 class="font-bold text-lg">${item.fname}</h3><p class="text-xs text-gray-400">Item Code: ${item.itemCode} | HK$${item.price.toLocaleString()}</p></div>
                    <div class="flex items-center gap-4">
                        <div class="flex items-center border rounded bg-gray-50 h-10">
                            <button type="button" onclick="updateCartQty(${index}, -1)" class="w-8 font-bold">−</button>
                            <span class="w-10 text-center text-sm">${item.qty}</span>
                            <button type="button" onclick="updateCartQty(${index}, 1)" class="w-8 font-bold">+</button>
                        </div>
                        <span class="font-black text-red-600">HK$${item.totalAmount.toLocaleString()}</span>
                        <button onclick="removeCartItem(${index})" class="text-gray-400 hover:text-red-500"><i class="fa-solid fa-xmark text-xl"></i></button>
                    </div></div>`;
            }).join('');
            document.getElementById('cartTotal').textContent = 'HK$' + total.toLocaleString();
        }

        function cartAction(action, extra = {}) {
            const fd = new FormData();
            fd.append('action', action);
            Object.entries(extra).forEach(([k,v]) => fd.append(k, v));
            return fetch('actions/cart_action.php', { method: 'POST', body: fd }).then(r => r.json()).then(data => { if (data.success) location.reload(); });
        }
        function updateCartQty(index, change) { cartAction('update', { index, change }); }
        function removeCartItem(index) { cartAction('remove', { index }); }
        function clearCart() { if (confirm('Empty your cart?')) cartAction('clear'); }

        function getStatusStyle(status) {
            const map = { 'Open':'bg-blue-100 text-blue-700 border-blue-200', 'Approved':'bg-yellow-100 text-yellow-700 border-yellow-200', 'Delivered':'bg-green-100 text-green-700 border-green-200', 'Cancelled':'bg-red-100 text-red-700 border-red-200', 'Rejected':'bg-red-100 text-red-700 border-red-200' };
            return map[status] || 'bg-gray-100 text-gray-700 border-gray-200';
        }

        function renderOrders() {
            const container = document.getElementById('orderListContainer');
            const col = document.getElementById('sortColumn').value;
            const dir = document.getElementById('sortDirection').value;
            let filtered = activeDeliveryFilter === 'all'
                ? [...orders]
                : orders.filter(order => order.deliveryOption === activeDeliveryFilter);
            let sorted = filtered.sort((a,b) => {
                let va = a[col], vb = b[col];
                if (va < vb) return dir === 'asc' ? -1 : 1;
                if (va > vb) return dir === 'asc' ? 1 : -1;
                return 0;
            });
            if (sorted.length === 0) {
                container.innerHTML = `<div class="text-center py-16 bg-white rounded-2xl border"><h2 class="text-lg font-bold text-gray-600">No orders match this filter</h2></div>`;
                return;
            }
            container.innerHTML = sorted.map(order => {
                const deletable = order.canCancel;
                const lockedLabel = order.lockedReason || 'Locked';
                const itemsHtml = order.items.map(item => `
                    <div class="flex items-center gap-3 py-2 border-b border-gray-50 last:border-0">
                        <div class="w-16 h-16 bg-gray-50 rounded-lg overflow-hidden shrink-0"><img src="${item.img}" class="w-full h-full object-cover" alt=""></div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-gray-900">${item.furnitureName}</h3>
                            <p class="text-xs text-gray-500">Item Code: ${item.furnitureCode} | Qty: ${item.quantity}</p>
                        </div>
                    </div>`).join('');
                return `<div class="bg-white border rounded-2xl p-6 shadow-sm flex flex-col lg:flex-row gap-6 lg:items-start">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="text-sm font-bold">Order Code: ${order.orderCode}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border ${getStatusStyle(order.status)}">${order.status}</span>
                            <span class="text-[10px] text-gray-400 font-bold uppercase">${order.items.length} item${order.items.length > 1 ? 's' : ''}</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-0">${itemsHtml}</div>
                            <div class="text-sm space-y-2">
                                <div><span class="text-gray-400 w-32 inline-block">Customer Code:</span><span class="font-medium">${order.customerCode}</span></div>
                                <div><span class="text-gray-400 w-32 inline-block">Order Date:</span><span class="font-medium">${order.orderDate}</span></div>
                                <div><span class="text-gray-400 w-32 inline-block">Delivery Type:</span><span class="font-medium">${order.deliveryType}</span></div>
                                <div><span class="text-gray-400 w-32 inline-block">${order.deliveryDateLabel}</span><span class="font-medium">${order.deliveryDateValue}</span></div>
                                <div><span class="text-gray-400 w-32 inline-block">Address:</span><span class="font-medium">${order.deliveryAddress}</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col items-end lg:w-48 border-t lg:border-t-0 lg:border-l lg:pl-6 pt-4 lg:pt-0 shrink-0">
                        <p class="text-[10px] text-gray-400 uppercase font-bold">Total Amount</p>
                        <p class="text-xl font-black mb-4">HK$${order.orderTotal.toLocaleString()}</p>
                        ${deletable ? `<button onclick="openDeleteModal(${order.orderId}, '${order.orderCode}')" class="px-4 py-2 border border-red-200 text-red-600 font-bold rounded-lg text-sm"><i class="fa-solid fa-xmark"></i> Cancel Order</button>` : `<button disabled title="${lockedLabel}" class="px-4 py-2 bg-gray-50 text-gray-400 border rounded-lg text-sm cursor-not-allowed"><i class="fa-solid fa-lock"></i> ${lockedLabel}</button>`}
                    </div></div>`;
            }).join('');
        }

        function openDeleteModal(oid, orderCode) {
            document.getElementById('modalOrderId').textContent = orderCode;
            document.getElementById('deleteOid').value = oid;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); }
        function showToast(msg) {
            document.getElementById('toastMessage').textContent = msg;
            document.getElementById('toast').classList.remove('hidden');
            setTimeout(() => document.getElementById('toast').classList.add('hidden'), 3000);
        }
    </script>
</body>
</html>
