<?php
$user = $user ?? currentUser();
$staffNavActive = $staffNavActive ?? '';
$navClass = fn(string $key): string => $staffNavActive === $key ? 'nav-active' : 'nav-link';
?>
<header class="bg-white border-b sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="staff_index.php" class="text-xl font-bold text-yellow-500"><i class="fa-solid fa-couch mr-1"></i>Premium Living.</a>
        <nav class="hidden md:flex gap-6">
            <a href="staff_furniture_inventory.php" class="<?= $navClass('furniture') ?>">Furniture Inventory</a>
            <a href="staff_material_inventory.php" class="<?= $navClass('material') ?>">Material Inventory</a>
            <a href="staff_update_order.php" class="<?= $navClass('orders') ?>">Update Order</a>
            <a href="staff_report.php" class="<?= $navClass('reports') ?>">Reports</a>
            <a href="staff_delete_furniture.php" class="<?= $navClass('delete') ?>">Delete</a>
        </nav>
        <div class="flex items-center gap-4">
            <span class="text-xs font-bold text-gray-400 uppercase"><?= h($user['display'] ?? '') ?></span>
            <a href="staff_index.php" class="text-gray-400 hover:text-black" title="Home">
                <i class="fa-solid fa-house"></i>
            </a>
            <a href="logout.php" class="text-gray-400 hover:text-black" title="Logout">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</header>
