<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

$products = fetchAllFurnitureWithStock($conn);
$user = currentUser();
$displayId = isCustomerLoggedIn() ? ($user['display'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Collection</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .bg-pl-yellow:hover { background-color: #f0c025; }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover, .nav-active { color: #111827; }
        .nav-active { border-bottom: 2px solid #111827; padding-bottom: 2px; }
        .filter-btn { padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; border: 1px solid #e5e7eb; background: white; color: #6b7280; transition: all 0.2s; }
        .filter-btn:hover { border-color: #ffcc29; color: #111827; }
        .filter-btn.active { background-color: #ffcc29; border-color: #ffcc29; color: #111827; }
    </style>
</head>
<body class="bg-white text-gray-800 antialiased">
    <header class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-10">
                <div class="text-xl font-bold text-yellow-500 tracking-tighter">
                    <i class="fa-solid fa-couch mr-1"></i>Premium Living.
                </div>
                <nav class="hidden md:flex gap-6">
                    <a href="customer_product_list.php" class="nav-active">Products</a>
                    <a href="about_us.php" class="nav-link">About Us</a>
                    <a href="customer_order_list.php" class="nav-link">My Orders</a>
                    <a href="customer_profile.php" class="nav-link">Profile</a>
                </nav>
            </div>
            <div class="flex items-center gap-4">
                <?php if ($displayId): ?><span class="text-xs font-bold text-gray-400 uppercase"><?= h($displayId) ?></span><?php endif; ?>
                <button onclick="location.href='customer_order_list.php'" class="text-gray-400 hover:text-black transition-colors" title="Shopping Cart">
                    <i class="fa-solid fa-shopping-cart text-lg"></i>
                </button>
                <a href="<?= isCustomerLoggedIn() ? 'logout.php' : 'login.php' ?>" class="text-gray-400 hover:text-black transition-colors" title="<?= isCustomerLoggedIn() ? 'Logout' : 'Login' ?>">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </header>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-end mb-6 gap-4">
            <div>
                <h1 class="text-3xl font-black">Furniture Collection</h1>
                <p class="text-sm text-gray-400">Discover our handcrafted premium items.</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto">
                <div class="relative flex-1 sm:min-w-[240px]">
                    <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchInput" placeholder="Search by name, code, description..." oninput="applyFilters()"
                           class="w-full pl-10 pr-4 py-2 text-sm border border-gray-200 rounded-lg bg-gray-50 focus:outline-none focus:border-yellow-400">
                </div>
                <select id="sort" onchange="applyFilters()" class="text-sm border-none bg-gray-50 rounded-lg p-2 focus:ring-0 cursor-pointer">
                <option value="default">Sort by: Featured</option>
                <option value="low">Price: Low to High</option>
                <option value="high">Price: High to Low</option>
                <option value="name">Name: A to Z</option>
                <option value="stock">Stock: High to Low</option>
            </select>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3 mb-10">
            <span class="text-xs font-bold text-gray-400 uppercase"><i class="fa-solid fa-filter mr-1"></i> Collection:</span>
            <button type="button" class="filter-btn active" onclick="setCategoryFilter('all', this)">All Products</button>
            <button type="button" class="filter-btn" onclick="setCategoryFilter('seating', this)">Seating Collection</button>
            <button type="button" class="filter-btn" onclick="setCategoryFilter('tables', this)">Tables</button>
            <button type="button" class="filter-btn" onclick="setCategoryFilter('storage', this)">Storage</button>
        </div>
        <div id="grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8"></div>
    </main>
    <script>
        const products = <?= json_encode(array_map(function ($p) {
            $fid = (int) $p['fid'];
            $category = getFurnitureCategory($fid);
            return [
                'id' => $fid,
                'code' => formatFurnitureCode($fid),
                'name' => $p['fname'],
                'desc' => $p['fdesc'],
                'price' => $p['fprice'],
                'stock' => $p['stock'],
                'img' => $p['fimage'],
                'category' => $category,
            ];
        }, $products), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let activeCategory = 'all';

        function setCategoryFilter(category, btn) {
            activeCategory = category;
            document.querySelectorAll('.filter-btn').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
            applyFilters();
        }

        function render(data) {
            const container = document.getElementById('grid');
            container.innerHTML = data.map(p => `
                <div class="group border border-gray-100 rounded-2xl overflow-hidden hover:shadow-xl transition-all">
                    <div class="h-64 bg-gray-50 relative overflow-hidden flex items-center justify-center text-gray-300">
                        ${p.img ? `<img src="${p.img}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" onerror="this.outerHTML='<i class=\\'fa-solid fa-image text-4xl\\'></i>'">` : '<i class="fa-solid fa-image text-4xl"></i>'}
                        ${p.stock === 0 ? '<span class="absolute top-4 left-4 bg-red-600 text-white text-[10px] px-2 py-1 rounded-full font-bold uppercase">Sold Out</span>' : ''}
                    </div>
                    <div class="p-5">
                        <p class="text-[10px] text-gray-400 font-bold uppercase mb-1">${p.code}</p>
                        <h3 class="font-bold text-gray-900">${p.name}</h3>
                        <p class="text-xs text-gray-500 mt-1 line-clamp-2">${p.desc || ''}</p>
                        <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-50">
                            <span class="text-lg font-black">HK$${Number(p.price).toLocaleString()}</span>
                            <span class="text-[10px] font-bold ${p.stock > 0 ? 'text-green-500' : 'text-red-500'} uppercase">Stock: ${p.stock}</span>
                        </div>
                        ${p.stock > 0
                            ? `<a href="customer_make_order.php?id=${p.id}" class="block w-full mt-4 bg-pl-yellow text-center text-gray-900 font-bold py-3 rounded-xl text-sm transition-all">Order Now</a>`
                            : `<button disabled class="w-full mt-4 bg-gray-100 text-gray-400 font-bold py-3 rounded-xl text-sm cursor-not-allowed">Unavailable</button>`}
                    </div>
                </div>
            `).join('');
        }

        function applyFilters() {
            const val = document.getElementById('sort').value;
            const query = (document.getElementById('searchInput').value || '').trim().toLowerCase();
            let filtered = activeCategory === 'all'
                ? [...products]
                : products.filter(p => p.category === activeCategory);
            if (query) {
                filtered = filtered.filter(p =>
                    p.name.toLowerCase().includes(query) ||
                    p.code.toLowerCase().includes(query) ||
                    (p.desc || '').toLowerCase().includes(query)
                );
            }
            if (val === 'low') filtered.sort((a,b) => a.price - b.price);
            else if (val === 'high') filtered.sort((a,b) => b.price - a.price);
            else if (val === 'name') filtered.sort((a,b) => a.name.localeCompare(b.name));
            else if (val === 'stock') filtered.sort((a,b) => b.stock - a.stock);
            render(filtered);
        }
        applyFilters();
    </script>
</body>
</html>
