<?php
include 'serviceconnection.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['booking_id'];
    $cost = $_POST['estimated_cost'];
    $sql = "UPDATE bookings SET estimated_cost = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("di", $cost, $id);
    $stmt->execute();
    header('Location: provider.php');
}
?>
