<?php
include 'serviceconnection.php';

$consumer_lat = $_GET['lat'];
$consumer_lng = $_GET['lng'];
$radius = 10; // in km

$sql = "
    SELECT id, name, latitude, longitude, service_type,
           (6371 * acos(cos(radians(?)) * cos(radians(latitude)) *
           cos(radians(longitude) - radians(?)) +
           sin(radians(?)) * sin(radians(latitude)))) AS distance
    FROM users
    WHERE role = 'provider'
    HAVING distance < ?
    ORDER BY distance
    LIMIT 20
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("dddd", $consumer_lat, $consumer_lng, $consumer_lat, $radius);
$stmt->execute();
$result = $stmt->get_result();

$providers = [];
while ($row = $result->fetch_assoc()) {
    $providers[] = $row;
}
echo json_encode($providers);
