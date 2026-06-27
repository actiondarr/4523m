<?php require_once __DIR__ . '/includes/auth.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .bg-pl-yellow:hover { background-color: #f0c025; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased min-h-screen flex flex-col">
    <header class="bg-white border-b border-gray-100 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="text-3xl font-bold tracking-tighter text-yellow-500 flex items-center gap-2">
                <i class="fa-solid fa-couch"></i> Premium Living.
            </div>
            <nav class="hidden md:flex gap-8 items-center">
                <a href="index.php" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition">Home</a>
                <a href="about_us.php" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition">About Us</a>
                <a href="customer_product_list.php" class="text-sm font-medium text-gray-700 hover:text-gray-900 transition">Products</a>
            </nav>
            <a href="login.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-gray-200 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition">
                <i class="fa-solid fa-right-to-bracket"></i> Login
            </a>
        </div>
    </header>
    <main class="flex-grow flex items-center justify-center p-6">
        <div class="max-w-4xl w-full text-center space-y-12">
            <div>
                <h1 class="text-4xl md:text-6xl font-black text-gray-900 mb-4">
                    Elevate Your <span class="text-yellow-500">Lifestyle</span>
                </h1>
                <p class="text-lg text-gray-500 max-w-2xl mx-auto italic">Quality craftsmanship meets modern efficiency.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <a href="customer_product_list.php" class="group bg-white p-10 rounded-3xl shadow-sm border border-gray-100 hover:shadow-2xl transition-all transform hover:-translate-y-2 block">
                    <div class="w-16 h-16 bg-yellow-50 rounded-2xl flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-shopping-bag text-2xl text-yellow-500"></i>
                    </div>
                    <h2 class="text-2xl font-bold mb-3">Customer Portal</h2>
                    <p class="text-sm text-gray-400 mb-8">Browse collections and manage your orders.</p>
                    <span class="block w-full py-3 bg-pl-yellow text-gray-900 font-bold rounded-xl">Browse Products</span>
                </a>
                <a href="login.php?role=staff" class="group bg-white p-10 rounded-3xl shadow-sm border border-gray-100 hover:shadow-2xl transition-all transform hover:-translate-y-2 block">
                    <div class="w-16 h-16 bg-yellow-50 rounded-2xl flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-user-shield text-2xl text-yellow-500"></i>
                    </div>
                    <h2 class="text-2xl font-bold mb-3">Staff Portal</h2>
                    <p class="text-sm text-gray-400 mb-8">Inventory management and sales reporting.</p>
                    <span class="block w-full py-3 bg-pl-yellow text-gray-900 font-bold rounded-xl">Login First</span>
                </a>
            </div>
        </div>
    </main>
    <footer class="py-8 text-center border-t border-gray-100 text-xs text-gray-400">
        &copy; 2026 Premium Living Furniture | ITP4523M Project
    </footer>
</body>
</html>
