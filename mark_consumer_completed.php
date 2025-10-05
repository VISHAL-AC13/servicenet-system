<?php
include 'serviceconnection.php';
session_start();

if (!isset($_SESSION['user_id']) ) {
    header("Location: consumer_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $consumer_id = $_SESSION['user_id'];

    // Validate booking: belongs to consumer, provider has marked completed, and is paid
    $stmt = $conn->prepare("SELECT * FROM bookings 
                            WHERE id = ? AND consumer_id = ? AND provider_completed = 1 AND paid = 1");
    $stmt->bind_param("ii", $booking_id, $consumer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        // Mark consumer_completed = 1
        $update = $conn->prepare("UPDATE bookings SET consumer_completed = 1 WHERE id = ?");
        $update->bind_param("i", $booking_id);
        $update->execute();

        // Optional: success message
        $_SESSION['success'] = "Service marked as completed. Payment will be released to the provider.";

    } else {
        $_SESSION['error'] = "Invalid request. Ensure payment is made and provider has completed the service.";
    }

    header("Location: consumer.php");
    exit();
} else {
    $_SESSION['error'] = "Invalid request.";
    header("Location: consumer.php");
    exit();
}
?>
