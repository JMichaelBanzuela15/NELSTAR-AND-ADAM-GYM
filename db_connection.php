<?php
// Prevent direct access to this file
if (!defined('ALLOW_ACCESS')) {
    header("HTTP/1.0 403 Forbidden");
    exit;
}

// Database configuration
$db_host = 'localhost';
$db_user = 'root';  // Your MySQL username
$db_pass = '';      // Your MySQL password
$db_name = 'user_auth'; // Changed to your existing database name

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'error' => 'Connection failed: ' . $conn->connect_error
    ]));
}

// Set the charset to utf8mb4
$conn->set_charset("utf8mb4");
?>