<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($_GET['id']) || trim((string) $_GET['id']) === '') {
    header('Location: customer_product_list.php');
    exit;
}

$fid = (int) $_GET['id'];
$stmt = mysqli_prepare($conn, "SELECT fid, fname, fdesc, fprice, fimage FROM Furnitures WHERE fid = ?");
mysqli_stmt_bind_param($stmt, 'i', $fid);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product) {
    header('Location: customer_product_list.php');
    exit;
}

$stock = getFurnitureStock($conn, $fid);
$img = furnitureImagePath($fid, $product['fimage']);
$user = currentUser();
$displayId = isCustomerLoggedIn() ? ($user['display'] ?? '') : '';
$originalPrice = round((float) $product['fprice'] * 1.15, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Product Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .bg-pl-yellow:hover { background-color: #f0c025; }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover, .nav-active { color: #111827; }
        .nav-active { border-bottom: 2px solid #111827; padding-bottom: 2px; }
        input[type=number]::-webkit-inner-spin-button, input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    </style>
</head>
<body class="bg-white text-gray-800 font-sans antialiased min-h-screen flex flex-col">
    <header class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-10">
                <div class="text-xl font-bold text-yellow-500 tracking-tighter">Premium Living.</div>
                <nav class="hidden md:flex gap-6">
                    <a href="customer_product_list.php" class="nav-active">Products</a>
                    <a href="about_us.php" class="nav-link">About Us</a>
                    <a href="customer_order_list.php" class="nav-link">Cart & Orders</a>
                    <a href="customer_profile.php" class="nav-link">Profile</a>
                </nav>
            </div>
            <div class="flex items-center gap-4">
                <?php if ($displayId): ?><span class="text-xs font-bold text-gray-400 uppercase"><?= h($displayId) ?></span><?php endif; ?>
                <button onclick="location.href='customer_order_list.php'" class="text-gray-400 hover:text-black transition-colors" title="Shopping Cart"><i class="fa-solid fa-shopping-cart text-lg"></i></button>
                <a href="<?= isCustomerLoggedIn() ? 'logout.php' : 'login.php' ?>" class="text-gray-400 hover:text-black transition-colors" title="<?= isCustomerLoggedIn() ? 'Logout' : 'Login' ?>"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </div>
    </header>
    <main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 w-full">
        <nav class="text-[11px] text-gray-400 mb-8 flex gap-2 uppercase tracking-wider">
            <a href="customer_product_list.php" class="hover:text-black transition-colors">Products</a>
            <span>/</span>
            <span class="text-black font-bold"><?= h($product['fname']) ?></span>
        </nav>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20">
            <div class="space-y-4">
                <div class="w-full aspect-[4/3] bg-gray-50 rounded-2xl overflow-hidden flex items-center justify-center border border-gray-100 relative group cursor-pointer">
                    <img id="mainProductImg" src="<?= h($img) ?>" alt="Product Image" class="w-full h-full object-cover">
                    <div class="absolute top-4 right-4 w-10 h-10 bg-white/80 backdrop-blur rounded-full flex items-center justify-center text-gray-600 shadow-sm opacity-0 group-hover:opacity-100 transition-opacity">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                </div>
            </div>
            <div class="flex flex-col pt-2">
                <p class="text-xs font-bold text-gray-400 uppercase mb-2"><?= h(formatFurnitureCode((int) $product['fid'])) ?></p>
                <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4 leading-tight"><?= h($product['fname']) ?></h1>
                <div class="flex items-center gap-3 mb-4">
                    <span class="text-lg text-gray-400 line-through">HKD <?= number_format($originalPrice, 2) ?></span>
                    <span class="text-2xl font-bold text-red-600">HKD <?= number_format((float) $product['fprice'], 2) ?></span>
                </div>
                <p class="text-sm font-bold <?= $stock > 0 ? 'text-green-600' : 'text-red-500' ?> mb-6 uppercase">Available Stock: <?= $stock ?></p>
                <div class="mb-8">
                    <label class="block text-sm font-medium text-gray-700 mb-3">Quantity</label>
                    <div class="flex items-center border border-gray-300 rounded-lg w-48 h-12 overflow-hidden bg-white">
                        <button type="button" id="btnMinus" class="w-12 h-full text-gray-500 hover:bg-gray-100 transition-colors flex items-center justify-center text-lg"><i class="fa-solid fa-minus"></i></button>
                        <input type="number" id="orderQuantity" value="1" min="1" max="<?= max(1, $stock) ?>" class="flex-1 h-full text-center text-sm font-medium border-none p-0 focus:ring-0">
                        <button type="button" id="btnPlus" class="w-12 h-full text-gray-500 hover:bg-gray-100 transition-colors flex items-center justify-center text-lg"><i class="fa-solid fa-plus"></i></button>
                    </div>
                </div>
                <button onclick="addToCart()" <?= $stock <= 0 ? 'disabled' : '' ?> class="w-full bg-pl-yellow text-gray-900 font-bold py-4 rounded-xl shadow-md hover:shadow-lg hover:bg-yellow-400 transition-all flex items-center justify-center gap-2 mb-10 disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-cart-plus"></i> Add to Shopping Cart
                </button>
                <div class="border-t border-gray-100 pt-8 mt-auto">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-4">Description</h3>
                    <div class="prose prose-sm text-gray-500 space-y-4">
                        <p><strong>Description:</strong> <?= h($product['fdesc']) ?></p>
                        <p><strong>Delivery & Installation:</strong><br>
                        - <b>Free Delivery:</b> 4 - 7 Working Days (Free)<br>
                        - <b>Standard Delivery:</b> 2 - 3 Working Days (+$30)<br>
                        - <b>Express Delivery:</b> Next Working Day (+$150)</p>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <div id="successOverlay" class="hidden fixed inset-0 bg-black/60 z-[100] flex items-center justify-center p-4 backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-3xl p-10 max-w-sm w-full text-center shadow-2xl transform scale-95 transition-all">
            <div class="w-20 h-20 bg-green-50 text-green-500 rounded-full flex items-center justify-center mx-auto mb-6"><i class="fa-solid fa-check text-4xl"></i></div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Added to Cart!</h3>
            <p class="text-sm text-gray-500 mb-8">The item has been added to your shopping cart.</p>
            <div class="space-y-3">
                <button onclick="window.location.href='customer_order_list.php'" class="w-full bg-gray-900 text-white font-bold py-3.5 rounded-xl hover:bg-black transition-all shadow-md">View Cart & Orders</button>
                <button onclick="window.location.href='customer_product_list.php'" class="w-full bg-white border border-gray-200 text-gray-700 font-bold py-3.5 rounded-xl hover:bg-gray-50 transition-all">Continue Shopping</button>
            </div>
        </div>
    </div>
    <footer class="py-8 text-center border-t border-gray-100 text-xs text-gray-400">&copy; 2026 Premium Living Furniture | ITP4523M Project</footer>
    <script>
        const maxStock = <?= (int) $stock ?>;
        const productFid = <?= (int) $product['fid'] ?>;
        const isLoggedIn = <?= isCustomerLoggedIn() ? 'true' : 'false' ?>;

        document.getElementById('btnMinus').addEventListener('click', () => adjustQty(-1));
        document.getElementById('btnPlus').addEventListener('click', () => adjustQty(1));

        function adjustQty(change) {
            const qtyInput = document.getElementById('orderQuantity');
            let q = parseInt(qtyInput.value) || 1;
            q = Math.max(1, Math.min(maxStock, q + change));
            qtyInput.value = q;
        }

        function addToCart() {
            if (!isLoggedIn) {
                const qty = parseInt(document.getElementById('orderQuantity').value) || 1;
                const params = new URLSearchParams({
                    pending_fid: String(productFid),
                    pending_qty: String(qty),
                    redirect: 'customer_order_list.php'
                });
                window.location.href = 'login.php?' + params.toString();
                return;
            }
            const qty = parseInt(document.getElementById('orderQuantity').value) || 1;
            const fd = new FormData();
            fd.append('action', 'add');
            fd.append('fid', productFid);
            fd.append('qty', qty);
            fetch('actions/cart_action.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('successOverlay').classList.remove('hidden');
                    } else {
                        alert(data.message || 'Could not add to cart');
                    }
                });
        }
    </script>
</body>
</html>
