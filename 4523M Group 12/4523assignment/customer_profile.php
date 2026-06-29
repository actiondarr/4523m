<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

requireCustomerLogin();
$cid = (int) $_SESSION['user']['cid'];
$saved = false;
$error = '';

$stmt = mysqli_prepare($conn, "SELECT cid, cname, ctel, caddr FROM Customers WHERE cid = ?");
mysqli_stmt_bind_param($stmt, 'i', $cid);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ctel = trim($_POST['contact'] ?? '');
    $caddr = trim($_POST['address'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $validationError = validateProfileInput([
        'contact' => $ctel,
        'address' => $caddr,
        'password' => $password,
    ]);
    if ($validationError) {
        $error = $validationError;
    } else {
    if ($password !== '') {
        $hashedPassword = hashPassword($password);
        $upd = mysqli_prepare($conn, "UPDATE Customers SET ctel = ?, caddr = ?, cpassword = ? WHERE cid = ?");
        mysqli_stmt_bind_param($upd, 'sssi', $ctel, $caddr, $hashedPassword, $cid);
    } else {
        $upd = mysqli_prepare($conn, "UPDATE Customers SET ctel = ?, caddr = ? WHERE cid = ?");
        mysqli_stmt_bind_param($upd, 'ssi', $ctel, $caddr, $cid);
    }
    if (mysqli_stmt_execute($upd)) {
        $saved = true;
        $customer['ctel'] = $ctel;
        $customer['caddr'] = $caddr;
    }
    mysqli_stmt_close($upd);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - My Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .pl-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.85rem; font-size: 0.875rem; outline: none; }
        .pl-input:focus { border-color: #ffcc29; box-shadow: 0 0 0 3px rgba(255, 204, 41, 0.2); }
        .bg-pl-yellow { background-color: #ffcc29; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased min-h-screen flex flex-col">
    <header class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-10">
                <div class="text-2xl font-bold text-yellow-500"><i class="fa-solid fa-couch mr-1"></i>Premium Living.</div>
                <nav class="hidden md:flex gap-6 text-sm font-medium text-gray-500">
                    <a href="customer_product_list.php" class="hover:text-gray-900">Products</a>
                    <a href="about_us.php" class="hover:text-gray-900">About Us</a>
                    <a href="customer_order_list.php" class="hover:text-gray-900">My Orders</a>
                    <a href="customer_profile.php" class="text-gray-900 font-semibold border-b-2 border-gray-900 pb-1">Profile</a>
                </nav>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-sm">Hello, <?= h(formatCustomerCode($cid)) ?></span>
                <a href="logout.php" class="text-gray-500 hover:text-gray-900"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </div>
    </header>
    <main class="max-w-3xl mx-auto px-4 py-12 flex-grow w-full">
        <div class="mb-10 text-center">
            <h1 class="text-3xl font-bold text-gray-900">Account Settings</h1>
            <p class="text-sm text-gray-500 mt-2 uppercase tracking-widest">Update your personal information below.</p>
        </div>
        <?php if ($error): ?>
        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm"><?= h($error) ?></div>
        <?php endif; ?>
        <div class="bg-white rounded-2xl shadow-sm border overflow-hidden">
            <div class="h-24 bg-gradient-to-r from-yellow-100 to-yellow-50"></div>
            <div class="px-8 pb-10">
                <form method="POST" action="customer_profile.php" id="profileForm" class="space-y-6 pt-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b">
                        <div><label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Customer Code</label><p class="font-medium"><?= h(formatCustomerCode($cid)) ?></p></div>
                        <div><label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Username</label><p class="font-medium"><?= h($customer['cname']) ?></p></div>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                        <input type="password" id="password" name="password" placeholder="Leave blank to keep current" class="pl-input">
                    </div>
                    <div>
                        <label for="contact" class="block text-sm font-semibold text-gray-700 mb-2">Contact Number</label>
                        <div class="flex"><span class="inline-flex items-center px-4 border border-r-0 border-gray-300 bg-gray-50 text-sm rounded-l-lg">+852</span>
                        <input type="tel" id="contact" name="contact" value="<?= h($customer['ctel']) ?>" required class="pl-input rounded-l-none"></div>
                    </div>
                    <div>
                        <label for="address" class="block text-sm font-semibold text-gray-700 mb-2">Customer Address</label>
                        <textarea id="address" name="address" rows="3" required class="pl-input"><?= h($customer['caddr']) ?></textarea>
                    </div>
                    <button type="submit" class="w-full bg-pl-yellow text-gray-900 font-bold py-4 rounded-xl shadow-sm flex items-center justify-center gap-2"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                </form>
            </div>
        </div>
    </main>
    <div id="saveToast" class="<?= $saved ? '' : 'hidden' ?> fixed bottom-10 left-1/2 -translate-x-1/2 bg-gray-900 text-white px-6 py-3 rounded-full shadow-2xl flex items-center gap-3">
        <i class="fa-solid fa-circle-check text-green-400"></i>
        <span class="text-sm font-medium">Profile updated successfully!</span>
    </div>
    <?php if ($saved): ?><script>setTimeout(() => document.getElementById('saveToast').classList.add('hidden'), 3000);</script><?php endif; ?>
    <script src="main.js"></script>
    <script>
        document.getElementById('profileForm').addEventListener('submit', function (e) {
            const form = this;
            form.querySelectorAll('.field-error').forEach(el => el.remove());
            form.querySelectorAll('.border-red-400').forEach(el => el.classList.remove('border-red-400'));

            let valid = true;
            const contact = form.querySelector('#contact');
            if (!PLValidation.validateRequired(contact.value)) {
                PLValidation.showFieldError(contact, 'Contact number is required.');
                valid = false;
            } else if (!PLValidation.isValidHKPhone(contact.value)) {
                PLValidation.showFieldError(contact, 'Phone must be 8 digits (HK).');
                valid = false;
            }

            const address = form.querySelector('#address');
            if (!PLValidation.validateRequired(address.value)) {
                PLValidation.showFieldError(address, 'Address is required.');
                valid = false;
            }

            const password = form.querySelector('#password');
            if (password.value !== '' && password.value.length < PLValidation.minPasswordLength) {
                PLValidation.showFieldError(password, 'Password must be at least ' + PLValidation.minPasswordLength + ' characters.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    </script>
</body>
</html>
