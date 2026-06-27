<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireStaffLogin();

$sql = "SELECT o.oid, o.odate, o.ototalamount, o.odeliverydate, o.odeliveraddress, o.ostatus,
               ofu.fid, ofu.oqty, f.fname, f.fprice, f.fimage,
               c.cname, c.ctel
        FROM Orders o
        INNER JOIN OrderFurnitures ofu ON o.oid = ofu.oid
        INNER JOIN Furnitures f ON ofu.fid = f.fid
        INNER JOIN Customers c ON o.cid = c.cid
        ORDER BY o.oid DESC";
$result = mysqli_query($conn, $sql);

$orders = [];
while ($row = mysqli_fetch_assoc($result)) {
    $oid = (int) $row['oid'];
    $fid = (int) $row['fid'];
    $oqty = (int) $row['oqty'];
    $statusCode = (int) $row['ostatus'];
    $deliveryDisplay = getOrderDeliveryDisplay(
        $statusCode,
        $row['oexpecteddeliverydate'] ?? null,
        $row['odeliverydate'] ?? null
    );
    $orders[] = [
        'id' => $oid,
        'orderCode' => formatOrderCode($oid),
        'fid' => $fid,
        'furnitureCode' => formatFurnitureCode($fid),
        'orderDate' => date('Y-m-d', strtotime($row['odate'])),
        'deliveryAddress' => $row['odeliveraddress'],
        'deliveryDateLabel' => $deliveryDisplay['deliveryDateLabel'],
        'deliveryDateValue' => $deliveryDisplay['deliveryDateValue'],
        'customerContactName' => formatCustomerContactName(
            $row['cfirstname'] ?? null,
            $row['clastname'] ?? null,
            $row['cname'] ?? null
        ),
        'customerContactTel' => $row['ctel'],
        'furniture' => $row['fname'],
        'image' => furnitureImagePath($fid, $row['fimage']),
        'qty' => $oqty,
        'lineAmount' => (float) $row['fprice'] * $oqty,
        'orderTotal' => (float) $row['ototalamount'],
        'totalAmount' => (float) $row['ototalamount'],
        'status' => orderStatusLabel($statusCode),
        'materials' => getMaterialUsageSummary($conn, $fid, $oqty),
        'materialDetails' => fetchOrderMaterialDetails($conn, $fid, $oqty),
    ];
}

$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Update Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pl-yellow { background-color: #ffcc29; }
        .pl-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.5rem; font-size: 0.875rem; }
        .pl-input:focus { border-color: #ffcc29; box-shadow: 0 0 0 3px rgba(255, 204, 41, 0.2); }
        .nav-link { color: #9ca3af; font-size: 0.875rem; font-weight: 500; }
        .nav-active { color: #111827; border-bottom: 2px solid #111827; padding-bottom: 2px; }
        .status-Pending { background-color: #dbeafe; color: #1e40af; }
        .status-approved { background-color: #dcfce7; color: #166534; }
        .status-rejected { background-color: #fee2e2; color: #991b1b; }
        .status-delivered { background-color: #f3f4f6; color: #374151; }
        .status-select {
            min-width: 7.5rem;
            width: auto;
            max-width: 100%;
            padding: 0.5rem 2rem 0.5rem 0.75rem;
            appearance: auto;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased">
    <?php $staffNavActive = 'orders'; require __DIR__ . '/includes/staff_header.php'; ?>
    <main class="max-w-7xl mx-auto px-4 py-10">
        <h1 class="text-3xl font-black mb-2">Update Order Records</h1>
        <p class="text-sm text-gray-400 mb-6">Process and update customer orders.</p>
        <div class="bg-white rounded-2xl shadow-sm border p-6 mb-6">
            <div class="flex flex-col md:flex-row gap-4">
                <div class="flex-1 relative">
                    <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchOrder" class="pl-input pl-12" placeholder="Search by Order ID, Customer, or Furniture..." onkeyup="filterOrders()">
                </div>
                <select id="filterStatus" class="status-select pl-input md:w-48 bg-white" onchange="filterOrders()">
                    <option value="">All Status</option>
                    <option value="Open">Open</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Delivered">Delivered</option>
                </select>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="text-left py-4 px-4 text-xs font-bold text-gray-500 uppercase">Order ID</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-gray-500 uppercase">Date</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-gray-500 uppercase">Contact</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-gray-500 uppercase">Furniture</th>
                            <th class="text-center py-4 px-4 text-xs font-bold text-gray-500 uppercase">Qty</th>
                            <th class="text-right py-4 px-4 text-xs font-bold text-gray-500 uppercase">Amount</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-gray-500 uppercase">Delivery</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-gray-500 uppercase">Status</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-gray-500 uppercase">Materials</th>
                            <th class="text-center py-4 px-4 text-xs font-bold text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ordersTableBody" class="divide-y"></tbody>
                </table>
            </div>
            <div id="emptyState" class="hidden py-16 text-center"><p class="text-gray-400">No orders found</p></div>
        </div>
        <div class="flex justify-between items-center mt-6">
            <p class="text-sm text-gray-400">Showing <span id="showingCount">0</span> orders</p>
        </div>
    </main>
    <div id="updateModal" class="hidden fixed inset-0 bg-black/70 z-[100] flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-3xl p-8 max-w-2xl w-full shadow-2xl max-h-[90vh] overflow-y-auto">
            <h3 class="text-xl font-bold mb-4">Update Order <span id="modalOrderId"></span></h3>
            <div id="modalDetails" class="text-sm text-gray-600 mb-6 bg-gray-50 p-4 rounded-xl"></div>
            <div class="space-y-4">
                <div><label class="block text-sm font-semibold mb-2">Order Quantity</label><input type="number" id="modalQuantity" class="pl-input" min="1"></div>
                <div><label class="block text-sm font-semibold mb-2">Order Status</label>
                    <select id="modalStatus" class="status-select pl-input bg-white">
                        <option value="Open">Open</option><option value="Approved">Approved</option>
                        <option value="Rejected">Rejected</option><option value="Delivered">Delivered</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-3 mt-8">
                <button onclick="saveOrderUpdate()" class="flex-1 bg-pl-yellow font-bold py-3 rounded-xl">Save Changes</button>
                <button onclick="closeUpdateModal()" class="px-6 py-3 border rounded-xl font-bold">Cancel</button>
            </div>
        </div>
    </div>
    <div id="successToast" class="hidden fixed bottom-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl flex items-center gap-3 z-[110]">
        <i class="fa-solid fa-circle-check text-green-400"></i><span class="text-sm font-medium">Order updated successfully!</span>
    </div>
    <script>
        let orders = <?= json_encode($orders, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let currentEditingOrder = null;

        function getStatusClass(status) {
            return { 'Open':'status-Pending','Pending':'status-Pending','Approved':'status-approved','Rejected':'status-rejected','Delivered':'status-delivered' }[status] || '';
        }

        function truncateText(text, maxLen) {
            if (!text) return '—';
            return text.length > maxLen ? text.slice(0, maxLen) + '…' : text;
        }

        function renderOrders(list) {
            const tbody = document.getElementById('ordersTableBody');
            const empty = document.getElementById('emptyState');
            if (!list.length) { tbody.innerHTML = ''; empty.classList.remove('hidden'); return; }
            empty.classList.add('hidden');
            tbody.innerHTML = list.map(o => `
                <tr class="hover:bg-gray-50">
                    <td class="py-3 px-4 font-medium">${o.orderCode}</td>
                    <td class="py-3 px-4 text-gray-500">${o.orderDate}</td>
                    <td class="py-3 px-4">${o.customerContactName}<br><span class="text-xs text-gray-400">${o.customerContactTel}</span></td>
                    <td class="py-3 px-4"><div class="flex items-center gap-2"><img src="${o.image}" class="w-10 h-10 rounded object-cover shrink-0" alt=""><div><span class="text-xs text-gray-400">${o.furnitureCode}</span><br>${o.furniture}</div></div></td>
                    <td class="py-3 px-4 text-center"><input type="number" value="${o.qty}" min="1" class="pl-input w-16 text-center mx-auto" onchange="updateQuantity(${o.id}, ${o.fid}, this.value)"></td>
                    <td class="py-3 px-4 text-right font-medium">HK$${o.totalAmount.toLocaleString()}</td>
                    <td class="py-3 px-4 text-xs max-w-[10rem]"><span class="text-gray-400">${o.deliveryDateLabel.replace(':','')}</span> ${o.deliveryDateValue || '—'}<br><span class="text-gray-500">${truncateText(o.deliveryAddress, 40)}</span></td>
                    <td class="py-3 px-4"><select class="status-select pl-input text-sm ${getStatusClass(o.status)}" onchange="updateStatus(${o.id}, ${o.fid}, ${o.qty}, this.value)">
                        ${['Open','Approved','Rejected','Delivered'].map(s => `<option value="${s}" ${o.status===s?'selected':''}>${s}</option>`).join('')}
                    </select></td>
                    <td class="py-3 px-4 text-xs text-gray-500 max-w-xs">${truncateText(o.materials, 60)}</td>
                    <td class="py-3 px-4 text-center"><button onclick="openUpdateModal(${o.id}, ${o.fid})" class="text-yellow-500" title="View all details"><i class="fa-solid fa-pen-to-square"></i></button></td>
                </tr>`).join('');
            document.getElementById('showingCount').textContent = list.length;
        }

        function filterOrders() {
            const search = document.getElementById('searchOrder').value.toLowerCase();
            const status = document.getElementById('filterStatus').value;
            renderOrders(orders.filter(o =>
                (o.orderCode.toLowerCase().includes(search) || o.customerContactName.toLowerCase().includes(search) || o.furniture.toLowerCase().includes(search)) &&
                (!status || o.status === status)
            ));
        }

        function postUpdate(payload) {
            return fetch('actions/update_order.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) })
                .then(r => r.json()).then(d => { if (d.success) { showSuccessToast(); setTimeout(() => location.reload(), 800); } else alert(d.message || 'Update failed'); });
        }
        function updateQuantity(id, fid, qty) { const o = orders.find(x => x.id === id && x.fid === fid); if (o) postUpdate({ oid:id, fid, qty: parseInt(qty), status: o.status }); }
        function updateStatus(id, fid, qty, status) { postUpdate({ oid:id, fid, qty, status }); }

        function renderDetailRow(label, value) {
            return `<div class="flex justify-between gap-4 py-1 border-b border-gray-100 last:border-0"><span class="text-gray-400 shrink-0">${label}</span><span class="font-medium text-right">${value || '—'}</span></div>`;
        }

        function renderMaterialTable(details) {
            if (!details || !details.length) {
                return '<p class="text-xs text-gray-400">No materials linked.</p>';
            }
            const rows = details.map(m => `
                <tr class="border-t border-gray-100">
                    <td class="py-2 pr-3">${m.name}</td>
                    <td class="py-2 pr-3 text-center">${m.usedQty}</td>
                    <td class="py-2 pr-3 text-center">${m.physicalQty}</td>
                    <td class="py-2 pr-3 text-center">${m.availableQty}</td>
                    <td class="py-2">${m.unit}</td>
                </tr>`).join('');
            return `<div class="overflow-x-auto mt-2">
                <table class="w-full text-xs">
                    <thead><tr class="text-gray-400 uppercase">
                        <th class="text-left py-1 pr-3">Material Name</th>
                        <th class="py-1 pr-3">Used in Order</th>
                        <th class="py-1 pr-3">Physical Qty</th>
                        <th class="py-1 pr-3">Available Qty</th>
                        <th class="py-1">Unit</th>
                    </tr></thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>`;
        }

        function openUpdateModal(id, fid) {
            currentEditingOrder = orders.find(o => o.id === id && o.fid === fid);
            if (!currentEditingOrder) return;
            const o = currentEditingOrder;
            document.getElementById('modalOrderId').textContent = o.orderCode;
            document.getElementById('modalQuantity').value = o.qty;
            document.getElementById('modalStatus').value = o.status;
            document.getElementById('modalDetails').innerHTML = `
                <p class="font-semibold text-gray-800 mb-3">Order Information</p>
                <div class="space-y-0 mb-4">
                    ${renderDetailRow('Order ID', o.orderCode)}
                    ${renderDetailRow('Order Date', o.orderDate)}
                    ${renderDetailRow('Furniture ID', o.furnitureCode)}
                    ${renderDetailRow('Furniture Image', `<img src="${o.image}" class="w-12 h-12 rounded object-cover inline-block" alt="">`)}
                    ${renderDetailRow('Order Quantity', o.qty)}
                    ${renderDetailRow('Total Order Amount', 'HK$' + o.totalAmount.toLocaleString())}
                    ${renderDetailRow('Customer Contact Name', o.customerContactName)}
                    ${renderDetailRow('Customer Contact Number', o.customerContactTel)}
                    ${renderDetailRow('Delivery Address', o.deliveryAddress)}
                    ${renderDetailRow(o.deliveryDateLabel.replace(':',''), o.deliveryDateValue)}
                    ${renderDetailRow('Order Status', o.status)}
                </div>
                <p class="font-semibold text-gray-800 mb-1">Material Details</p>
                ${renderMaterialTable(o.materialDetails)}`;
            document.getElementById('updateModal').classList.remove('hidden');
        }
        function closeUpdateModal() { document.getElementById('updateModal').classList.add('hidden'); currentEditingOrder = null; }
        function saveOrderUpdate() {
            if (!currentEditingOrder) return;
            postUpdate({ oid: currentEditingOrder.id, fid: currentEditingOrder.fid, qty: parseInt(document.getElementById('modalQuantity').value), status: document.getElementById('modalStatus').value });
            closeUpdateModal();
        }
        function showSuccessToast() {
            const t = document.getElementById('successToast'); t.classList.remove('hidden');
            setTimeout(() => t.classList.add('hidden'), 3000);
        }
        renderOrders(orders);
    </script>
</body>
</html>
