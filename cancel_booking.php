<?php
include 'serviceconnection.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $consumer_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("UPDATE bookings SET consumer_cancelled = 1, status = 'cancelled' WHERE id = ? AND consumer_id = ?");
    $stmt->bind_param("ii", $booking_id, $consumer_id);
    $stmt->execute();

    header("Location: consumer.php");
    exit();
}
?>
