<?php
/**
 * Database Configuration File
 * Digital Knowledge Hub - XAMPP MySQL Connection
 */

// Database credentials (XAMPP default)
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'dkh_db');

// Try to establish database connection
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set character set to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// Function to close database connection
function closeConnection($conn) {
    mysqli_close($conn);
}
