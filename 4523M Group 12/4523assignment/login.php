<?php

require_once __DIR__ . '/includes/auth.php';

require_once __DIR__ . '/Connections/db.php';

require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['pending_fid'], $_GET['pending_qty'])) {
        storePendingCartAdd((int) $_GET['pending_fid'], max(1, (int) $_GET['pending_qty']));
    }
    if (isset($_GET['redirect'])) {
        $safe = sanitizeLoginRedirect($_GET['redirect']);
        if ($safe) {
            $_SESSION['redirect_after_login'] = $safe;
        }
    }
}

$error = '';

$role = ($_GET['role'] ?? '') === 'staff' ? 'staff' : 'customer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $role = $_POST['role'] ?? 'customer';

    $username = trim($_POST['username'] ?? '');

    $password = trim($_POST['password'] ?? '');



    if ($role === 'staff') {

        $stmt = mysqli_prepare($conn, "SELECT sid, sname, srole, spassword FROM Staffs WHERE sname = ? LIMIT 1");

        mysqli_stmt_bind_param($stmt, 's', $username);

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {

            if (verifyPassword($password, $row['spassword'])) {

                if (passwordNeedsRehash($row['spassword'])) {

                    $newHash = hashPassword($password);

                    $rehash = mysqli_prepare($conn, "UPDATE Staffs SET spassword = ? WHERE sid = ?");

                    $sid = (int) $row['sid'];

                    mysqli_stmt_bind_param($rehash, 'si', $newHash, $sid);

                    mysqli_stmt_execute($rehash);

                    mysqli_stmt_close($rehash);

                }

                $_SESSION['user'] = [

                    'role' => 'staff',

                    'sid' => (int) $row['sid'],

                    'username' => $row['sname'],

                    'display' => 'STAFF-' . str_pad($row['sid'], 3, '0', STR_PAD_LEFT),

                ];

                $redirect = $_SESSION['redirect_after_login'] ?? 'staff_index.php';

                unset($_SESSION['redirect_after_login']);

                header('Location: ' . $redirect);

                exit;

            }

        }

        mysqli_stmt_close($stmt);

    } else {

        $stmt = mysqli_prepare($conn, "SELECT cid, cname, cpassword FROM Customers WHERE cname = ? LIMIT 1");

        mysqli_stmt_bind_param($stmt, 's', $username);

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {

            if (verifyPassword($password, $row['cpassword'])) {

                if (passwordNeedsRehash($row['cpassword'])) {

                    $newHash = hashPassword($password);

                    $rehash = mysqli_prepare($conn, "UPDATE Customers SET cpassword = ? WHERE cid = ?");

                    $cid = (int) $row['cid'];

                    mysqli_stmt_bind_param($rehash, 'si', $newHash, $cid);

                    mysqli_stmt_execute($rehash);

                    mysqli_stmt_close($rehash);

                }

                $_SESSION['user'] = [

                    'role' => 'customer',

                    'cid' => (int) $row['cid'],

                    'username' => $row['cname'],

                    'display' => formatCustomerCode((int) $row['cid']),

                ];

                initCart();

                $pendingResult = applyPendingCartAdd($conn);

                $redirect = $_SESSION['redirect_after_login'] ?? null;
                unset($_SESSION['redirect_after_login']);

                if ($pendingResult['applied'] && $pendingResult['success']) {
                    $redirect = $redirect ?? 'customer_order_list.php';
                    $redirect .= (str_contains($redirect, '?') ? '&' : '?') . 'cart_added=1';
                } elseif ($pendingResult['applied'] && !$pendingResult['success']) {
                    $redirect = $redirect ?? 'customer_order_list.php';
                    $redirect .= (str_contains($redirect, '?') ? '&' : '?') . 'error=stock';
                } else {
                    $redirect = $redirect ?? 'customer_product_list.php';
                }

                header('Location: ' . $redirect);

                exit;

            }

        }

        mysqli_stmt_close($stmt);

    }

    $error = 'Invalid username or password. Please try again.';

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Premium Living - Login</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>

        .bg-pl-yellow { background-color: #ffcc29; }

        .bg-pl-yellow:hover { background-color: #f0c025; }

        .pl-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.75rem; padding: 0.95rem; font-size: 0.95rem; outline: none; transition: all 0.2s; }

        .pl-input:focus { border-color: #ffcc29; box-shadow: 0 0 0 3px rgba(255, 204, 41, 0.2); }

    </style>

</head>

<body class="bg-gray-50 text-gray-800 font-sans antialiased min-h-screen flex flex-col">



    <header class="bg-white border-b border-gray-100 shadow-sm">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">

            <div class="text-3xl font-bold tracking-tighter text-yellow-500 flex items-center gap-2">

                <i class="fa-solid fa-couch"></i> Premium Living.

            </div>

            <a href="index.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-gray-200 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition">

                <i class="fa-solid fa-arrow-left"></i> Back

            </a>

        </div>

    </header>



    <main class="flex-grow flex items-center justify-center p-6">

        <div class="max-w-3xl w-full bg-white rounded-3xl shadow-xl border border-gray-100 overflow-hidden">

            <div class="bg-gradient-to-r from-yellow-100 to-yellow-50 px-8 py-10 text-center">

                <div class="text-sm uppercase tracking-[0.35em] text-gray-500 mb-4">Secure Access</div>

                <h1 class="text-4xl font-black text-gray-900 mb-2">Login to Premium Living</h1>

                <p class="text-gray-500 max-w-2xl mx-auto">Select your role and sign in to continue to the customer or staff portal.</p>

            </div>



            <div class="px-8 py-10">

                <form method="POST" action="login.php" class="space-y-6">

                    <div>

                        <label for="role" class="block text-sm font-semibold text-gray-700 mb-2">Role</label>

                        <select id="role" name="role" class="pl-input" required>

                            <option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customer</option>

                            <option value="staff" <?= $role === 'staff' ? 'selected' : '' ?>>Staff</option>

                        </select>

                    </div>

                    <div>

                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">Username</label>

                        <input type="text" id="username" name="username" placeholder="Enter username" class="pl-input" required

                               value="<?= h($role === 'staff' ? 'Admin' : 'taiman') ?>">

                    </div>

                    <div>

                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">Password</label>

                        <input type="password" id="password" name="password" placeholder="Enter password" class="pl-input" required>

                    </div>



                    <?php if ($error): ?>

                    <div class="text-red-600 text-sm font-medium"><?= h($error) ?></div>

                    <?php endif; ?>



                    <button type="submit" class="w-full bg-pl-yellow text-gray-900 font-bold py-4 rounded-2xl shadow-sm hover:shadow-md transition-all flex items-center justify-center gap-2">

                        <i class="fa-solid fa-right-to-bracket"></i> Sign In

                    </button>

                </form>



                <div class="mt-8 text-sm text-gray-500 space-y-3">

                    <p><span class="font-semibold">Sample credentials:</span></p>

                    <p><strong>Customer:</strong> taiman / cust123</p>

                    <p><strong>Staff:</strong> Admin / admin</p>

                    <p class="pt-2"><a href="register.php" class="text-yellow-600 hover:text-yellow-700 font-semibold">Don't have an account? Register here</a></p>

                </div>

            </div>

        </div>

    </main>



    <footer class="py-6 text-center text-xs text-gray-400 border-t border-gray-100">

        &copy; 2026 Premium Living Furniture | ITP4523M Project

    </footer>

</body>

</html>

