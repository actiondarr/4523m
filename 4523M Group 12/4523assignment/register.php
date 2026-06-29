<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/Connections/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName = trim($_POST['lastName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $block = trim($_POST['block'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    $validationError = validateRegisterInput([
        'firstName' => $firstName,
        'lastName' => $lastName,
        'email' => $email,
        'phone' => $phone,
        'block' => $block,
        'district' => $district,
        'username' => $username,
        'password' => $password,
        'confirmPassword' => $confirmPassword,
    ]);
    if ($validationError) {
        $error = $validationError;
    } else {
        $check = mysqli_prepare($conn, "SELECT cid FROM Customers WHERE cname = ? LIMIT 1");
        mysqli_stmt_bind_param($check, 's', $username);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        if (mysqli_stmt_num_rows($check) > 0) {
            $error = 'Username already exists. Please choose a different one.';
        } else {
            $ctel = $phone;
            $caddr = trim($block . ', ' . $district);
            $company = null;
            $hashedPassword = hashPassword($password);
            $stmt = mysqli_prepare($conn,
                "INSERT INTO Customers (cname, cpassword, cfirstname, clastname, cemail, ctel, caddr, company) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssssssss', $username, $hashedPassword, $firstName, $lastName, $email, $ctel, $caddr, $company);
            if (mysqli_stmt_execute($stmt)) {
                $cid = mysqli_insert_id($conn);
                $_SESSION['user'] = [
                    'role' => 'customer',
                    'cid' => (int) $cid,
                    'username' => $username,
                    'display' => formatCustomerCode((int) $cid),
                ];
                initCart();
                header('Location: customer_product_list.php');
                exit;
            }
            $error = 'Registration failed. Please try again.';
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($check);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Living - Register</title>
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
            <a href="login.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-gray-200 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition">
                <i class="fa-solid fa-arrow-left"></i> Back to Login
            </a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-6">
        <div class="max-w-3xl w-full bg-white rounded-3xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-yellow-100 to-yellow-50 px-8 py-10 text-center">
                <div class="text-sm uppercase tracking-[0.35em] text-gray-500 mb-4">Join Us</div>
                <h1 class="text-4xl font-black text-gray-900 mb-2">Create Your Account</h1>
                <p class="text-gray-500 max-w-2xl mx-auto">Register as a customer to start shopping for premium furniture.</p>
            </div>

            <div class="px-8 py-10">
                <form method="POST" action="register.php" id="registerForm" class="space-y-6">
                    <div>
                        <label for="role" class="block text-sm font-semibold text-gray-700 mb-2">Account Type</label>
                        <select id="role" class="pl-input" disabled>
                            <option value="customer">Customer</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="firstName" class="block text-sm font-semibold text-gray-700 mb-2">First Name</label>
                            <input type="text" id="firstName" name="firstName" placeholder="Enter first name" class="pl-input" required>
                        </div>
                        <div>
                            <label for="lastName" class="block text-sm font-semibold text-gray-700 mb-2">Last Name</label>
                            <input type="text" id="lastName" name="lastName" placeholder="Enter last name" class="pl-input" required>
                        </div>
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="Enter email address" class="pl-input" required>
                    </div>
                    <div class="border-t border-gray-100 pt-6">
                        <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-truck text-yellow-500"></i> Shipping Information
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="phone" class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label>
                                <input type="tel" id="phone" name="phone" placeholder="e.g. 91234567" class="pl-input" required>
                            </div>
                            <div class="hidden md:block"></div>
                            <div>
                                <label for="block" class="block text-sm font-semibold text-gray-700 mb-2">Block / Floor / Flat</label>
                                <input type="text" id="block" name="block" placeholder="e.g. Flat A, 12/F" class="pl-input" required>
                            </div>
                            <div>
                                <label for="district" class="block text-sm font-semibold text-gray-700 mb-2">District / Street / Building</label>
                                <input type="text" id="district" name="district" placeholder="e.g. Mong Kok, Kowloon" class="pl-input" required>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
                        <input type="text" id="username" name="username" placeholder="Choose a username" class="pl-input" required>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
                        <input type="password" id="password" name="password" placeholder="Create a password" class="pl-input" required>
                    </div>
                    <div>
                        <label for="confirmPassword" class="block text-sm font-semibold text-gray-700 mb-2">Confirm Password</label>
                        <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm your password" class="pl-input" required>
                    </div>

                    <?php if ($error): ?>
                    <div class="text-red-600 text-sm font-medium"><?= h($error) ?></div>
                    <?php endif; ?>

                    <button type="submit" class="w-full bg-pl-yellow text-gray-900 font-bold py-4 rounded-2xl shadow-sm hover:shadow-md transition-all flex items-center justify-center gap-2">
                        <i class="fa-solid fa-user-plus"></i> Create Account
                    </button>
                </form>

                <div class="mt-8 text-sm text-gray-500 text-center">
                    <p>Already have an account? <a href="login.php" class="text-yellow-600 hover:text-yellow-700 font-semibold">Sign in here</a></p>
                </div>
            </div>
        </div>
    </main>

    <footer class="py-6 text-center text-xs text-gray-400 border-t border-gray-100">
        &copy; 2026 Premium Living Furniture | ITP4523M Project
    </footer>
    <script src="main.js"></script>
    <script>
        document.getElementById('registerForm').addEventListener('submit', function (e) {
            const form = this;
            form.querySelectorAll('.field-error').forEach(el => el.remove());
            form.querySelectorAll('.border-red-400').forEach(el => el.classList.remove('border-red-400'));

            let valid = true;
            const email = form.querySelector('#email');
            if (!PLValidation.validateRequired(email.value)) {
                PLValidation.showFieldError(email, 'Email is required.');
                valid = false;
            } else if (!PLValidation.isValidEmail(email.value)) {
                PLValidation.showFieldError(email, 'Please enter a valid email address.');
                valid = false;
            }

            const phone = form.querySelector('#phone');
            if (!PLValidation.validateRequired(phone.value)) {
                PLValidation.showFieldError(phone, 'Phone number is required.');
                valid = false;
            } else if (!PLValidation.isValidHKPhone(phone.value)) {
                PLValidation.showFieldError(phone, 'Phone must be 8 digits (HK).');
                valid = false;
            }

            ['firstName', 'lastName', 'block', 'district', 'username'].forEach(id => {
                const input = form.querySelector('#' + id);
                if (input && !PLValidation.validateRequired(input.value)) {
                    PLValidation.showFieldError(input, 'This field is required.');
                    valid = false;
                }
            });

            const password = form.querySelector('#password');
            const confirmPassword = form.querySelector('#confirmPassword');
            if (password.value.length < PLValidation.minPasswordLength) {
                PLValidation.showFieldError(password, 'Password must be at least ' + PLValidation.minPasswordLength + ' characters.');
                valid = false;
            } else if (password.value !== confirmPassword.value) {
                PLValidation.showFieldError(confirmPassword, 'Passwords do not match.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    </script>
</body>
</html>
