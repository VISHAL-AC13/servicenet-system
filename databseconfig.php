<?php
// serviceconnection.php
$host = "localhost";
$username = "root";
$password = "";
$database = "services";

$conn = new mysqli($host, $username, $password);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $database";
$conn->query($sql);
$conn->select_db($database);

// Create users table
$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('consumer', 'provider') NOT NULL,
    address TEXT,
    latitude DOUBLE,
    longitude DOUBLE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql_users);

// Create bookings table
$sql_bookings = "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    consumer_id INT NOT NULL,
    provider_id INT NOT NULL,
    service_type VARCHAR(50) NOT NULL,
    description TEXT,
    address TEXT,
    scheduled_time DATETIME,
    status ENUM('pending', 'accepted', 'rejected', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consumer_id) REFERENCES users(id),
    FOREIGN KEY (provider_id) REFERENCES users(id)
)";
$conn->query($sql_bookings);

// Create reviews table
$sql_reviews = "CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    rating INT CHECK(rating BETWEEN 1 AND 5),
    review TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
)";
$conn->query($sql_reviews);

// Create provider documents table
$sql_documents = "CREATE TABLE IF NOT EXISTS provider_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    provider_id INT NOT NULL,
    document_type VARCHAR(50),
    document_url VARCHAR(255),
    verified BOOLEAN DEFAULT 0,
    FOREIGN KEY (provider_id) REFERENCES users(id)
)";
$conn->query($sql_documents);

echo "Database and tables created successfully.";
?>
 