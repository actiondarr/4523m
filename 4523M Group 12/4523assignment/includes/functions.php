<?php

function appUrl(string $path = ''): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $base = str_ends_with($scriptDir, '/actions') ? dirname($scriptDir) : $scriptDir;
    $path = ltrim(str_replace('\\', '/', $path), '/');
    return rtrim($base, '/') . ($path !== '' ? '/' . $path : '');
}

function isValidEmail(string $email): bool
{
    return (bool) preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', trim($email));
}

function isValidHKPhone(string $phone): bool
{
    $digits = preg_replace('/\D/', '', $phone);
    return (bool) preg_match('/^\d{8}$/', $digits);
}

function minPasswordLength(): int
{
    return 6;
}

function orderQuantityChangesLocked(int $statusCode): bool
{
    return in_array($statusCode, [3, 4], true);
}

function validateCheckoutInput(array $input): ?string
{
    $required = [
        'firstName' => 'First name',
        'lastName' => 'Last name',
        'email' => 'Email',
        'phone' => 'Phone number',
        'block' => 'Block / floor / flat',
        'district' => 'District / street / building',
    ];
    foreach ($required as $field => $label) {
        if (trim($input[$field] ?? '') === '') {
            return $label . ' is required.';
        }
    }
    if (!isValidEmail($input['email'] ?? '')) {
        return 'Please enter a valid email address.';
    }
    if (!isValidHKPhone($input['phone'] ?? '')) {
        return 'Phone must be 8 digits (HK).';
    }
    $delivery = $input['delivery'] ?? 'free';
    if (!in_array($delivery, ['free', 'standard', 'express'], true)) {
        return 'Invalid delivery option.';
    }
    $payment = $input['payment'] ?? 'bank';
    if (!in_array($payment, ['bank', 'credit', 'cod'], true)) {
        return 'Invalid payment option.';
    }
    return null;
}

function validateProfileInput(array $input): ?string
{
    if (trim($input['contact'] ?? '') === '') {
        return 'Contact number is required.';
    }
    if (!isValidHKPhone($input['contact'] ?? '')) {
        return 'Phone must be 8 digits (HK).';
    }
    if (trim($input['address'] ?? '') === '') {
        return 'Address is required.';
    }
    $password = trim($input['password'] ?? '');
    if ($password !== '' && strlen($password) < minPasswordLength()) {
        return 'Password must be at least ' . minPasswordLength() . ' characters.';
    }
    return null;
}

function validateRegisterInput(array $input): ?string
{
    $required = [
        'firstName' => 'First name',
        'lastName' => 'Last name',
        'email' => 'Email',
        'phone' => 'Phone number',
        'block' => 'Block / floor / flat',
        'district' => 'District / street / building',
        'username' => 'Username',
    ];
    foreach ($required as $field => $label) {
        if (trim($input[$field] ?? '') === '') {
            return $label . ' is required.';
        }
    }
    if (!isValidEmail($input['email'] ?? '')) {
        return 'Please enter a valid email address.';
    }
    if (!isValidHKPhone($input['phone'] ?? '')) {
        return 'Phone must be 8 digits (HK).';
    }
    $password = $input['password'] ?? '';
    $confirmPassword = $input['confirmPassword'] ?? '';
    if ($password !== $confirmPassword) {
        return 'Passwords do not match.';
    }
    if (strlen($password) < minPasswordLength()) {
        return 'Password must be at least ' . minPasswordLength() . ' characters long.';
    }
    return null;
}

function orderStatusLabel(int $code): string
{
    $map = [1 => 'Open', 2 => 'Approved', 3 => 'Rejected', 4 => 'Delivered', 5 => 'Cancelled'];
    return $map[$code] ?? 'Open';
}

function orderStatusCode(string $label): int
{
    $map = ['Open' => 1, 'Pending' => 1, 'Approved' => 2, 'Rejected' => 3, 'Delivered' => 4, 'Cancelled' => 5];
    return $map[$label] ?? 1;
}

function orderStatusClass(int $code): string
{
    $map = [
        1 => 'bg-blue-100 text-blue-700 border-blue-200',
        2 => 'bg-yellow-100 text-yellow-700 border-yellow-200',
        3 => 'bg-red-100 text-red-700 border-red-200',
        4 => 'bg-green-100 text-green-700 border-green-200',
        5 => 'bg-red-100 text-red-700 border-red-200',
    ];
    return $map[$code] ?? 'bg-gray-100 text-gray-700 border-gray-200';
}

function staffStatusClass(string $label): string
{
    $map = [
        'Open' => 'status-Pending', 'Pending' => 'status-Pending',
        'Approved' => 'status-approved', 'Rejected' => 'status-rejected', 'Delivered' => 'status-delivered',
    ];
    return $map[$label] ?? '';
}

function furnitureImagePath(int $fid, ?string $fimage = null): string
{
    if (!empty($fimage)) {
        return $fimage;
    }
    $defaults = [
        1 => 'images/chair.png', 2 => 'images/table.png', 3 => 'images/sofa.png',
        4 => 'images/wardrobe.png', 5 => 'images/storage_rack.png', 6 => 'images/bed_frame.png',
    ];
    return $defaults[$fid] ?? 'images/chair.png';
}

function getFurnitureStock(mysqli $conn, int $fid): int
{
    $sql = "SELECT fm.pmqty, m.mqty FROM FurnitureMaterials fm
            INNER JOIN Materials m ON fm.mid = m.mid WHERE fm.fid = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $fid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $minStock = PHP_INT_MAX;
    $hasMaterials = false;
    while ($row = mysqli_fetch_assoc($result)) {
        $hasMaterials = true;
        $pmqty = (int) $row['pmqty'];
        if ($pmqty <= 0) {
            mysqli_stmt_close($stmt);
            return 0;
        }
        $minStock = min($minStock, (int) floor((int) $row['mqty'] / $pmqty));
    }
    mysqli_stmt_close($stmt);
    return $hasMaterials ? max(0, $minStock) : 0;
}

function fetchAllFurnitureWithStock(mysqli $conn): array
{
    $items = [];
    $result = mysqli_query($conn, "SELECT fid, fname, fdesc, fprice, fimage FROM Furnitures ORDER BY fid");
    while ($row = mysqli_fetch_assoc($result)) {
        $fid = (int) $row['fid'];
        $items[] = [
            'fid' => $fid,
            'fname' => $row['fname'],
            'fdesc' => $row['fdesc'],
            'fprice' => (float) $row['fprice'],
            'fimage' => furnitureImagePath($fid, $row['fimage'] ?? null),
            'stock' => getFurnitureStock($conn, $fid),
        ];
    }
    return $items;
}

function decreaseMaterialsForOrder(mysqli $conn, int $fid, int $qty): bool
{
    $sql = "SELECT fm.mid, fm.pmqty, m.mqty FROM FurnitureMaterials fm
            INNER JOIN Materials m ON fm.mid = m.mid WHERE fm.fid = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $fid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        if ((int) $row['mqty'] < (int) $row['pmqty'] * $qty) {
            mysqli_stmt_close($stmt);
            return false;
        }
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);

    foreach ($rows as $row) {
        $needed = (int) $row['pmqty'] * $qty;
        $mid = (int) $row['mid'];
        $upd = mysqli_prepare($conn, "UPDATE Materials SET mqty = mqty - ? WHERE mid = ?");
        mysqli_stmt_bind_param($upd, 'ii', $needed, $mid);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
    }
    return count($rows) > 0;
}

function restoreMaterialsForOrder(mysqli $conn, int $oid): void
{
    $stmt = mysqli_prepare($conn, "SELECT fid, oqty FROM OrderFurnitures WHERE oid = ?");
    mysqli_stmt_bind_param($stmt, 'i', $oid);
    mysqli_stmt_execute($stmt);
    $lines = mysqli_stmt_get_result($stmt);

    while ($line = mysqli_fetch_assoc($lines)) {
        $fid = (int) $line['fid'];
        $qty = (int) $line['oqty'];
        $matStmt = mysqli_prepare($conn, "SELECT mid, pmqty FROM FurnitureMaterials WHERE fid = ?");
        mysqli_stmt_bind_param($matStmt, 'i', $fid);
        mysqli_stmt_execute($matStmt);
        $mats = mysqli_stmt_get_result($matStmt);
        while ($mat = mysqli_fetch_assoc($mats)) {
            $restore = (int) $mat['pmqty'] * $qty;
            $mid = (int) $mat['mid'];
            $upd = mysqli_prepare($conn, "UPDATE Materials SET mqty = mqty + ? WHERE mid = ?");
            mysqli_stmt_bind_param($upd, 'ii', $restore, $mid);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
        }
        mysqli_stmt_close($matStmt);
    }
    mysqli_stmt_close($stmt);
}

function restoreMaterialsForFurniture(mysqli $conn, int $fid, int $qty): void
{
    if ($qty <= 0) {
        return;
    }

    $matStmt = mysqli_prepare($conn, "SELECT mid, pmqty FROM FurnitureMaterials WHERE fid = ?");
    mysqli_stmt_bind_param($matStmt, 'i', $fid);
    mysqli_stmt_execute($matStmt);
    $mats = mysqli_stmt_get_result($matStmt);
    while ($mat = mysqli_fetch_assoc($mats)) {
        $restore = (int) $mat['pmqty'] * $qty;
        $mid = (int) $mat['mid'];
        $upd = mysqli_prepare($conn, "UPDATE Materials SET mqty = mqty + ? WHERE mid = ?");
        mysqli_stmt_bind_param($upd, 'ii', $restore, $mid);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
    }
    mysqli_stmt_close($matStmt);
}

function deductMaterialsForWholeOrder(mysqli $conn, int $oid): bool
{
    $stmt = mysqli_prepare($conn, "SELECT fid, oqty FROM OrderFurnitures WHERE oid = ?");
    mysqli_stmt_bind_param($stmt, 'i', $oid);
    mysqli_stmt_execute($stmt);
    $lines = mysqli_stmt_get_result($stmt);

    while ($line = mysqli_fetch_assoc($lines)) {
        if (!decreaseMaterialsForOrder($conn, (int) $line['fid'], (int) $line['oqty'])) {
            mysqli_stmt_close($stmt);
            return false;
        }
    }
    mysqli_stmt_close($stmt);
    return true;
}

function getMaterialUsageSummary(mysqli $conn, int $fid, int $oqty): string
{
    $details = fetchOrderMaterialDetails($conn, $fid, $oqty);
    $parts = [];
    foreach ($details as $row) {
        $parts[] = $row['name'] . ': ' . $row['usedQty'] . ' ' . $row['unit'];
    }
    return implode(', ', $parts);
}

function fetchOrderMaterialDetails(mysqli $conn, int $fid, int $oqty): array
{
    $stmt = mysqli_prepare($conn,
        "SELECT m.mid, m.mname, m.mqty, m.munit, fm.pmqty FROM FurnitureMaterials fm
         INNER JOIN Materials m ON fm.mid = m.mid WHERE fm.fid = ? ORDER BY m.mid");
    mysqli_stmt_bind_param($stmt, 'i', $fid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $usedQty = (int) $row['pmqty'] * $oqty;
        $physicalQty = (int) $row['mqty'] + $usedQty;
        $items[] = [
            'mid' => (int) $row['mid'],
            'code' => formatMaterialCode((int) $row['mid']),
            'name' => $row['mname'],
            'usedQty' => $usedQty,
            'physicalQty' => $physicalQty,
            'availableQty' => (int) $row['mqty'],
            'unit' => $row['munit'],
        ];
    }
    mysqli_stmt_close($stmt);
    return $items;
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function initCart(): void
{
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

function sanitizeLoginRedirect(string $redirect): ?string
{
    if (str_contains($redirect, '://') || str_starts_with($redirect, '//')) {
        return null;
    }
    $basename = basename($redirect);
    if (!str_ends_with($basename, '.php')) {
        return null;
    }
    return $basename;
}

function storePendingCartAdd(int $fid, int $qty): void
{
    $_SESSION['pending_cart'] = ['fid' => $fid, 'qty' => $qty];
}

function addItemToCart(mysqli $conn, int $fid, int $qty): array
{
    initCart();
    $stmt = mysqli_prepare($conn, "SELECT fid, fname, fprice, fimage FROM Furnitures WHERE fid = ?");
    mysqli_stmt_bind_param($stmt, 'i', $fid);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$product) {
        return ['success' => false, 'message' => 'Product not found'];
    }
    $stock = getFurnitureStock($conn, $fid);
    if ($qty > $stock) {
        return ['success' => false, 'message' => 'Insufficient stock'];
    }
    $img = furnitureImagePath($fid, $product['fimage']);
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['fid'] === $fid) {
            $item['qty'] = min($stock, $item['qty'] + $qty);
            $item['totalAmount'] = $item['qty'] * (float) $product['fprice'];
            $found = true;
            break;
        }
    }
    unset($item);
    if (!$found) {
        $_SESSION['cart'][] = [
            'fid' => $fid,
            'fname' => $product['fname'],
            'price' => (float) $product['fprice'],
            'qty' => $qty,
            'totalAmount' => $qty * (float) $product['fprice'],
            'img' => $img,
        ];
    }
    return ['success' => true, 'message' => ''];
}

function applyPendingCartAdd(mysqli $conn): array
{
    if (!isset($_SESSION['pending_cart'])) {
        return ['success' => false, 'applied' => false, 'message' => ''];
    }
    $pending = $_SESSION['pending_cart'];
    unset($_SESSION['pending_cart']);
    $result = addItemToCart($conn, (int) $pending['fid'], (int) $pending['qty']);
    $result['applied'] = true;
    return $result;
}

function calcDeliveryFee(string $option): int
{
    return match ($option) {
        'standard' => 30,
        'express' => 150,
        default => 0,
    };
}

function calcPaymentFee(string $method, float $subtotal): int
{
    return match ($method) {
        'credit' => (int) round($subtotal * 0.036),
        'cod' => 50,
        default => 0,
    };
}

function deliveryLeadDaysMap(): array
{
    return ['free' => 4, 'standard' => 3, 'express' => 1];
}

function calcDeliveryDays(string $option): int
{
    $map = deliveryLeadDaysMap();
    return $map[$option] ?? $map['free'];
}

function hashPassword(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword(string $password, string $storedHash): bool
{
    if (password_verify($password, $storedHash)) {
        return true;
    }
    return hash_equals($storedHash, $password);
}

function passwordNeedsRehash(string $storedHash): bool
{
    return !str_starts_with($storedHash, '$2y$') && !str_starts_with($storedHash, '$2a$') && !str_starts_with($storedHash, '$2b$');
}

function calcOrderTotal(float $subtotal, string $delivery, string $payment): float
{
    return $subtotal + calcDeliveryFee($delivery) + calcPaymentFee($payment, $subtotal);
}

function calcDeliveryDateTime(string $option, ?string $fromDate = null): string
{
    $days = calcDeliveryDays($option);
    $base = $fromDate ? strtotime($fromDate) : time();
    return date('Y-m-d H:i:s', strtotime("+{$days} days", $base));
}

function parseCustomerAddress(string $caddr): array
{
    $parts = explode(', ', $caddr, 2);
    return [
        'block' => $parts[0] ?? '',
        'district' => $parts[1] ?? '',
    ];
}

function getCustomerShippingProfile(mysqli $conn, int $cid): ?array
{
    $stmt = mysqli_prepare($conn,
        "SELECT cfirstname, clastname, cemail, ctel, caddr FROM Customers WHERE cid = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $cid);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        return null;
    }

    $address = parseCustomerAddress($row['caddr'] ?? '');
    return [
        'firstName' => $row['cfirstname'] ?? '',
        'lastName' => $row['clastname'] ?? '',
        'email' => $row['cemail'] ?? '',
        'phone' => $row['ctel'] ?? '',
        'block' => $address['block'],
        'district' => $address['district'],
    ];
}

function updateCustomerShipping(mysqli $conn, int $cid, array $data): void
{
    $firstName = trim($data['firstName'] ?? '');
    $lastName = trim($data['lastName'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $block = trim($data['block'] ?? '');
    $district = trim($data['district'] ?? '');
    $caddr = trim($block . ', ' . $district);

    $stmt = mysqli_prepare($conn,
        "UPDATE Customers SET cfirstname = ?, clastname = ?, cemail = ?, ctel = ?, caddr = ? WHERE cid = ?");
    mysqli_stmt_bind_param($stmt, 'sssssi', $firstName, $lastName, $email, $phone, $caddr, $cid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function formatCustomerContactName(?string $first, ?string $last, ?string $fallback): string
{
    $name = trim(trim($first ?? '') . ' ' . trim($last ?? ''));
    return $name !== '' ? $name : ($fallback ?? '');
}

function formatOrderCode(int $oid): string
{
    return 'ORD-' . str_pad((string) $oid, 4, '0', STR_PAD_LEFT);
}

function formatCustomerCode(int $cid): string
{
    return 'CUST-' . str_pad((string) $cid, 4, '0', STR_PAD_LEFT);
}

function formatFurnitureCode(int $fid): string
{
    return 'FURN-' . str_pad((string) $fid, 3, '0', STR_PAD_LEFT);
}

function getFurnitureCategory(int $fid): string
{
    return match ($fid) {
        1, 3 => 'seating',
        2 => 'tables',
        4, 5 => 'storage',
        default => 'other',
    };
}

function getFurnitureCategoryLabel(string $category): string
{
    return match ($category) {
        'seating' => 'Seating Collection',
        'tables' => 'Tables',
        'storage' => 'Storage',
        default => 'Other',
    };
}

function formatDeliveryOptionLabel(string $option): string
{
    return match ($option) {
        'standard' => 'Standard Delivery',
        'express' => 'Express Delivery',
        default => 'Free Delivery',
    };
}

function resolveOrderCancelDeliveryDate(int $statusCode, ?string $expectedDate, ?string $confirmedDate): string
{
    $expected = $expectedDate ? date('Y-m-d', strtotime($expectedDate)) : '';
    $confirmed = $confirmedDate ? date('Y-m-d', strtotime($confirmedDate)) : '';

    if ($statusCode === 1) {
        return $expected;
    }

    if (in_array($statusCode, [3, 5], true)) {
        return $expected ?: $confirmed;
    }

    if ($statusCode === 2) {
        return $confirmed ?: $expected;
    }

    return $expected ?: $confirmed;
}

function daysUntilDeliveryDate(?string $deliveryDateTime): ?int
{
    if ($deliveryDateTime === null || $deliveryDateTime === '') {
        return null;
    }

    $tz = new DateTimeZone('Asia/Hong_Kong');
    $today = new DateTime('today', $tz);
    $deliveryDay = date('Y-m-d', strtotime($deliveryDateTime));
    $delivery = new DateTime($deliveryDay, $tz);

    return (int) $today->diff($delivery)->format('%r%a');
}

function canCustomerCancelOrder(
    int $statusCode,
    string $deliveryOption,
    ?string $expectedDate,
    ?string $confirmedDate
): bool {
    if (in_array($statusCode, [3, 4, 5], true)) {
        return false;
    }

    if ($deliveryOption === 'express') {
        return false;
    }

    $cancelDate = resolveOrderCancelDeliveryDate($statusCode, $expectedDate, $confirmedDate);
    if ($cancelDate === '') {
        return false;
    }

    $daysUntil = daysUntilDeliveryDate($cancelDate);

    return $daysUntil !== null && $daysUntil > 2;
}

function getOrderDeliveryDisplay(int $statusCode, ?string $expectedDate, ?string $confirmedDate): array
{
    $expected = $expectedDate ? date('Y-m-d', strtotime($expectedDate)) : '';
    $confirmed = $confirmedDate ? date('Y-m-d', strtotime($confirmedDate)) : '';
    $cancelDate = resolveOrderCancelDeliveryDate($statusCode, $expectedDate, $confirmedDate);

    if ($statusCode === 1) {
        return [
            'deliveryDateLabel' => 'Expected Delivery:',
            'deliveryDateValue' => $expected,
            'cancelDeliveryDate' => $cancelDate,
        ];
    }

    if (in_array($statusCode, [3, 5], true)) {
        return [
            'deliveryDateLabel' => 'Expected Delivery:',
            'deliveryDateValue' => $expected,
            'cancelDeliveryDate' => $cancelDate,
        ];
    }

    $displayDate = $confirmed ?: $expected;
    return [
        'deliveryDateLabel' => 'Delivery:',
        'deliveryDateValue' => $displayDate,
        'cancelDeliveryDate' => $cancelDate,
    ];
}

function materialLowStockThreshold(): int
{
    return 50;
}

function formatMaterialCode(int $mid): string
{
    return 'MAT-' . str_pad((string) $mid, 3, '0', STR_PAD_LEFT);
}

function fetchAllMaterials(mysqli $conn): array
{
    $items = [];
    $result = mysqli_query($conn, "SELECT mid, mname, mqty, munit FROM Materials ORDER BY mid");
    while ($row = mysqli_fetch_assoc($result)) {
        $mqty = (int) $row['mqty'];
        $items[] = [
            'mid' => (int) $row['mid'],
            'code' => formatMaterialCode((int) $row['mid']),
            'name' => $row['mname'],
            'qty' => $mqty,
            'unit' => $row['munit'],
            'isLow' => $mqty < materialLowStockThreshold(),
        ];
    }
    return $items;
}

function restockMaterial(mysqli $conn, int $mid, int $addQty): bool
{
    if ($mid <= 0 || $addQty <= 0) {
        return false;
    }
    $stmt = mysqli_prepare($conn, "UPDATE Materials SET mqty = mqty + ? WHERE mid = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $addQty, $mid);
    $ok = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $ok;
}

function insertMaterial(mysqli $conn, string $name, int $qty, string $unit): bool
{
    $name = trim($name);
    $unit = trim($unit);
    if ($name === '' || $unit === '' || $qty < 0) {
        return false;
    }
    $stmt = mysqli_prepare($conn, "INSERT INTO Materials (mname, mqty, munit) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'sis', $name, $qty, $unit);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function getFurnitureMaterialBom(mysqli $conn, int $fid): array
{
    $stmt = mysqli_prepare($conn,
        "SELECT m.mid, m.mname, fm.pmqty, m.mqty, m.munit FROM FurnitureMaterials fm
         INNER JOIN Materials m ON fm.mid = m.mid WHERE fm.fid = ? ORDER BY m.mid");
    mysqli_stmt_bind_param($stmt, 'i', $fid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $parts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $pmqty = (int) $row['pmqty'];
        $mqty = (int) $row['mqty'];
        $parts[] = [
            'code' => formatMaterialCode((int) $row['mid']),
            'name' => $row['mname'],
            'perUnit' => $pmqty,
            'available' => $mqty,
            'unit' => $row['munit'],
            'maxUnits' => $pmqty > 0 ? (int) floor($mqty / $pmqty) : 0,
        ];
    }
    mysqli_stmt_close($stmt);
    return $parts;
}

function fetchFurnitureStockOverview(mysqli $conn): array
{
    $items = [];
    $result = mysqli_query($conn, "SELECT fid, fname, fprice FROM Furnitures ORDER BY fid");
    while ($row = mysqli_fetch_assoc($result)) {
        $fid = (int) $row['fid'];
        $items[] = [
            'fid' => $fid,
            'code' => formatFurnitureCode($fid),
            'name' => $row['fname'],
            'price' => (float) $row['fprice'],
            'stock' => getFurnitureStock($conn, $fid),
            'materials' => getFurnitureMaterialBom($conn, $fid),
        ];
    }
    return $items;
}

function fetchStaffDashboardStats(mysqli $conn): array
{
    $openResult = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM Orders WHERE ostatus = 1");
    $openOrders = (int) mysqli_fetch_assoc($openResult)['cnt'];

    $threshold = materialLowStockThreshold();
    $lowResult = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM Materials WHERE mqty < {$threshold}");
    $lowStockMaterials = (int) mysqli_fetch_assoc($lowResult)['cnt'];

    $todayResult = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM Orders WHERE DATE(odate) = CURDATE()");
    $todayOrders = (int) mysqli_fetch_assoc($todayResult)['cnt'];

    $pendingResult = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM Orders WHERE ostatus = 2");
    $pendingDelivery = (int) mysqli_fetch_assoc($pendingResult)['cnt'];

    return [
        'openOrders' => $openOrders,
        'lowStockMaterials' => $lowStockMaterials,
        'todayOrders' => $todayOrders,
        'pendingDelivery' => $pendingDelivery,
    ];
}

function fetchFurnitureForEdit(mysqli $conn, int $fid): ?array
{
    $stmt = mysqli_prepare($conn, "SELECT fid, fname, fdesc, fprice, fimage FROM Furnitures WHERE fid = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $fid);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        return null;
    }
    $bomStmt = mysqli_prepare($conn, "SELECT mid, pmqty FROM FurnitureMaterials WHERE fid = ? ORDER BY mid");
    mysqli_stmt_bind_param($bomStmt, 'i', $fid);
    mysqli_stmt_execute($bomStmt);
    $bomResult = mysqli_stmt_get_result($bomStmt);
    $bom = [];
    while ($bomRow = mysqli_fetch_assoc($bomResult)) {
        $bom[] = ['mid' => (int) $bomRow['mid'], 'pmqty' => (int) $bomRow['pmqty']];
    }
    mysqli_stmt_close($bomStmt);
    return [
        'fid' => (int) $row['fid'],
        'fname' => $row['fname'],
        'fdesc' => $row['fdesc'],
        'fprice' => (float) $row['fprice'],
        'fimage' => furnitureImagePath((int) $row['fid'], $row['fimage'] ?? null),
        'bom' => $bom,
    ];
}

function fetchOrderReceipt(mysqli $conn, int $oid, int $cid): ?array
{
    $stmt = mysqli_prepare($conn,
        "SELECT o.oid, o.odate, o.ototalamount, o.cid, o.odeliverydate, o.oexpecteddeliverydate,
                o.odeliveraddress, o.odeliveryoption, o.opaymentmethod, o.ostatus,
                c.cfirstname, c.clastname, c.cname, c.cemail, c.ctel
         FROM Orders o
         INNER JOIN Customers c ON o.cid = c.cid
         WHERE o.oid = ? AND o.cid = ?
         LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ii', $oid, $cid);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$order) {
        return null;
    }

    $lineStmt = mysqli_prepare($conn,
        "SELECT ofu.fid, ofu.oqty, f.fname, f.fprice, f.fimage
         FROM OrderFurnitures ofu
         INNER JOIN Furnitures f ON ofu.fid = f.fid
         WHERE ofu.oid = ?");
    mysqli_stmt_bind_param($lineStmt, 'i', $oid);
    mysqli_stmt_execute($lineStmt);
    $lineResult = mysqli_stmt_get_result($lineStmt);
    $items = [];
    $subtotal = 0.0;
    while ($row = mysqli_fetch_assoc($lineResult)) {
        $lineAmount = (float) $row['fprice'] * (int) $row['oqty'];
        $subtotal += $lineAmount;
        $fid = (int) $row['fid'];
        $items[] = [
            'fid' => $fid,
            'code' => formatFurnitureCode($fid),
            'fname' => $row['fname'],
            'fimage' => furnitureImagePath($fid, $row['fimage'] ?? null),
            'oqty' => (int) $row['oqty'],
            'fprice' => (float) $row['fprice'],
            'lineAmount' => $lineAmount,
        ];
    }
    mysqli_stmt_close($lineStmt);

    $deliveryOption = $order['odeliveryoption'] ?? 'free';
    $paymentMethod = $order['opaymentmethod'] ?? 'bank';
    $deliveryFee = calcDeliveryFee($deliveryOption);
    $paymentFee = calcPaymentFee($paymentMethod, $subtotal);
    $statusCode = (int) $order['ostatus'];
    $deliveryDisplay = getOrderDeliveryDisplay(
        $statusCode,
        $order['oexpecteddeliverydate'] ?? null,
        $order['odeliverydate'] ?? null
    );

    return [
        'oid' => (int) $order['oid'],
        'orderCode' => formatOrderCode((int) $order['oid']),
        'orderDate' => date('Y-m-d', strtotime($order['odate'])),
        'customerCode' => formatCustomerCode((int) $order['cid']),
        'customerName' => formatCustomerContactName(
            $order['cfirstname'] ?? null,
            $order['clastname'] ?? null,
            $order['cname'] ?? null
        ),
        'email' => $order['cemail'] ?? '',
        'phone' => $order['ctel'] ?? '',
        'deliveryAddress' => $order['odeliveraddress'],
        'deliveryOption' => $deliveryOption,
        'deliveryType' => formatDeliveryOptionLabel($deliveryOption),
        'paymentMethod' => $paymentMethod,
        'status' => orderStatusLabel($statusCode),
        'statusCode' => $statusCode,
        'deliveryDateLabel' => $deliveryDisplay['deliveryDateLabel'],
        'deliveryDateValue' => $deliveryDisplay['deliveryDateValue'],
        'items' => $items,
        'subtotal' => $subtotal,
        'deliveryFee' => $deliveryFee,
        'paymentFee' => $paymentFee,
        'total' => (float) $order['ototalamount'],
    ];
}

function updateMaterialMetadata(mysqli $conn, int $mid, string $name, string $unit): bool
{
    $name = trim($name);
    $unit = trim($unit);
    if ($mid <= 0 || $name === '' || $unit === '') {
        return false;
    }
    $stmt = mysqli_prepare($conn, "UPDATE Materials SET mname = ?, munit = ? WHERE mid = ?");
    mysqli_stmt_bind_param($stmt, 'ssi', $name, $unit, $mid);
    $ok = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) >= 0;
    mysqli_stmt_close($stmt);
    return $ok;
}

function fetchSalesReportSummary(mysqli $conn, string $fromDate, string $toDate): array
{
    $reportRows = [];
    $salesByFurniture = [];
    $statusCounts = ['Open' => 0, 'Approved' => 0, 'Rejected' => 0, 'Delivered' => 0, 'Cancelled' => 0];
    $itemsSold = 0;
    $orderIds = [];
    $orderStatusByOid = [];

    $lineSql = "SELECT o.oid, ofu.oqty, f.fid, f.fname, f.fprice, f.fimage, o.ostatus
        FROM Orders o
        INNER JOIN OrderFurnitures ofu ON o.oid = ofu.oid
        INNER JOIN Furnitures f ON ofu.fid = f.fid
        WHERE DATE(o.odate) BETWEEN ? AND ?
        ORDER BY o.oid DESC";
    $lineStmt = mysqli_prepare($conn, $lineSql);
    mysqli_stmt_bind_param($lineStmt, 'ss', $fromDate, $toDate);
    mysqli_stmt_execute($lineStmt);
    $lineResult = mysqli_stmt_get_result($lineStmt);

    while ($row = mysqli_fetch_assoc($lineResult)) {
        $fid = (int) $row['fid'];
        $oid = (int) $row['oid'];
        $oqty = (int) $row['oqty'];
        $sales = (float) $row['fprice'] * $oqty;
        $orderStatusByOid[$oid] = orderStatusLabel((int) $row['ostatus']);
        $reportRows[] = [
            'oid' => $oid,
            'fname' => $row['fname'],
            'image' => furnitureImagePath($fid, $row['fimage']),
            'oqty' => $oqty,
            'sales' => $sales,
        ];
        $itemsSold += $oqty;
        $orderIds[$oid] = true;
        if (!isset($salesByFurniture[$row['fname']])) {
            $salesByFurniture[$row['fname']] = 0;
        }
        $salesByFurniture[$row['fname']] += $sales;
    }
    mysqli_stmt_close($lineStmt);

    foreach ($orderStatusByOid as $status) {
        if (isset($statusCounts[$status])) {
            $statusCounts[$status]++;
        }
    }

    $productSubtotal = 0.0;
    $deliveryFees = 0.0;
    $paymentFees = 0.0;
    $grandTotal = 0.0;
    $orderSummaries = [];

    $orderSql = "SELECT o.oid, o.ototalamount, o.odeliveryoption, o.opaymentmethod,
                        COALESCE(SUM(f.fprice * ofu.oqty), 0) AS lineSubtotal
                 FROM Orders o
                 LEFT JOIN OrderFurnitures ofu ON o.oid = ofu.oid
                 LEFT JOIN Furnitures f ON ofu.fid = f.fid
                 WHERE DATE(o.odate) BETWEEN ? AND ? AND o.ostatus <> 3
                 GROUP BY o.oid, o.ototalamount, o.odeliveryoption, o.opaymentmethod
                 ORDER BY o.oid DESC";
    $orderStmt = mysqli_prepare($conn, $orderSql);
    mysqli_stmt_bind_param($orderStmt, 'ss', $fromDate, $toDate);
    mysqli_stmt_execute($orderStmt);
    $orderResult = mysqli_stmt_get_result($orderStmt);

    while ($row = mysqli_fetch_assoc($orderResult)) {
        $lineSubtotal = (float) $row['lineSubtotal'];
        $deliveryFee = (float) calcDeliveryFee($row['odeliveryoption'] ?? 'free');
        $paymentFee = (float) calcPaymentFee($row['opaymentmethod'] ?? 'bank', $lineSubtotal);
        $orderTotal = (float) $row['ototalamount'];

        $productSubtotal += $lineSubtotal;
        $deliveryFees += $deliveryFee;
        $paymentFees += $paymentFee;
        $grandTotal += $orderTotal;

        $orderSummaries[] = [
            'oid' => (int) $row['oid'],
            'lineSubtotal' => $lineSubtotal,
            'deliveryFee' => $deliveryFee,
            'paymentFee' => $paymentFee,
            'orderTotal' => $orderTotal,
        ];
    }
    mysqli_stmt_close($orderStmt);

    $custStmt = mysqli_prepare($conn, "SELECT COUNT(DISTINCT cid) AS cnt FROM Orders WHERE DATE(odate) BETWEEN ? AND ?");
    mysqli_stmt_bind_param($custStmt, 'ss', $fromDate, $toDate);
    mysqli_stmt_execute($custStmt);
    $uniqueCustomers = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($custStmt))['cnt'];
    mysqli_stmt_close($custStmt);

    $chartSales = [];
    foreach ($salesByFurniture as $name => $sales) {
        $chartSales[] = ['name' => $name, 'sales' => $sales];
    }

    return [
        'reportRows' => $reportRows,
        'salesByFurniture' => $salesByFurniture,
        'chartSales' => $chartSales,
        'statusCounts' => $statusCounts,
        'orderCount' => count($orderIds),
        'itemsSold' => $itemsSold,
        'uniqueCustomers' => $uniqueCustomers,
        'productSubtotal' => $productSubtotal,
        'deliveryFees' => $deliveryFees,
        'paymentFees' => $paymentFees,
        'grandTotal' => $grandTotal,
        'orderSummaries' => $orderSummaries,
    ];
}
