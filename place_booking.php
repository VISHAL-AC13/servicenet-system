<?php
include 'serviceconnection.php';

$service_type   = $_POST['service_type'];
$description    = $_POST['description'];
$urgency        = $_POST['urgency'];
$scheduled_time = $_POST['scheduled_time'];
$consumer_id    = $_POST['consumer_id'];
$provider_id    = $_POST['provider_id']; // ✅ Get provider ID from form
$address        = $_POST['address'];

if ($urgency == 'urgent') {
    // Set current datetime for urgent bookings
    $scheduled_time = date('Y-m-d H:i:s');
}

$sql = "INSERT INTO bookings (provider_id, consumer_id, service_type, description, urgency, scheduled_time, address, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iisssss", $provider_id, $consumer_id, $service_type, $description, $urgency, $scheduled_time, $address);

if ($stmt->execute()) {
    // Booking placed
    header("Location: consumer.php");
    exit();
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
