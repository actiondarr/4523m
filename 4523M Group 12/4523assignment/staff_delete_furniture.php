<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireStaffLogin();

$items = [];
$result = mysqli_query($conn, "SELECT f.fid, f.fname, f.fdesc, f.fprice, f.fimage FROM Furnitures f ORDER BY f.fid");
while ($row = mysqli_fetch_assoc($result)) {
    $fid = (int) $row['fid'];
    $countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM OrderFurnitures WHERE fid = ?");
    mysqli_stmt_bind_param($countStmt, 'i', $fid);
    mysqli_stmt_execute($countStmt);
    $orderCount = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['cnt'];
    mysqli_stmt_close($countStmt);

    $items[] = [
        'id' => $fid,
        'name' => $row['fname'],
        'description' => $row['fdesc'],
        'price' => (float) $row['fprice'],
        'stock' => getFurnitureStock($conn, $fid),
        'orders' => $orderCount,
        'image' => furnitureImagePath($fid, $row['fimage']),
    ];
}

$success = isset($_GET['success']);
$errorMsg = '';
if (isset($_GET['error']) && $_GET['error'] === 'hasorders') {
    $errorMsg = 'Cannot delete: furniture has associated orders.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'deletefailed') {
    $errorMsg = 'Delete failed. Please try again.';
}
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Delete Furniture</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .pl-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.5rem; font-size: 0.875rem; }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; }
        .nav-active { color: #111827; border-bottom: 2px solid #111827; padding-bottom: 2px; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased">
    <?php $staffNavActive = 'delete'; require __DIR__ . '/includes/staff_header.php'; ?>
    <main class="max-w-7xl mx-auto px-4 py-10">
        <h1 class="text-3xl font-black mb-2">Delete Furniture</h1>
        <p class="text-sm text-gray-400 mb-6">Only furniture without associated orders can be deleted.</p>
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-6 flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-amber-500 text-xl"></i>
            <p class="text-sm text-amber-800"><strong>Warning:</strong> Deletion is permanent.</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border p-6 mb-6">
            <div class="relative">
                <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" id="searchFurniture" class="pl-input pl-12" placeholder="Search furniture by name or ID..." onkeyup="filterFurniture()">
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="text-left py-4 px-6 text-xs font-bold text-gray-500 uppercase">ID</th>
                            <th class="text-left py-4 px-6 text-xs font-bold text-gray-500 uppercase">Image</th>
                            <th class="text-left py-4 px-6 text-xs font-bold text-gray-500 uppercase">Name</th>
                            <th class="text-left py-4 px-6 text-xs font-bold text-gray-500 uppercase">Description</th>
                            <th class="text-center py-4 px-6 text-xs font-bold text-gray-500 uppercase">Price</th>
                            <th class="text-center py-4 px-6 text-xs font-bold text-gray-500 uppercase">Producible</th>
                            <th class="text-center py-4 px-6 text-xs font-bold text-gray-500 uppercase">Orders</th>
                            <th class="text-center py-4 px-6 text-xs font-bold text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="furnitureTableBody" class="divide-y"></tbody>
                </table>
            </div>
            <div id="emptyState" class="hidden py-16 text-center"><p class="text-gray-400">No furniture found</p></div>
        </div>
    </main>
    <div id="deleteModal" class="hidden fixed inset-0 bg-black/70 z-[100] flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-3xl p-8 max-w-md w-full shadow-2xl text-center">
            <div class="w-16 h-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fa-solid fa-trash text-2xl"></i></div>
            <h3 class="text-xl font-bold mb-2">Confirm Deletion</h3>
            <p class="text-sm text-gray-500 mb-6">Delete <strong id="deleteItemName"></strong>?</p>
            <form id="deleteForm" method="POST" action="actions/delete_furniture.php" class="flex gap-3">
                <input type="hidden" name="fid" id="deleteFid">
                <button type="submit" class="flex-1 bg-red-500 text-white font-bold py-3 rounded-xl">Delete</button>
                <button type="button" onclick="closeDeleteModal()" class="flex-1 border font-bold py-3 rounded-xl">Cancel</button>
            </form>
        </div>
    </div>
    <div id="cannotDeleteModal" class="hidden fixed inset-0 bg-black/70 z-[100] flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-3xl p-8 max-w-md w-full shadow-2xl text-center">
            <div class="w-16 h-16 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fa-solid fa-lock text-2xl"></i></div>
            <h3 class="text-xl font-bold mb-2">Cannot Delete</h3>
            <p class="text-sm text-gray-500 mb-6">This furniture has <strong id="orderCount"></strong> associated order(s).</p>
            <button onclick="closeCannotDeleteModal()" class="w-full bg-pl-yellow font-bold py-3 rounded-xl">Understood</button>
        </div>
    </div>
    <div id="successToast" class="<?= $success ? '' : 'hidden' ?> fixed bottom-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl flex items-center gap-3 z-[110]">
        <i class="fa-solid fa-circle-check text-green-400"></i><span class="text-sm font-medium">Furniture deleted successfully!</span>
    </div>
    <div id="errorToast" class="<?= $errorMsg ? '' : 'hidden' ?> fixed bottom-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl flex items-center gap-3 z-[110]">
        <i class="fa-solid fa-circle-exclamation text-amber-400"></i><span class="text-sm font-medium"><?= h($errorMsg) ?></span>
    </div>
    <script>
        let furniture = <?= json_encode($items, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        function renderFurniture(items) {
            const tbody = document.getElementById('furnitureTableBody');
            const empty = document.getElementById('emptyState');
            if (!items.length) { tbody.innerHTML = ''; empty.classList.remove('hidden'); return; }
            empty.classList.add('hidden');
            tbody.innerHTML = items.map(item => `
                <tr class="hover:bg-gray-50">
                    <td class="py-4 px-6 font-medium">${item.id}</td>
                    <td class="py-4 px-6"><div class="w-16 h-16 bg-gray-100 rounded-lg overflow-hidden"><img src="${item.image}" class="w-full h-full object-cover"></div></td>
                    <td class="py-4 px-6 font-medium">${item.name}</td>
                    <td class="py-4 px-6 text-sm text-gray-500 max-w-xs truncate">${item.description}</td>
                    <td class="py-4 px-6 text-center">$${item.price.toLocaleString()}</td>
                    <td class="py-4 px-6 text-center"><span class="${item.stock > 0 ? 'text-green-600' : 'text-red-500'}">${item.stock}</span></td>
                    <td class="py-4 px-6 text-center"><span class="${item.orders > 0 ? 'text-amber-600' : 'text-gray-400'}">${item.orders}</span></td>
                    <td class="py-4 px-6 text-center">
                        <button onclick="handleDeleteClick(${item.id})" class="${item.orders > 0 ? 'text-gray-300 cursor-not-allowed' : 'text-red-500 hover:text-red-600'}" ${item.orders > 0 ? 'disabled' : ''}><i class="fa-solid fa-trash text-lg"></i></button>
                    </td>
                </tr>`).join('');
        }
        function filterFurniture() {
            const s = document.getElementById('searchFurniture').value.toLowerCase();
            renderFurniture(furniture.filter(i => i.name.toLowerCase().includes(s) || String(i.id).includes(s)));
        }
        function handleDeleteClick(id) {
            const item = furniture.find(f => f.id === id);
            if (!item) return;
            if (item.orders > 0) {
                document.getElementById('orderCount').textContent = item.orders;
                document.getElementById('cannotDeleteModal').classList.remove('hidden');
            } else {
                document.getElementById('deleteItemName').textContent = item.name;
                document.getElementById('deleteFid').value = id;
                document.getElementById('deleteModal').classList.remove('hidden');
            }
        }
        function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); }
        function closeCannotDeleteModal() { document.getElementById('cannotDeleteModal').classList.add('hidden'); }
        renderFurniture(furniture);
        <?php if ($success): ?>setTimeout(() => document.getElementById('successToast').classList.add('hidden'), 3000);<?php endif; ?>
        <?php if ($errorMsg): ?>setTimeout(() => document.getElementById('errorToast').classList.add('hidden'), 4000);<?php endif; ?>
    </script>
</body>
</html>
