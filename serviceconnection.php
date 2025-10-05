<?php
// Database Configuration
$host = "localhost";      // MySQL server host (usually 'localhost')
$username = "root";       // MySQL username (default is 'root')
$password = "";           // MySQL password (default is empty)
$database = "services";    // Your database name

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Optional: Set charset to UTF-8 (recommended)
mysqli_set_charset($conn, "utf8");

// Uncomment for debugging (only in development)
// echo "Connected successfully!";
?>