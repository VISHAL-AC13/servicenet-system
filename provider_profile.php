<?php
session_start();
$provider_id = $_SESSION['user_id'];
include 'serviceconnection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lat = $_POST['latitude'];
    $lng = $_POST['longitude'];
    $radius = $_POST['radius'];

    $stmt = $conn->prepare("UPDATE users SET latitude = ?, longitude = ?, service_area_radius_km = ? WHERE id = ?");
    $stmt->bind_param("ddii", $lat, $lng, $radius, $provider_id);
    $stmt->execute();
    echo "Service area updated successfully!";
}
?>

<form method="post">
    <label>Set Your Work Location (Click on Map):</label><br>
    <input type="text" name="latitude" id="latitude" required><br>
    <input type="text" name="longitude" id="longitude" required><br>
    <label>Service Radius (km):</label>
    <input type="number" name="radius" value="10" min="1"><br><br>
    <button type="submit">Save Location</button>
</form>

<!-- Include a Map to Select Location -->
<div id="map" style="height: 300px;"></div>
<script>
function initMap() {
    const map = L.map('map').setView([12.9716, 77.5946], 12); // Default center
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

    let marker;

    map.on('click', function(e) {
        const lat = e.latlng.lat;
        const lng = e.latlng.lng;

        document.getElementById('latitude').value = lat;
        document.getElementById('longitude').value = lng;

        if (marker) map.removeLayer(marker);
        marker = L.marker([lat, lng]).addTo(map);
    });
}

window.onload = initMap;
</script>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
