<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireStaffLogin();

$fromDate = $_GET['from'] ?? date('Y-m-d', strtotime('-1 month'));
$toDate = $_GET['to'] ?? date('Y-m-d');

$report = fetchSalesReportSummary($conn, $fromDate, $toDate);
$reportRows = $report['reportRows'];
$chartSales = $report['chartSales'];
$statusCounts = $report['statusCounts'];
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Generate Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.min.js"></script>
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .pl-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.5rem; font-size: 0.875rem; }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; }
        .nav-active { color: #111827; border-bottom: 2px solid #111827; padding-bottom: 2px; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased">
    <?php $staffNavActive = 'reports'; require __DIR__ . '/includes/staff_header.php'; ?>
    <main class="max-w-7xl mx-auto px-4 py-10">
        <h1 class="text-3xl font-black mb-8">Generate Report</h1>
        <form method="GET" action="staff_report.php" class="bg-white rounded-2xl shadow-sm border p-6 mb-6 flex flex-col md:flex-row gap-4 items-end">
            <div class="flex-1"><label class="block text-sm font-semibold mb-2">From Date</label><input type="date" name="from" id="fromDate" value="<?= h($fromDate) ?>" class="pl-input"></div>
            <div class="flex-1"><label class="block text-sm font-semibold mb-2">To Date</label><input type="date" name="to" id="toDate" value="<?= h($toDate) ?>" class="pl-input"></div>
            <button type="submit" class="bg-pl-yellow font-bold py-2 px-8 rounded-xl flex items-center gap-2"><i class="fa-solid fa-rotate"></i> Generate</button>
            <a href="actions/export_report.php?from=<?= urlencode($fromDate) ?>&to=<?= urlencode($toDate) ?>" class="border font-bold py-2 px-6 rounded-xl flex items-center gap-2"><i class="fa-solid fa-download"></i> Export</a>
        </form>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-2xl border p-6"><p class="text-sm text-gray-400">Total Orders</p><p class="text-2xl font-bold"><?= (int) $report['orderCount'] ?></p></div>
            <div class="bg-white rounded-2xl border p-6"><p class="text-sm text-gray-400">Items Sold</p><p class="text-2xl font-bold"><?= (int) $report['itemsSold'] ?></p></div>
            <div class="bg-white rounded-2xl border p-6"><p class="text-sm text-gray-400">Unique Customers</p><p class="text-2xl font-bold"><?= (int) $report['uniqueCustomers'] ?></p></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-2xl border p-6"><p class="text-sm text-gray-400">Product Subtotal</p><p class="text-2xl font-bold">HK$<?= number_format($report['productSubtotal'], 0) ?></p></div>
            <div class="bg-white rounded-2xl border p-6"><p class="text-sm text-gray-400">Delivery Fees</p><p class="text-2xl font-bold">HK$<?= number_format($report['deliveryFees'], 0) ?></p></div>
            <div class="bg-white rounded-2xl border p-6"><p class="text-sm text-gray-400">Payment Fees</p><p class="text-2xl font-bold">HK$<?= number_format($report['paymentFees'], 0) ?></p></div>
            <div class="bg-white rounded-2xl border p-6 ring-2 ring-yellow-200"><p class="text-sm text-gray-400">Grand Total</p><p class="text-2xl font-black text-yellow-600">HK$<?= number_format($report['grandTotal'], 0) ?></p></div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded-2xl border p-6"><h3 class="text-lg font-bold mb-4">Sales by Furniture</h3><p class="text-xs text-gray-400 mb-3">Product revenue only (excludes delivery and payment fees).</p><div id="salesChart"></div></div>
            <div class="bg-white rounded-2xl border p-6"><h3 class="text-lg font-bold mb-4">Order Status Distribution</h3><div id="statusChart"></div></div>
        </div>
        <div class="bg-white rounded-2xl border overflow-hidden">
            <div class="p-6 border-b"><h3 class="text-lg font-bold">Sales Details</h3><p class="text-xs text-gray-400 mt-1">Line items show product subtotals only.</p></div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="text-left py-4 px-6 text-xs font-bold text-gray-500 uppercase">Order ID</th>
                            <th class="text-left py-4 px-6 text-xs font-bold text-gray-500 uppercase">Image</th>
                            <th class="text-left py-4 px-6 text-xs font-bold text-gray-500 uppercase">Furniture Name</th>
                            <th class="text-center py-4 px-6 text-xs font-bold text-gray-500 uppercase">Qty</th>
                            <th class="text-right py-4 px-6 text-xs font-bold text-gray-500 uppercase">Line Sales (HK$)</th>
                        </tr>
                    </thead>
                    <tbody id="reportTableBody" class="divide-y">
                        <?php foreach ($reportRows as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-6 font-medium"><?= h(formatOrderCode((int) $row['oid'])) ?></td>
                            <td class="py-4 px-6"><img src="<?= h($row['image']) ?>" class="w-12 h-12 rounded object-cover" alt=""></td>
                            <td class="py-4 px-6"><?= h($row['fname']) ?></td>
                            <td class="py-4 px-6 text-center"><?= (int) $row['oqty'] ?></td>
                            <td class="py-4 px-6 text-right font-bold">HK$<?= number_format($row['sales'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="bg-gray-50 border-t">
                        <tr>
                            <td colspan="4" class="py-4 px-6 text-right text-sm font-bold text-gray-600">Period Product Subtotal</td>
                            <td class="py-4 px-6 text-right font-black">HK$<?= number_format($report['productSubtotal'], 2) ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="py-4 px-6 text-right text-sm font-bold text-gray-600">Delivery + Payment Fees</td>
                            <td class="py-4 px-6 text-right font-bold">HK$<?= number_format($report['deliveryFees'] + $report['paymentFees'], 2) ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="py-4 px-6 text-right text-sm font-black text-gray-900">Grand Total</td>
                            <td class="py-4 px-6 text-right font-black text-yellow-600">HK$<?= number_format($report['grandTotal'], 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </main>
    <script>
        const chartSales = <?= json_encode($chartSales) ?>;
        const statusData = <?= json_encode($statusCounts) ?>;

        if (chartSales.length) {
            new ApexCharts(document.querySelector("#salesChart"), {
                series: [{ name: 'Product Sales (HK$)', data: chartSales.map(d => d.sales) }],
                chart: { type: 'bar', height: 300, toolbar: { show: false } },
                plotOptions: { bar: { borderRadius: 8, columnWidth: '60%' } },
                colors: ['#ffcc29'],
                xaxis: { categories: chartSales.map(d => d.name.split(' ').slice(0, 2).join(' ')), labels: { style: { fontSize: '11px' } } },
                yaxis: { labels: { formatter: v => 'HK$' + (v / 1000).toFixed(0) + 'k' } },
                tooltip: { y: { formatter: v => 'HK$' + v.toLocaleString() } }
            }).render();
        }

        const statusValues = Object.values(statusData).filter(v => v > 0);
        const statusLabels = Object.keys(statusData).filter(k => statusData[k] > 0);
        if (statusValues.length) {
            new ApexCharts(document.querySelector("#statusChart"), {
                series: statusValues,
                chart: { type: 'donut', height: 300 },
                labels: statusLabels,
                colors: ['#3b82f6', '#22c55e', '#ef4444', '#6b7280', '#f59e0b'],
                legend: { position: 'bottom' }
            }).render();
        }
    </script>
</body>
</html>
