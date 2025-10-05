<?php
include 'serviceconnection.php';

$booking_id = $_POST['booking_id'];
$response = $_POST['response'];

if ($response === 'accepted') {
    $sql = "UPDATE bookings 
            SET scheduled_time = alternate_time, alternate_time = NULL, consumer_response = 'accepted', status = 'accepted'
            WHERE id = ?";
} else {
    $sql = "UPDATE bookings 
            SET alternate_time = NULL, consumer_response = 'rejected'
            WHERE id = ?";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $booking_id);

if ($stmt->execute()) {
     header("Location: consumer.php");
    echo "Your response has been recorded.";
} else {
    echo "Something went wrong.";
}
?>
<a href="consumer.php">Back to Dashboard</a>
