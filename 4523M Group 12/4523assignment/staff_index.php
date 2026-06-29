<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireStaffLogin();
$user = currentUser();
$stats = fetchStaffDashboardStats($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Staff Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .bg-pl-yellow:hover { background-color: #f0c025; }
        .text-pl-yellow { color: #ffcc29; }
        .border-pl-yellow { border-color: #ffcc29; }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; }
        .nav-active { color: #111827; border-bottom: 2px solid #111827; padding-bottom: 2px; }
        .pl-input {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            padding: 0.85rem;
            font-size: 0.875rem;
            outline: none;
            transition: all 0.2s;
        }
        .pl-input:focus {
            border-color: #ffcc29;
            box-shadow: 0 0 0 3px rgba(255, 204, 41, 0.2);
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased min-h-screen flex flex-col">

    <?php $staffNavActive = 'home'; require __DIR__ . '/includes/staff_header.php'; ?>

    <main class="flex-grow flex items-center justify-center p-6">
        <div class="max-w-5xl w-full">
            <div class="text-center mb-12">
                <h1 class="text-4xl md:text-5xl font-black text-gray-900 mb-4">
                    Staff <span class="text-yellow-500">Portal</span>
                </h1>
                <p class="text-lg text-gray-500 max-w-2xl mx-auto italic">Inventory management and sales reporting dashboard.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
                <a href="staff_update_order.php" class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase text-gray-400">Open Orders</span>
                        <i class="fa-solid fa-inbox text-blue-500"></i>
                    </div>
                    <p class="text-3xl font-black text-gray-900"><?= (int) $stats['openOrders'] ?></p>
                    <p class="text-xs text-gray-400 mt-1">Awaiting staff review</p>
                </a>
                <a href="staff_material_inventory.php" class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase text-gray-400">Low Stock Materials</span>
                        <i class="fa-solid fa-triangle-exclamation text-amber-500"></i>
                    </div>
                    <p class="text-3xl font-black text-gray-900"><?= (int) $stats['lowStockMaterials'] ?></p>
                    <p class="text-xs text-gray-400 mt-1">Below threshold</p>
                </a>
                <a href="staff_update_order.php" class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase text-gray-400">Today's Orders</span>
                        <i class="fa-solid fa-calendar-day text-green-500"></i>
                    </div>
                    <p class="text-3xl font-black text-gray-900"><?= (int) $stats['todayOrders'] ?></p>
                    <p class="text-xs text-gray-400 mt-1">Placed today</p>
                </a>
                <a href="staff_update_order.php" class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase text-gray-400">Pending Delivery</span>
                        <i class="fa-solid fa-truck text-yellow-500"></i>
                    </div>
                    <p class="text-3xl font-black text-gray-900"><?= (int) $stats['pendingDelivery'] ?></p>
                    <p class="text-xs text-gray-400 mt-1">Approved, not delivered</p>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Furniture Inventory -->
                <a href="staff_furniture_inventory.php" class="group bg-white p-8 rounded-3xl shadow-sm border border-gray-100 hover:shadow-2xl transition-all transform hover:-translate-y-2">
                    <div class="w-14 h-14 bg-yellow-50 rounded-2xl flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-couch text-2xl text-yellow-500"></i>
                    </div>
                    <h2 class="text-xl font-bold mb-2">Furniture Inventory</h2>
                    <p class="text-sm text-gray-400">View stock, edit products, and add new furniture.</p>
                </a>

                <!-- Material Inventory -->
                <a href="staff_material_inventory.php" class="group bg-white p-8 rounded-3xl shadow-sm border border-gray-100 hover:shadow-2xl transition-all transform hover:-translate-y-2">
                    <div class="w-14 h-14 bg-yellow-50 rounded-2xl flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-warehouse text-2xl text-yellow-500"></i>
                    </div>
                    <h2 class="text-xl font-bold mb-2">Material Inventory</h2>
                    <p class="text-sm text-gray-400">View, restock, and add new material types.</p>
                </a>

                <!-- Update Order -->
                <a href="staff_update_order.php" class="group bg-white p-8 rounded-3xl shadow-sm border border-gray-100 hover:shadow-2xl transition-all transform hover:-translate-y-2">
                    <div class="w-14 h-14 bg-yellow-50 rounded-2xl flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-pen-to-square text-2xl text-yellow-500"></i>
                    </div>
                    <h2 class="text-xl font-bold mb-2">Update Order</h2>
                    <p class="text-sm text-gray-400">Process and update customer orders.</p>
                </a>

                <!-- Generate Report -->
                <a href="staff_report.php" class="group bg-white p-8 rounded-3xl shadow-sm border border-gray-100 hover:shadow-2xl transition-all transform hover:-translate-y-2">
                    <div class="w-14 h-14 bg-yellow-50 rounded-2xl flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-chart-bar text-2xl text-yellow-500"></i>
                    </div>
                    <h2 class="text-xl font-bold mb-2">Generate Report</h2>
                    <p class="text-sm text-gray-400">View sales reports and analytics.</p>
                </a>

                <!-- Delete Furniture -->
                <a href="staff_delete_furniture.php" class="group bg-white p-8 rounded-3xl shadow-sm border border-gray-100 hover:shadow-2xl transition-all transform hover:-translate-y-2">
                    <div class="w-14 h-14 bg-red-50 rounded-2xl flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-trash text-2xl text-red-500"></i>
                    </div>
                    <h2 class="text-xl font-bold mb-2">Delete Furniture</h2>
                    <p class="text-sm text-gray-400">Remove discontinued products.</p>
                </a>

                <!-- Back to Main -->
                <a href="index.php" class="group bg-gray-100 p-8 rounded-3xl shadow-sm border border-gray-200 hover:shadow-2xl transition-all transform hover:-translate-y-2">
                    <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-arrow-left text-2xl text-gray-500"></i>
                    </div>
                    <h2 class="text-xl font-bold mb-2 text-gray-600">Back to Main</h2>
                    <p class="text-sm text-gray-400">Return to customer portal selection.</p>
                </a>
            </div>
        </div>
    </main>

    <footer class="py-8 text-center border-t border-gray-100 text-xs text-gray-400">
        &copy; 2026 Premium Living Furniture | ITP4523M Project
    </footer>

</body>
</html>