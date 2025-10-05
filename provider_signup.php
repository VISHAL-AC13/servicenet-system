<?php
include 'serviceconnection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = $_POST['name'];
    $email    = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $lat      = $_POST['latitude'];
    $lng      = $_POST['longitude'];
    $skills   = $_POST['skills'];
    $phone    = $_POST['phone'];

    // Check for duplicate email
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo "<div class='alert error'>⚠️ This email is already registered.</div>";
        exit;
    }

    $profile_photo = null;
    $targetDir = "uploads/";
    
    // Ensure uploads/ folder exists
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $filename = uniqid() . "_" . basename($_FILES["profile_photo"]["name"]);
        $targetFile = $targetDir . $filename;

        if (move_uploaded_file($_FILES["profile_photo"]["tmp_name"], $targetFile)) {
            $profile_photo = $filename;
        }
    }
$sql = "INSERT INTO users (name, email, phone, password, user_type, latitude, longitude, profile_photo, skills)
        VALUES (?, ?, ?, ?, 'provider', ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssddss", $name, $email, $phone, $password, $lat, $lng, $profile_photo, $skills);


    if ($stmt->execute()) {
        echo "<div class='alert success'>✅ Signup successful! <a href='provider_login.php'>Login now</a></div>";
    } else {
        echo "<div class='alert error'>❌ Error: " . $stmt->error . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider Signup | ServiceConnect</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --primary: #4361ee;
        --primary-light: #3f37c9;
        --secondary: #3a0ca3;
        --success: #4cc9f0;
        --danger: #f72585;
        --warning: #f8961e;
        --info: #4895ef;
        --light: #f8f9fa;
        --dark: #212529;
        --gray: #6c757d;
        --white: #ffffff;
        --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        --transition: all 0.3s ease;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        color: var(--dark);
        line-height: 1.6;
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    .container {
        max-width: 800px;
        width: 100%;
    }

    .signup-card {
        background: var(--white);
        border-radius: 15px;
        padding: 30px;
        box-shadow: var(--shadow);
        transition: var(--transition);
        animation: fadeInUp 0.6s ease-out;
    }

    .signup-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }

    .signup-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .signup-header h2 {
        color: var(--primary);
        font-size: 28px;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .signup-header h2 i {
        margin-right: 10px;
    }

    .signup-header p {
        color: var(--gray);
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: var(--dark);
    }

    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-family: inherit;
        font-size: 16px;
        transition: var(--transition);
    }

    .form-control:focus {
        border-color: var(--primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
    }

    textarea.form-control {
        min-height: 100px;
        resize: vertical;
    }

    #map {
        height: 300px;
        width: 100%;
        margin-bottom: 15px;
        border-radius: 8px;
        box-shadow: var(--shadow);
        transition: var(--transition);
    }

    #map:hover {
        transform: translateY(-2px);
    }

    .location-status {
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 15px;
        font-size: 14px;
        display: flex;
        align-items: center;
    }

    .location-status i {
        margin-right: 10px;
    }

    .status-success {
        background-color: #d4edda;
        color: #155724;
    }

    .status-warning {
        background-color: #fff3cd;
        color: #856404;
    }

    .status-error {
        background-color: #f8d7da;
        color: #721c24;
    }

    .file-upload {
        position: relative;
        overflow: hidden;
        display: inline-block;
        width: 100%;
    }

    .file-upload-btn {
        border: 2px dashed #ccc;
        border-radius: 8px;
        padding: 30px;
        text-align: center;
        cursor: pointer;
        transition: var(--transition);
    }

    .file-upload-btn:hover {
        border-color: var(--primary);
        background-color: rgba(67, 97, 238, 0.05);
    }

    .file-upload-input {
        position: absolute;
        left: 0;
        top: 0;
        opacity: 0;
        width: 100%;
        height: 100%;
        cursor: pointer;
    }

    .btn {
        display: inline-block;
        padding: 12px 25px;
        background-color: var(--primary);
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-family: inherit;
        font-size: 16px;
        font-weight: 500;
        text-align: center;
        transition: var(--transition);
        width: 100%;
    }

    .btn:hover {
        background-color: var(--primary-light);
        transform: translateY(-2px);
    }

    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 8px;
        animation: fadeIn 0.5s ease-out;
    }

    .alert.success {
        background-color: #d4edda;
        color: #155724;
    }

    .alert.error {
        background-color: #f8d7da;
        color: #721c24;
    }

    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes fadeInUp {
        from { 
            opacity: 0;
            transform: translateY(20px);
        }
        to { 
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }

    .pulse {
        animation: pulse 2s infinite;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .signup-card {
            padding: 20px;
        }
        
        .signup-header h2 {
            font-size: 24px;
        }
    }
    </style>
</head>
<body>
    <div class="container">
        <div class="signup-card">
            <div class="signup-header">
                <h2><i class="fas fa-tools"></i> Provider Signup</h2>
                <p>Join our platform to offer your services to customers</p>
            </div>

            <form method="post" enctype="multipart/form-data" onsubmit="return validateLocation();">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="John Doe" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="john@example.com" required>
                </div>
                <div class="form-group">
    <label for="phone">Phone Number</label>
    <input type="tel" id="phone" name="phone" class="form-control" placeholder="e.g., 9876543210" required>
</div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label for="skills">Your Skills (comma-separated)</label>
                    <textarea id="skills" name="skills" class="form-control" placeholder="e.g., Wiring, Leak Repair, AC Installation" required></textarea>
                </div>

                <div class="form-group">
                    <label>Profile Photo</label>
                    <div class="file-upload">
                        <div class="file-upload-btn">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 24px; margin-bottom: 10px;"></i>
                            <p>Click to upload photo</p>
                            <p class="text-muted">JPEG, PNG (Max 2MB)</p>
                        </div>
                        <input type="file" id="profile_photo" name="profile_photo" class="file-upload-input" accept="image/*" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Your Service Location</label>
                    <div id="map"></div>
                    <div id="location-status" class="location-status status-warning">
                        <i class="fas fa-map-marker-alt pulse"></i>
                        <span>Getting your location...</span>
                    </div>
                    <input type="text" id="latitude" name="latitude" class="form-control" placeholder="Latitude" required>
                    <input type="text" id="longitude" name="longitude" class="form-control" placeholder="Longitude" required>
                </div>

                <button type="submit" class="btn">
                    <i class="fas fa-user-plus"></i> Sign Up
                </button>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    function validateLocation() {
        if (!document.getElementById('latitude').value) {
            alert('Please set your location by clicking on the map or allowing location access.');
            return false;
        }
        return true;
    }

    // Initialize map
    let map = L.map('map').setView([20.5937, 78.9629], 5); // India center
    let marker;

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: 'Map data © OpenStreetMap contributors'
    }).addTo(map);

    // Custom icon
    const providerIcon = L.icon({
        iconUrl: 'https://cdn0.iconfinder.com/data/icons/small-n-flat/24/678111-map-marker-512.png',
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -32]
    });

    // Set marker when user clicks
    map.on('click', function(e) {
        const { lat, lng } = e.latlng;
        if (marker) map.removeLayer(marker);
        marker = L.marker([lat, lng], {icon: providerIcon}).addTo(map);
        document.getElementById('latitude').value = lat.toFixed(6);
        document.getElementById('longitude').value = lng.toFixed(6);
        
        const status = document.getElementById('location-status');
        status.className = 'location-status status-success';
        status.innerHTML = '<i class="fas fa-check-circle"></i><span>Location set manually</span>';
    });

    // Try auto-location
    navigator.geolocation.getCurrentPosition(
        (position) => {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            map.setView([lat, lng], 13);
            marker = L.marker([lat, lng], {icon: providerIcon}).addTo(map);
            document.getElementById('latitude').value = lat.toFixed(6);
            document.getElementById('longitude').value = lng.toFixed(6);
            
            const status = document.getElementById('location-status');
            status.className = 'location-status status-success';
            status.innerHTML = '<i class="fas fa-check-circle"></i><span>Location detected automatically</span>';
        },
        () => {
            const status = document.getElementById('location-status');
            status.className = 'location-status status-error';
            status.innerHTML = '<i class="fas fa-exclamation-triangle"></i><span>Could not detect location. Please click on the map</span>';
        }
    );

    // Show selected file name
    document.getElementById('profile_photo').addEventListener('change', function(e) {
        const fileName = e.target.files[0]?.name || 'No file selected';
        const uploadBtn = document.querySelector('.file-upload-btn');
        uploadBtn.innerHTML = `
            <i class="fas fa-check-circle" style="color: #28a745; font-size: 24px; margin-bottom: 10px;"></i>
            <p>${fileName}</p>
        `;
    });
    </script>
</body>
</html>