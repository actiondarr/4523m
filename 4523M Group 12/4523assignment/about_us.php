<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Premium Living</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .bg-pl-yellow:hover { background-color: #f0c025; }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover, .nav-active { color: #111827; }
        .nav-active { border-bottom: 2px solid #111827; padding-bottom: 2px; }
    </style>
</head>
<body class="bg-white text-gray-800 antialiased">

    <!-- Header -->
    <header class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-10">
                <div class="text-xl font-bold text-yellow-500 tracking-tighter">
                    <i class="fa-solid fa-couch mr-1"></i>Premium Living.
                </div>
                <nav class="hidden md:flex gap-6">
                    <a href="index.php" class="nav-link">Home</a>
                    <a href="about_us.php" class="nav-active">About Us</a>
                    <a href="customer_product_list.php" class="nav-link">Products</a>
                </nav>
            </div>
            <div class="flex items-center gap-4">
                <a href="login.php" class="text-xs font-bold text-gray-400 uppercase hover:text-gray-900 transition-colors">
                    <i class="fa-solid fa-right-to-bracket mr-2"></i>Login
                </a>
            </div>
        </div>
    </header>

    <main class="flex-grow">
        <!-- Hero Section -->
        <section class="bg-gradient-to-br from-yellow-50 to-white py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center space-y-6">
                    <h1 class="text-5xl md:text-6xl font-black text-gray-900">
                        About <span class="text-yellow-500">Premium Living</span>
                    </h1>
                    <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                        Crafting Quality Furniture Solutions Since 2026
                    </p>
                </div>
            </div>
        </section>

        <!-- Company Overview Section -->
        <section class="py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
                    <div>
                        <h2 class="text-3xl font-black text-gray-900 mb-6">Who We Are</h2>
                        <p class="text-gray-600 text-lg mb-4">
                            Premium Living is a modern furniture management and e-commerce platform designed to deliver quality craftsmanship and exceptional customer service. Our mission is to elevate the lifestyle of our customers through carefully curated, premium furniture collections.
                        </p>
                        <p class="text-gray-600 text-lg mb-4">
                            We believe that furniture is more than just functional pieces—it's the foundation of how people live, work, and create memories. Every item in our collection is selected for its quality, design, and durability.
                        </p>
                        <p class="text-gray-600 text-lg">
                            Established as an integrated furniture management system, Premium Living combines the best of modern technology with traditional craftsmanship to serve both retail customers and business partners.
                        </p>
                    </div>
                    <div class="bg-gradient-to-br from-yellow-100 to-yellow-50 rounded-3xl p-10 flex items-center justify-center h-96">
                        <div class="text-center">
                            <i class="fa-solid fa-couch text-yellow-500 text-9xl mb-6"></i>
                            <p class="text-gray-600 font-semibold">Crafted with Excellence</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Mission, Vision & Values Section -->
        <section class="bg-gray-50 py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-3xl font-black text-gray-900 mb-12 text-center">Our Values</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Mission Card -->
                    <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100 hover:shadow-lg transition-all">
                        <div class="w-16 h-16 bg-yellow-50 rounded-xl flex items-center justify-center mb-6">
                            <i class="fa-solid fa-bullseye text-2xl text-yellow-500"></i>
                        </div>
                        <h3 class="text-xl font-black text-gray-900 mb-4">Our Mission</h3>
                        <p class="text-gray-600">
                            To provide premium furniture solutions backed by exceptional service, reliable inventory management, and seamless customer experiences across all channels.
                        </p>
                    </div>

                    <!-- Vision Card -->
                    <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100 hover:shadow-lg transition-all">
                        <div class="w-16 h-16 bg-yellow-50 rounded-xl flex items-center justify-center mb-6">
                            <i class="fa-solid fa-telescope text-2xl text-yellow-500"></i>
                        </div>
                        <h3 class="text-xl font-black text-gray-900 mb-4">Our Vision</h3>
                        <p class="text-gray-600">
                            To become the preferred furniture retailer trusted for quality, innovation, and customer-centric service in the premium home furnishing market.
                        </p>
                    </div>

                    <!-- Values Card -->
                    <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100 hover:shadow-lg transition-all">
                        <div class="w-16 h-16 bg-yellow-50 rounded-xl flex items-center justify-center mb-6">
                            <i class="fa-solid fa-award text-2xl text-yellow-500"></i>
                        </div>
                        <h3 class="text-xl font-black text-gray-900 mb-4">Our Values</h3>
                        <ul class="text-gray-600 space-y-2">
                            <li><i class="fa-solid fa-check text-yellow-500 mr-2"></i>Quality & Craftsmanship</li>
                            <li><i class="fa-solid fa-check text-yellow-500 mr-2"></i>Customer First</li>
                            <li><i class="fa-solid fa-check text-yellow-500 mr-2"></i>Reliability & Trust</li>
                            <li><i class="fa-solid fa-check text-yellow-500 mr-2"></i>Innovation</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- Collections Section -->
        <section class="py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-3xl font-black text-gray-900 mb-12 text-center">Our Collections</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Seating -->
                    <div class="group bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-xl transition-all">
                        <div class="h-48 bg-gray-100 flex items-center justify-center overflow-hidden">
                            <i class="fa-solid fa-chair text-6xl text-gray-300 group-hover:scale-110 transition-transform"></i>
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Seating Collection</h3>
                            <p class="text-gray-600 mb-4">Comfortable and stylish seating options including dining chairs and luxurious sofas crafted from premium materials.</p>
                            <a href="customer_product_list.php" class="text-yellow-500 font-semibold hover:text-yellow-600 flex items-center gap-2">
                                Explore <i class="fa-solid fa-arrow-right text-sm"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Tables & Storage -->
                    <div class="group bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-xl transition-all">
                        <div class="h-48 bg-gray-100 flex items-center justify-center overflow-hidden">
                            <i class="fa-solid fa-table text-6xl text-gray-300 group-hover:scale-110 transition-transform"></i>
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Tables & Storage</h3>
                            <p class="text-gray-600 mb-4">Functional and elegant tables and storage solutions designed to complement any interior space.</p>
                            <a href="customer_product_list.php" class="text-yellow-500 font-semibold hover:text-yellow-600 flex items-center gap-2">
                                Explore <i class="fa-solid fa-arrow-right text-sm"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Bedroom -->
                    <div class="group bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-xl transition-all">
                        <div class="h-48 bg-gray-100 flex items-center justify-center overflow-hidden">
                            <i class="fa-solid fa-bed text-6xl text-gray-300 group-hover:scale-110 transition-transform"></i>
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Bedroom Collection</h3>
                            <p class="text-gray-600 mb-4">Premium bed frames and bedroom furniture designed for comfort, style, and relaxation.</p>
                            <a href="customer_product_list.php" class="text-yellow-500 font-semibold hover:text-yellow-600 flex items-center gap-2">
                                Explore <i class="fa-solid fa-arrow-right text-sm"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Key Features Section -->
        <section class="bg-gray-50 py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-3xl font-black text-gray-900 mb-12 text-center">Why Choose Premium Living?</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 text-center hover:shadow-lg transition-all">
                        <div class="w-14 h-14 bg-yellow-50 rounded-lg flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-check-circle text-2xl text-yellow-500"></i>
                        </div>
                        <h3 class="font-bold text-gray-900 mb-3">Quality Assured</h3>
                        <p class="text-sm text-gray-600">Carefully selected premium furniture with stringent quality standards.</p>
                    </div>

                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 text-center hover:shadow-lg transition-all">
                        <div class="w-14 h-14 bg-yellow-50 rounded-lg flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-shipping-fast text-2xl text-yellow-500"></i>
                        </div>
                        <h3 class="font-bold text-gray-900 mb-3">Fast Delivery</h3>
                        <p class="text-sm text-gray-600">Efficient shipping options to get your furniture delivered on time.</p>
                    </div>

                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 text-center hover:shadow-lg transition-all">
                        <div class="w-14 h-14 bg-yellow-50 rounded-lg flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-headset text-2xl text-yellow-500"></i>
                        </div>
                        <h3 class="font-bold text-gray-900 mb-3">Expert Support</h3>
                        <p class="text-sm text-gray-600">Dedicated customer service team ready to assist with any questions.</p>
                    </div>

                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 text-center hover:shadow-lg transition-all">
                        <div class="w-14 h-14 bg-yellow-50 rounded-lg flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-lock text-2xl text-yellow-500"></i>
                        </div>
                        <h3 class="font-bold text-gray-900 mb-3">Secure Checkout</h3>
                        <p class="text-sm text-gray-600">Safe and secure payment processing for your peace of mind.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="py-20 bg-gradient-to-r from-yellow-50 to-yellow-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-8">
                <h2 class="text-4xl font-black text-gray-900">Ready to Transform Your Space?</h2>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">Browse our premium furniture collection and find the perfect pieces for your home.</p>
                <a href="customer_product_list.php" class="inline-block px-10 py-4 bg-pl-yellow text-gray-900 font-bold rounded-2xl hover:shadow-lg transition-all transform hover:scale-105">
                    <i class="fa-solid fa-shopping-bag mr-2"></i>Shop Now
                </a>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="py-12 border-t border-gray-100 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10 mb-8">
                <!-- Brand -->
                <div>
                    <div class="text-2xl font-bold text-yellow-500 mb-4">
                        <i class="fa-solid fa-couch mr-2"></i>Premium Living.
                    </div>
                    <p class="text-sm text-gray-600">Quality furniture for modern living.</p>
                </div>

                <!-- Quick Links -->
                <div>
                    <h3 class="font-bold text-gray-900 mb-4">Quick Links</h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><a href="index.php" class="hover:text-gray-900 transition">Home</a></li>
                        <li><a href="about_us.php" class="hover:text-gray-900 transition">About Us</a></li>
                        <li><a href="customer_product_list.php" class="hover:text-gray-900 transition">Products</a></li>
                    </ul>
                </div>

                <!-- Customer Service -->
                <div>
                    <h3 class="font-bold text-gray-900 mb-4">Support</h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><a href="#" class="hover:text-gray-900 transition">FAQ</a></li>
                        <li><a href="#" class="hover:text-gray-900 transition">Contact Us</a></li>
                        <li><a href="#" class="hover:text-gray-900 transition">Shipping Info</a></li>
                    </ul>
                </div>

                <!-- Follow -->
                <div>
                    <h3 class="font-bold text-gray-900 mb-4">Follow Us</h3>
                    <div class="flex gap-3">
                        <a href="#" class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center hover:bg-yellow-100 transition">
                            <i class="fa-brands fa-facebook text-gray-600"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center hover:bg-yellow-100 transition">
                            <i class="fa-brands fa-instagram text-gray-600"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center hover:bg-yellow-100 transition">
                            <i class="fa-brands fa-twitter text-gray-600"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-200 pt-8 text-center text-xs text-gray-400">
                <p>&copy; 2026 Premium Living Furniture. All rights reserved. | ITP4523M Group 12 Project</p>
            </div>
        </div>
    </footer>

</body>
</html>