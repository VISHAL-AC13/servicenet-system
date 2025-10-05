<?php
include 'serviceconnection.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: consumer_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $consumer_id = $_SESSION['user_id'];

    // Validate booking belongs to the consumer
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND consumer_id = ?");
    $stmt->bind_param("ii", $booking_id, $consumer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        // Mark as paid
        $update = $conn->prepare("UPDATE bookings SET paid = 1 WHERE id = ?");
        $update->bind_param("i", $booking_id);
        if ($update->execute()) {
            $_SESSION['success'] = "Payment successful!";
        } else {
            $_SESSION['error'] = "Failed to update payment.";
        }
    } else {
        $_SESSION['error'] = "Invalid booking.";
    }

    header("Location: consumer.php");
    exit();
} else {
    $_SESSION['error'] = "Invalid request.";
    header("Location: consumer.php");
    exit();
}
