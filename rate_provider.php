<?php
session_start();
include 'serviceconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    echo "Unauthorized access.";
    exit;
}

$consumer_id = $_SESSION['user_id'];

// Validate POST data
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['provider_id'], $_POST['rating'])) {
    $provider_id = (int) $_POST['provider_id'];
    $rating = (int) $_POST['rating'];

    if ($rating < 1 || $rating > 5) {
        echo "Invalid rating value.";
        exit;
    }

    // Check if consumer has already rated this provider
    $check_sql = "SELECT id FROM provider_ratings WHERE consumer_id = ? AND provider_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $consumer_id, $provider_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Update existing rating
        $update_sql = "UPDATE provider_ratings SET rating = ? WHERE consumer_id = ? AND provider_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("iii", $rating, $consumer_id, $provider_id);
        $update_stmt->execute();
    } else {
        // Insert new rating
        $insert_sql = "INSERT INTO provider_ratings (consumer_id, provider_id, rating) VALUES (?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("iii", $consumer_id, $provider_id, $rating);
        $insert_stmt->execute();
    }

    // Recalculate and update provider's average rating
    $avg_sql = "SELECT AVG(rating) as avg_rating FROM provider_ratings WHERE provider_id = ?";
    $avg_stmt = $conn->prepare($avg_sql);
    $avg_stmt->bind_param("i", $provider_id);
    $avg_stmt->execute();
    $avg_result = $avg_stmt->get_result();
    $avg_row = $avg_result->fetch_assoc();
    $average_rating = round($avg_row['avg_rating'], 2);

    // Update provider table
    $update_provider = "UPDATE users SET rating = ? WHERE id = ?";
    $provider_stmt = $conn->prepare($update_provider);
    $provider_stmt->bind_param("di", $average_rating, $provider_id);
    $provider_stmt->execute();

    // Redirect back to consumer dashboard
    header("Location: consumer.php");
    exit;
} else {
    echo "Invalid request.";
    exit;
}
?>
