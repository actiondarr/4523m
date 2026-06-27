<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../Connections/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireStaffLogin();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales_report.csv"');

$fromDate = $_GET['from'] ?? date('Y-m-d', strtotime('-1 month'));
$toDate = $_GET['to'] ?? date('Y-m-d');

$report = fetchSalesReportSummary($conn, $fromDate, $toDate);

$out = fopen('php://output', 'w');
fputcsv($out, ['Sales Report Summary', $fromDate . ' to ' . $toDate]);
fputcsv($out, ['Product Subtotal', $report['productSubtotal']]);
fputcsv($out, ['Delivery Fees', $report['deliveryFees']]);
fputcsv($out, ['Payment Fees', $report['paymentFees']]);
fputcsv($out, ['Grand Total', $report['grandTotal']]);
fputcsv($out, []);
fputcsv($out, ['Order ID', 'Furniture Name', 'Quantity', 'Line Sales (HK$)']);

foreach ($report['reportRows'] as $row) {
    fputcsv($out, [
        formatOrderCode((int) $row['oid']),
        $row['fname'],
        $row['oqty'],
        $row['sales'],
    ]);
}

fputcsv($out, []);
fputcsv($out, ['Order ID', 'Product Subtotal', 'Delivery Fee', 'Payment Fee', 'Order Total']);

foreach ($report['orderSummaries'] as $order) {
    fputcsv($out, [
        formatOrderCode((int) $order['oid']),
        $order['lineSubtotal'],
        $order['deliveryFee'],
        $order['paymentFee'],
        $order['orderTotal'],
    ]);
}

fclose($out);
exit;
