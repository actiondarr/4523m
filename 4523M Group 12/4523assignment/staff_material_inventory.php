<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireStaffLogin();

$materials = fetchAllMaterials($conn);
$user = currentUser();
$toastMsg = '';
if (isset($_GET['success']) && $_GET['success'] === 'restocked') {
    $toastMsg = 'Material restocked successfully.';
} elseif (isset($_GET['success']) && $_GET['success'] === 'inserted') {
    $toastMsg = 'New material type added successfully.';
} elseif (isset($_GET['success']) && $_GET['success'] === 'updated') {
    $toastMsg = 'Material updated successfully.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'restock') {
    $toastMsg = 'Restock failed. Please check your input.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'insert') {
    $toastMsg = 'Failed to add material. Please check your input.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'update') {
    $toastMsg = 'Failed to update material. Please check your input.';
}
$lowThreshold = materialLowStockThreshold();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Material Inventory</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .pl-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.85rem; font-size: 0.875rem; outline: none; }
        .pl-input:focus { border-color: #ffcc29; box-shadow: 0 0 0 3px rgba(255, 204, 41, 0.2); }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; }
        .nav-active { color: #111827; border-bottom: 2px solid #111827; padding-bottom: 2px; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased">
    <?php $staffNavActive = 'material'; require __DIR__ . '/includes/staff_header.php'; ?>
    <main class="max-w-7xl mx-auto px-4 py-10">
        <div class="mb-8">
            <h1 class="text-3xl font-black text-gray-900">Material Inventory</h1>
            <p class="text-sm text-gray-400 mt-2">View, restock, and add new material types.</p>
        </div>

        <div class="bg-blue-50 border border-blue-100 rounded-2xl p-4 mb-8 flex items-start gap-3">
            <i class="fa-solid fa-circle-info text-blue-500 mt-0.5"></i>
            <p class="text-sm text-blue-900">Furniture stock is calculated from raw materials. Restock materials below to increase available units. View product stock on <a href="staff_furniture_inventory.php" class="font-bold underline">Furniture Inventory</a>.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                    <h2 class="text-lg font-bold">Current Material Stock</h2>
                    <span class="text-xs text-gray-400">Low stock: below <?= (int) $lowThreshold ?></span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left py-3 px-4 text-xs font-bold text-gray-500 uppercase">Material Code</th>
                                <th class="text-left py-3 px-4 text-xs font-bold text-gray-500 uppercase">Name</th>
                                <th class="text-right py-3 px-4 text-xs font-bold text-gray-500 uppercase">Quantity</th>
                                <th class="text-left py-3 px-4 text-xs font-bold text-gray-500 uppercase">Unit</th>
                                <th class="text-center py-3 px-4 text-xs font-bold text-gray-500 uppercase">Status</th>
                                <th class="text-center py-3 px-4 text-xs font-bold text-gray-500 uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php if (empty($materials)): ?>
                            <tr><td colspan="6" class="py-8 text-center text-gray-400">No materials in inventory.</td></tr>
                            <?php else: ?>
                            <?php foreach ($materials as $m): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4 font-medium"><?= h($m['code']) ?></td>
                                <td class="py-3 px-4"><?= h($m['name']) ?></td>
                                <td class="py-3 px-4 text-right font-bold"><?= number_format($m['qty']) ?></td>
                                <td class="py-3 px-4"><?= h($m['unit']) ?></td>
                                <td class="py-3 px-4 text-center">
                                    <?php if ($m['isLow']): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-700 border border-amber-200">Low</span>
                                    <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-green-100 text-green-700 border border-green-200">OK</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button type="button" class="btn-edit-material text-blue-600 font-bold text-xs hover:underline mr-3" data-mid="<?= (int) $m['mid'] ?>" data-name="<?= h($m['name']) ?>" data-unit="<?= h($m['unit']) ?>">Edit</button>
                                    <button type="button" class="btn-restock-material text-yellow-600 font-bold text-xs hover:underline" data-mid="<?= (int) $m['mid'] ?>">Restock</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border p-6">
                    <h2 class="text-lg font-bold mb-4 flex items-center gap-2"><i class="fa-solid fa-boxes-stacked text-yellow-500"></i> Restock Material</h2>
                    <form method="POST" action="actions/restock_material.php" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold mb-2">Material <span class="text-red-500">*</span></label>
                            <select name="mid" id="restockMid" class="pl-input bg-white" required>
                                <option value="">Select material...</option>
                                <?php foreach ($materials as $m): ?>
                                <option value="<?= (int) $m['mid'] ?>"><?= h($m['code'] . ' — ' . $m['name']) ?> (<?= number_format($m['qty']) ?> <?= h($m['unit']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Add Quantity <span class="text-red-500">*</span></label>
                            <input type="number" name="addQty" id="restockQty" min="1" class="pl-input" placeholder="e.g. 100" required>
                        </div>
                        <button type="submit" class="w-full bg-pl-yellow font-bold py-3 rounded-xl flex items-center justify-center gap-2">
                            <i class="fa-solid fa-plus"></i> Confirm Restock
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border p-6">
                    <h2 class="text-lg font-bold mb-4 flex items-center gap-2"><i class="fa-solid fa-box text-yellow-500"></i> Add New Material Type</h2>
                    <p class="text-xs text-gray-400 mb-4">Material code will be auto-generated by the system.</p>
                    <form method="POST" action="actions/insert_material.php" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold mb-2">Material Name <span class="text-red-500">*</span></label>
                            <input type="text" name="materialName" class="pl-input" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Initial Quantity <span class="text-red-500">*</span></label>
                            <input type="number" name="quantity" min="0" class="pl-input" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Unit <span class="text-red-500">*</span></label>
                            <select name="unit" class="pl-input bg-white" required>
                                <option value="">Select unit...</option>
                                <option value="pcs">Piece(s)</option>
                                <option value="meter">Meter</option>
                                <option value="block">Block</option>
                                <option value="kg">Kilogram (kg)</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full bg-pl-yellow font-bold py-3 rounded-xl flex items-center justify-center gap-2">
                            <i class="fa-solid fa-plus"></i> Insert Material
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <div id="editMaterialModal" class="hidden fixed inset-0 bg-black/60 z-[100] flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
            <div class="p-6 border-b flex justify-between items-center">
                <h2 class="text-xl font-bold">Edit Material</h2>
                <button type="button" onclick="closeEditMaterial()" class="text-gray-400 hover:text-gray-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form method="POST" action="actions/update_material.php" class="p-6 space-y-4">
                <input type="hidden" name="mid" id="editMaterialMid">
                <div>
                    <label class="block text-sm font-semibold mb-2">Material Name <span class="text-red-500">*</span></label>
                    <input type="text" name="materialName" id="editMaterialName" class="pl-input" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Unit <span class="text-red-500">*</span></label>
                    <select name="unit" id="editMaterialUnit" class="pl-input bg-white" required>
                        <option value="">Select unit...</option>
                        <option value="pcs">Piece(s)</option>
                        <option value="meter">Meter</option>
                        <option value="block">Block</option>
                        <option value="kg">Kilogram (kg)</option>
                    </select>
                </div>
                <div class="flex gap-4 pt-4 border-t">
                    <button type="submit" class="flex-1 bg-pl-yellow font-bold py-3 rounded-xl">Save Changes</button>
                    <button type="button" onclick="closeEditMaterial()" class="px-8 py-3 border rounded-xl font-bold text-gray-600">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div id="toast" class="<?= $toastMsg ? '' : 'hidden' ?> fixed bottom-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl flex items-center gap-3 z-[100]">
        <i class="fa-solid fa-circle-check text-green-400"></i>
        <span class="text-sm font-medium"><?= h($toastMsg) ?></span>
    </div>
    <script>
        function prefillRestock(mid) {
            document.getElementById('restockMid').value = String(mid);
            document.getElementById('restockQty').focus();
            document.getElementById('restockQty').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function openEditMaterial(mid, name, unit) {
            document.getElementById('editMaterialMid').value = mid;
            document.getElementById('editMaterialName').value = name;
            document.getElementById('editMaterialUnit').value = unit;
            document.getElementById('editMaterialModal').classList.remove('hidden');
        }

        function closeEditMaterial() {
            document.getElementById('editMaterialModal').classList.add('hidden');
        }

        document.querySelector('main table tbody')?.addEventListener('click', (e) => {
            const editBtn = e.target.closest('.btn-edit-material');
            if (editBtn) {
                openEditMaterial(editBtn.dataset.mid, editBtn.dataset.name, editBtn.dataset.unit);
                return;
            }
            const restockBtn = e.target.closest('.btn-restock-material');
            if (restockBtn) {
                prefillRestock(restockBtn.dataset.mid);
            }
        });

        <?php if ($toastMsg): ?>
        setTimeout(() => document.getElementById('toast').classList.add('hidden'), 3000);
        <?php endif; ?>
    </script>
</body>
</html>
