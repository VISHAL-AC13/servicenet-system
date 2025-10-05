<?php
include 'serviceconnection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = $_POST['booking_id'];
    $status = $_POST['status'];

    // Step 1: Get current consumer_response (for safety)
    $checkSql = "SELECT consumer_response FROM bookings WHERE id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $booking_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $row = $result->fetch_assoc();
    $consumer_response = $row['consumer_response'];

    // Step 2: Block accepting if consumer rejected alternate time
    if ($status === 'accepted' && $consumer_response === 'rejected') {
        echo "Cannot accept this booking. The consumer has already rejected the suggested alternate time.";
        exit;
    }

    // Step 3: If suggesting alternate time while accepting
    if ($status === 'rejected' && !empty($_POST['alternate_time'])) {
        $alternate_time = $_POST['alternate_time'];
        $sql = "UPDATE bookings 
                SET status = ?, alternate_time = ?, consumer_response = 'pending' 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $status, $alternate_time, $booking_id);
    } else {
        // Step 4: Just update status
        $sql = "UPDATE bookings SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $booking_id);
    }

    if ($stmt->execute()) {
        header("Location: provider.php");
        exit;
    } else {
        echo "Error updating booking.";
    }
}
?>
