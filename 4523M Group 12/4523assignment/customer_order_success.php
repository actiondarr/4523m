<?php

require_once __DIR__ . '/includes/auth.php';

require_once __DIR__ . '/Connections/db.php';

require_once __DIR__ . '/includes/functions.php';



requireCustomerLogin();



$cid = (int) $_SESSION['user']['cid'];

$oid = (int) ($_GET['oid'] ?? 0);

$receipt = $oid > 0 ? fetchOrderReceipt($conn, $oid, $cid) : null;



if (!$receipt) {

    header('Location: customer_order_list.php');

    exit;

}



$paymentLabels = [

    'bank' => 'Bank Transfer / FPS',

    'credit' => 'Credit Card',

    'cod' => 'Cash on Delivery',

];

$paymentLabel = $paymentLabels[$receipt['paymentMethod']] ?? $receipt['paymentMethod'];

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Premium Living - Order Receipt</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>

        .bg-pl-yellow { background-color: #ffcc29; }

        @media print {

            .no-print { display: none !important; }

            body { background: white; }

            .receipt-card { box-shadow: none; border: 1px solid #e5e7eb; }

        }

    </style>

</head>

<body class="bg-gray-50 text-gray-800 font-sans antialiased min-h-screen">

    <header class="no-print bg-white border-b border-gray-100 sticky top-0 z-50">

        <div class="max-w-3xl mx-auto px-4 h-16 flex items-center justify-between">

            <div class="text-xl font-bold tracking-tighter text-yellow-500"><i class="fa-solid fa-couch mr-1"></i>Premium Living.</div>

            <div class="flex items-center gap-4 text-sm">

                <a href="customer_order_list.php" class="text-gray-500 hover:text-gray-900">My Orders</a>

                <a href="customer_product_list.php" class="text-gray-500 hover:text-gray-900">Products</a>

            </div>

        </div>

    </header>



    <main class="max-w-3xl mx-auto px-4 py-10">

        <div class="text-center mb-8 no-print">

            <div class="w-20 h-20 bg-green-50 text-green-500 rounded-full flex items-center justify-center mx-auto mb-4">

                <i class="fa-solid fa-check text-4xl"></i>

            </div>

            <h1 class="text-3xl font-black text-gray-900">Order Confirmed!</h1>

            <p class="text-gray-500 mt-2">Thank you for your purchase. Your receipt is below.</p>

        </div>



        <div class="receipt-card bg-white rounded-2xl shadow-sm border p-8 mb-8">

            <div class="flex justify-between items-start border-b pb-6 mb-6">

                <div>

                    <h2 class="text-2xl font-black text-yellow-500">Premium Living.</h2>

                    <p class="text-xs text-gray-400 mt-1">Official Order Receipt</p>

                </div>

                <div class="text-right text-sm">

                    <p class="font-bold text-lg"><?= h($receipt['orderCode']) ?></p>

                    <p class="text-gray-500"><?= h($receipt['orderDate']) ?></p>

                </div>

            </div>



            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm mb-8">

                <div>

                    <p class="text-xs font-bold text-gray-400 uppercase mb-2">Customer</p>

                    <p class="font-bold"><?= h($receipt['customerName']) ?></p>

                    <p><?= h($receipt['customerCode']) ?></p>

                    <p class="text-gray-500 mt-1"><?= h($receipt['email']) ?></p>

                    <p class="text-gray-500"><?= h($receipt['phone']) ?></p>

                </div>

                <div>

                    <p class="text-xs font-bold text-gray-400 uppercase mb-2">Delivery</p>

                    <p><?= h($receipt['deliveryType']) ?></p>

                    <p class="text-gray-500 mt-1"><?= h($receipt['deliveryAddress']) ?></p>

                    <p class="mt-2"><span class="text-gray-400"><?= h($receipt['deliveryDateLabel']) ?></span> <?= h($receipt['deliveryDateValue']) ?></p>

                </div>

            </div>



            <table class="w-full text-sm mb-6">

                <thead>

                    <tr class="border-b text-left text-xs text-gray-400 uppercase">

                        <th class="py-2">Item</th>

                        <th class="py-2 text-center">Qty</th>

                        <th class="py-2 text-right">Unit Price</th>

                        <th class="py-2 text-right">Amount</th>

                    </tr>

                </thead>

                <tbody class="divide-y">

                    <?php foreach ($receipt['items'] as $item): ?>

                    <tr>

                        <td class="py-3">

                            <p class="font-bold"><?= h($item['fname']) ?></p>

                            <p class="text-xs text-gray-400"><?= h($item['code']) ?></p>

                        </td>

                        <td class="py-3 text-center"><?= (int) $item['oqty'] ?></td>

                        <td class="py-3 text-right">HK$<?= number_format($item['fprice'], 0) ?></td>

                        <td class="py-3 text-right font-medium">HK$<?= number_format($item['lineAmount'], 0) ?></td>

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>



            <div class="border-t pt-4 space-y-2 text-sm">

                <div class="flex justify-between"><span class="text-gray-500">Subtotal</span><span>HK$<?= number_format($receipt['subtotal'], 0) ?></span></div>

                <div class="flex justify-between"><span class="text-gray-500">Delivery Fee</span><span>HK$<?= number_format($receipt['deliveryFee'], 0) ?></span></div>

                <div class="flex justify-between"><span class="text-gray-500">Payment Fee</span><span>HK$<?= number_format($receipt['paymentFee'], 0) ?></span></div>

                <div class="flex justify-between items-center pt-3 border-t">

                    <span class="font-bold text-lg">Total</span>

                    <span class="text-2xl font-black text-red-600">HK$<?= number_format($receipt['total'], 0) ?></span>

                </div>

            </div>



            <div class="mt-6 pt-4 border-t text-sm flex flex-wrap gap-4">

                <div><span class="text-gray-400">Payment:</span> <span class="font-medium"><?= h($paymentLabel) ?></span></div>

                <div><span class="text-gray-400">Status:</span> <span class="font-medium"><?= h($receipt['status']) ?></span></div>

            </div>

        </div>



        <div class="flex flex-col sm:flex-row gap-4 no-print">

            <button type="button" onclick="window.print()" class="flex-1 bg-pl-yellow text-gray-900 font-bold py-4 rounded-xl flex items-center justify-center gap-2">

                <i class="fa-solid fa-print"></i> Print Receipt

            </button>

            <a href="customer_order_list.php" class="flex-1 border border-gray-200 bg-white text-gray-900 font-bold py-4 rounded-xl text-center">View My Orders</a>

            <a href="customer_product_list.php" class="flex-1 border border-gray-200 bg-white text-gray-900 font-bold py-4 rounded-xl text-center">Continue Shopping</a>

        </div>

    </main>

</body>

</html>

