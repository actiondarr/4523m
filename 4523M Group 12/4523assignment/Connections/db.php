<?php
/**
 * Shared database connection — ITP4523M assignment required parameters.
 */
$hostname = "127.0.0.1";
$database = "projectDB";
$username = "root";
$password = "";

$conn = mysqli_connect($hostname, $username, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
mysqli_query($conn, "SET time_zone = '+08:00'");
