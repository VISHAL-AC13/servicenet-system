<?php
include 'serviceconnection.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $consumer_id = $_SESSION['user_id'];

    // Mark consumer confirmed
    $stmt = $conn->prepare("UPDATE bookings SET consumer_confirmed = 1 WHERE id = ? AND consumer_id = ?");
    $stmt->bind_param("ii", $booking_id, $consumer_id);
    $stmt->execute();

    // Check if provider has already confirmed
    $check = $conn->prepare("SELECT provider_confirmed FROM bookings WHERE id = ?");
    $check->bind_param("i", $booking_id);
    $check->execute();
    $check->bind_result($provider_confirmed);
    $check->fetch();
    $check->close();

    if ($provider_confirmed) {
        // If both confirmed, mark as fully complete (optional: trigger payment release)
        $update = $conn->prepare("UPDATE bookings SET status = 'fully_completed' WHERE id = ?");
        $update->bind_param("i", $booking_id);
        $update->execute();
    }

    header("Location: consumer_dashboard.php");
    exit();
}
?>
