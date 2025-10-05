<?php
include 'serviceconnection.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['booking_id'];
    $sql = "UPDATE bookings SET provider_completed = 1 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header('Location: provider.php');
}
?>
