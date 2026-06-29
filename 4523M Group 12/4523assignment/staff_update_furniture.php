<?php
require_once __DIR__ . '/includes/auth.php';
requireStaffLogin();
header('Location: staff_furniture_inventory.php');
exit;
