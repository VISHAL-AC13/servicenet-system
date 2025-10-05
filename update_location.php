<?php
session_start();
include 'serviceconnection.php';

if (!isset($_SESSION['user_id'])) {
    exit("Unauthorized");
}

$latitude = $_POST['latitude'];
$longitude = $_POST['longitude'];
$user_id = $_SESSION['user_id'];

$sql = "UPDATE users SET latitude = ?, longitude = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ddi", $latitude, $longitude, $user_id);
$stmt->execute();

header("Location: consumer.php");
exit;
