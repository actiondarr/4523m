<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireStaffLogin();

$furnitureOverview = fetchFurnitureStockOverview($conn);
$materials = fetchAllMaterials($conn);
$user = currentUser();

$editItems = [];
foreach ($furnitureOverview as $f) {
    $detail = fetchFurnitureForEdit($conn, (int) $f['fid']);
    if ($detail) {
        $editItems[] = $detail;
    }
}

$toastMsg = '';
$toastSuccess = false;
$showSuccessModal = false;
if (isset($_GET['success']) && $_GET['success'] === 'inserted') {
    $showSuccessModal = true;
} elseif (isset($_GET['success']) && $_GET['success'] === 'updated') {
    $toastMsg = 'Furniture updated successfully.';
    $toastSuccess = true;
} elseif (isset($_GET['error']) && $_GET['error'] === 'insert') {
    $toastMsg = 'Failed to add furniture. Please fill in all required fields.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'update') {
    $toastMsg = 'Failed to update furniture. Please check your input.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Furniture Inventory</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .pl-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.85rem; font-size: 0.875rem; outline: none; }
        .pl-input:focus { border-color: #ffcc29; box-shadow: 0 0 0 3px rgba(255, 204, 41, 0.2); }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; }
        .nav-active { color: #111827; border-bottom: 2px solid #111827; padding-bottom: 2px; }
        .row-highlight { background-color: #fffbeb !important; box-shadow: inset 0 0 0 2px #ffcc29; }
        .combobox-list { max-height: 14rem; overflow-y: auto; }
        .combobox-option:hover, .combobox-option.active { background-color: #fffbeb; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased">
    <?php $staffNavActive = 'furniture'; require __DIR__ . '/includes/staff_header.php'; ?>
    <main class="max-w-7xl mx-auto px-4 py-10">
        <div class="mb-8">
            <h1 class="text-3xl font-black text-gray-900">Furniture Inventory</h1>
            <p class="text-sm text-gray-400 mt-2">View stock, edit products, and add new furniture.</p>
        </div>

        <div class="bg-blue-50 border border-blue-100 rounded-2xl p-4 mb-8 flex items-start gap-3">
            <i class="fa-solid fa-circle-info text-blue-500 mt-0.5"></i>
            <p class="text-sm text-blue-900">Available units are calculated from raw material stock. Restock materials on <a href="staff_material_inventory.php" class="font-bold underline">Material Inventory</a> to increase product availability.</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border p-6 mb-8">
            <label class="block text-sm font-semibold mb-2">Search Furniture (FURN code or name)</label>
            <div class="relative" id="furnitureCombobox">
                <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 z-10"></i>
                <input type="text" id="furnitureSearch" class="pl-input pl-12" placeholder="e.g. FURN-001 or Oak Chair" autocomplete="off">
                <div id="comboboxDropdown" class="hidden absolute left-0 right-0 top-full mt-1 bg-white border rounded-xl shadow-lg combobox-list z-20"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border overflow-hidden mb-10">
            <div class="p-6 border-b border-gray-100">
                <h2 class="text-lg font-bold">Product Stock</h2>
                <p class="text-xs text-gray-400 mt-1">Derived from material BOM — updates automatically after restocking materials.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm" id="furnitureTable">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="text-left py-3 px-4 text-xs font-bold text-gray-500 uppercase">Item Code</th>
                            <th class="text-left py-3 px-4 text-xs font-bold text-gray-500 uppercase">Name</th>
                            <th class="text-center py-3 px-4 text-xs font-bold text-gray-500 uppercase">Available Units</th>
                            <th class="text-right py-3 px-4 text-xs font-bold text-gray-500 uppercase">Price (HK$)</th>
                            <th class="text-left py-3 px-4 text-xs font-bold text-gray-500 uppercase">Material Recipe (per unit)</th>
                            <th class="text-center py-3 px-4 text-xs font-bold text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if (empty($furnitureOverview)): ?>
                        <tr><td colspan="6" class="py-8 text-center text-gray-400">No furniture in catalog.</td></tr>
                        <?php else: ?>
                        <?php foreach ($furnitureOverview as $f): ?>
                        <tr class="furniture-row hover:bg-gray-50 align-top" id="furniture-row-<?= (int) $f['fid'] ?>" data-fid="<?= (int) $f['fid'] ?>" data-code="<?= h(strtolower($f['code'])) ?>" data-name="<?= h(strtolower($f['name'])) ?>">
                            <td class="py-3 px-4 font-medium"><?= h($f['code']) ?></td>
                            <td class="py-3 px-4 font-bold"><?= h($f['name']) ?></td>
                            <td class="py-3 px-4 text-center">
                                <span class="font-black <?= $f['stock'] > 0 ? 'text-green-600' : 'text-red-500' ?>"><?= (int) $f['stock'] ?></span>
                            </td>
                            <td class="py-3 px-4 text-right"><?= number_format($f['price'], 2) ?></td>
                            <td class="py-3 px-4 text-xs text-gray-500">
                                <?php if (empty($f['materials'])): ?>
                                No materials linked
                                <?php else: ?>
                                <ul class="space-y-1">
                                    <?php foreach ($f['materials'] as $part): ?>
                                    <li><?= h($part['code']) ?> <?= h($part['name']) ?>: <?= (int) $part['perUnit'] ?> <?= h($part['unit']) ?>/unit (stock: <?= number_format($part['available']) ?>)</li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <button type="button" onclick="openEditModal(<?= (int) $f['fid'] ?>)" class="text-yellow-600 font-bold text-xs hover:underline">Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border p-8" id="addFurnitureSection">
            <h2 class="text-xl font-bold mb-2">Add New Furniture</h2>
            <p class="text-sm text-gray-400 mb-6">Add a new product to the catalog. Furniture code will be auto-generated.</p>
            <form method="POST" action="actions/insert_furniture.php" enctype="multipart/form-data" class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold mb-2">Furniture Name <span class="text-red-500">*</span></label>
                    <input type="text" name="furnitureName" class="pl-input" required placeholder="e.g., Solid Oak Dining Chair">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Description <span class="text-red-500">*</span></label>
                    <textarea name="description" rows="3" class="pl-input" required></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Upload Image <span class="text-red-500">*</span></label>
                    <div class="border-2 border-dashed border-gray-300 rounded-xl p-8 text-center hover:border-yellow-400 cursor-pointer" onclick="document.getElementById('image').click()">
                        <i class="fa-solid fa-cloud-arrow-up text-4xl text-gray-300 mb-3"></i>
                        <p class="text-sm text-gray-500">Click to upload or drag and drop</p>
                        <input type="file" id="image" name="image" accept="image/*" class="hidden" required onchange="previewImage(this)">
                    </div>
                    <div id="imagePreview" class="mt-4 hidden"><img id="previewImg" src="" alt="Preview" class="max-w-xs rounded-xl shadow-sm"></div>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Price (HK$) <span class="text-red-500">*</span></label>
                    <input type="number" name="price" step="0.01" min="0" class="pl-input" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Materials (Material + Quantity per unit) <span class="text-red-500">*</span></label>
                    <div id="materialRows" class="space-y-3">
                        <div class="flex gap-3 material-row">
                            <select name="mid[]" class="pl-input flex-1" required>
                                <option value="">Select Material...</option>
                                <?php foreach ($materials as $m): ?>
                                <option value="<?= (int) $m['mid'] ?>"><?= h($m['code'] . ' — ' . $m['name']) ?> (<?= h($m['unit']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="pmqty[]" min="1" class="pl-input w-32" placeholder="Qty" required>
                        </div>
                    </div>
                    <button type="button" onclick="addMaterialRow()" class="mt-3 text-sm text-yellow-600 font-bold"><i class="fa-solid fa-plus"></i> Add Material</button>
                </div>
                <div class="flex gap-4 pt-4 border-t">
                    <button type="submit" class="flex-1 bg-pl-yellow text-gray-900 font-bold py-4 rounded-xl"><i class="fa-solid fa-plus"></i> Insert Furniture</button>
                    <a href="staff_index.php" class="px-8 py-4 border rounded-xl font-bold text-gray-600">Cancel</a>
                </div>
            </form>
        </div>
    </main>

    <div id="editModal" class="hidden fixed inset-0 bg-black/60 z-[100] flex items-center justify-center p-4 backdrop-blur-sm overflow-y-auto">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl my-8">
            <div class="p-6 border-b flex justify-between items-center">
                <h2 class="text-xl font-bold">Edit Furniture</h2>
                <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form method="POST" action="actions/update_furniture.php" enctype="multipart/form-data" class="p-6 space-y-4">
                <input type="hidden" name="fid" id="editFid">
                <div>
                    <label class="block text-sm font-semibold mb-2">Furniture Name <span class="text-red-500">*</span></label>
                    <input type="text" name="furnitureName" id="editName" class="pl-input" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Description <span class="text-red-500">*</span></label>
                    <textarea name="description" id="editDesc" rows="3" class="pl-input" required></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Price (HK$) <span class="text-red-500">*</span></label>
                    <input type="number" name="price" id="editPrice" step="0.01" min="0" class="pl-input" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Current Image</label>
                    <img id="editImagePreview" src="" alt="Current" class="max-w-xs rounded-xl border mb-2">
                    <label class="block text-sm font-semibold mb-2">Replace Image (optional)</label>
                    <input type="file" name="image" accept="image/*" class="pl-input">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Materials (BOM) <span class="text-red-500">*</span></label>
                    <div id="editMaterialRows" class="space-y-3"></div>
                    <button type="button" onclick="addEditMaterialRow()" class="mt-3 text-sm text-yellow-600 font-bold"><i class="fa-solid fa-plus"></i> Add Material</button>
                </div>
                <div class="flex gap-4 pt-4 border-t">
                    <button type="submit" class="flex-1 bg-pl-yellow text-gray-900 font-bold py-3 rounded-xl">Save Changes</button>
                    <button type="button" onclick="closeEditModal()" class="px-8 py-3 border rounded-xl font-bold text-gray-600">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div id="toast" class="<?= $toastMsg ? '' : 'hidden' ?> fixed bottom-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl flex items-center gap-3 z-[100]">
        <i class="fa-solid <?= $toastSuccess ? 'fa-circle-check text-green-400' : 'fa-circle-exclamation text-amber-400' ?>"></i>
        <span class="text-sm font-medium"><?= h($toastMsg) ?></span>
    </div>

    <div id="successModal" class="<?= $showSuccessModal ? '' : 'hidden' ?> fixed inset-0 bg-black/70 z-[100] flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-3xl p-10 max-w-sm w-full text-center shadow-2xl">
            <div class="w-20 h-20 bg-green-50 text-green-500 rounded-full flex items-center justify-center mx-auto mb-6"><i class="fa-solid fa-check text-4xl"></i></div>
            <h3 class="text-2xl font-bold mb-2">Success!</h3>
            <p class="text-sm text-gray-500 mb-8">Furniture has been added to the catalog.</p>
            <div class="space-y-3">
                <a href="staff_furniture_inventory.php#addFurnitureSection" class="block w-full bg-pl-yellow font-bold py-3 rounded-xl">Add Another</a>
                <a href="staff_index.php" class="block w-full border font-bold py-3 rounded-xl">Back to Dashboard</a>
            </div>
        </div>
    </div>

    <script>
        const furnitureItems = <?= json_encode(array_map(fn($f) => [
            'fid' => $f['fid'],
            'code' => $f['code'],
            'name' => $f['name'],
            'label' => $f['code'] . ' — ' . $f['name'],
        ], $furnitureOverview)) ?>;
        const furnitureData = <?= json_encode($editItems) ?>;
        const materialOptions = <?= json_encode(array_map(fn($m) => [
            'mid' => $m['mid'],
            'code' => $m['code'],
            'name' => $m['name'],
            'unit' => $m['unit'],
        ], $materials)) ?>;

        const searchInput = document.getElementById('furnitureSearch');
        const dropdown = document.getElementById('comboboxDropdown');
        let activeIndex = -1;

        function filterItems(query) {
            const q = query.trim().toLowerCase();
            if (!q) return furnitureItems;
            return furnitureItems.filter(item =>
                item.code.toLowerCase().includes(q) || item.name.toLowerCase().includes(q)
            );
        }

        function renderDropdown(items) {
            if (!items.length) {
                dropdown.innerHTML = '<div class="px-4 py-3 text-sm text-gray-400">No matches</div>';
                dropdown.classList.remove('hidden');
                return;
            }
            dropdown.innerHTML = items.map((item, i) =>
                `<button type="button" class="combobox-option w-full text-left px-4 py-3 text-sm border-b last:border-0" data-fid="${item.fid}" data-index="${i}">${item.label}</button>`
            ).join('');
            dropdown.classList.remove('hidden');
            activeIndex = -1;
        }

        function selectFurniture(fid, label) {
            searchInput.value = label;
            dropdown.classList.add('hidden');
            document.querySelectorAll('.furniture-row').forEach(row => {
                row.classList.remove('row-highlight');
                row.style.display = '';
            });
            const row = document.getElementById('furniture-row-' + fid);
            if (row) {
                row.classList.add('row-highlight');
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        function filterTable(query) {
            const q = query.trim().toLowerCase();
            document.querySelectorAll('.furniture-row').forEach(row => {
                if (!q) {
                    row.style.display = '';
                    row.classList.remove('row-highlight');
                    return;
                }
                const match = row.dataset.code.includes(q) || row.dataset.name.includes(q);
                row.style.display = match ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', () => {
            const items = filterItems(searchInput.value);
            renderDropdown(items);
            filterTable(searchInput.value);
        });

        searchInput.addEventListener('focus', () => {
            renderDropdown(filterItems(searchInput.value));
        });

        dropdown.addEventListener('click', (e) => {
            const btn = e.target.closest('.combobox-option');
            if (!btn) return;
            const fid = btn.dataset.fid;
            const item = furnitureItems.find(f => String(f.fid) === String(fid));
            if (item) selectFurniture(fid, item.label);
        });

        document.addEventListener('click', (e) => {
            if (!document.getElementById('furnitureCombobox').contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        searchInput.addEventListener('keydown', (e) => {
            const options = dropdown.querySelectorAll('.combobox-option');
            if (!options.length || dropdown.classList.contains('hidden')) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = Math.min(activeIndex + 1, options.length - 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
            } else if (e.key === 'Enter' && activeIndex >= 0) {
                e.preventDefault();
                options[activeIndex].click();
                return;
            } else {
                return;
            }
            options.forEach((opt, i) => opt.classList.toggle('active', i === activeIndex));
        });

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    document.getElementById('previewImg').src = e.target.result;
                    document.getElementById('imagePreview').classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function addMaterialRow() {
            const row = document.createElement('div');
            row.className = 'flex gap-3 material-row';
            let opts = '<option value="">Select Material...</option>';
            materialOptions.forEach(m => {
                opts += `<option value="${m.mid}">${m.code} — ${m.name} (${m.unit})</option>`;
            });
            row.innerHTML = `<select name="mid[]" class="pl-input flex-1" required>${opts}</select><input type="number" name="pmqty[]" min="1" class="pl-input w-32" placeholder="Qty" required>`;
            document.getElementById('materialRows').appendChild(row);
        }

        function buildMaterialSelect(selectedMid) {
            let opts = '<option value="">Select Material...</option>';
            materialOptions.forEach(m => {
                const sel = String(m.mid) === String(selectedMid) ? ' selected' : '';
                opts += `<option value="${m.mid}"${sel}>${m.code} — ${m.name} (${m.unit})</option>`;
            });
            return opts;
        }

        function addEditMaterialRow(mid = '', pmqty = '') {
            const row = document.createElement('div');
            row.className = 'flex gap-3 material-row';
            row.innerHTML = `<select name="mid[]" class="pl-input flex-1" required>${buildMaterialSelect(mid)}</select><input type="number" name="pmqty[]" min="1" class="pl-input w-32" placeholder="Qty" value="${pmqty}" required>`;
            document.getElementById('editMaterialRows').appendChild(row);
        }

        function openEditModal(fid) {
            const item = furnitureData.find(f => String(f.fid) === String(fid));
            if (!item) return;
            document.getElementById('editFid').value = item.fid;
            document.getElementById('editName').value = item.fname;
            document.getElementById('editDesc').value = item.fdesc;
            document.getElementById('editPrice').value = item.fprice;
            document.getElementById('editImagePreview').src = item.fimage;
            const rows = document.getElementById('editMaterialRows');
            rows.innerHTML = '';
            if (item.bom && item.bom.length) {
                item.bom.forEach(b => addEditMaterialRow(b.mid, b.pmqty));
            } else {
                addEditMaterialRow();
            }
            document.getElementById('editModal').classList.remove('hidden');
            const row = document.getElementById('furniture-row-' + fid);
            if (row) {
                document.querySelectorAll('.furniture-row').forEach(r => r.classList.remove('row-highlight'));
                row.classList.add('row-highlight');
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        <?php if ($toastMsg): ?>
        setTimeout(() => document.getElementById('toast').classList.add('hidden'), 4000);
        <?php endif; ?>
    </script>
</body>
</html>
