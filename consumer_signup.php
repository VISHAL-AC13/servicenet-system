<?php
include 'serviceconnection.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $lat = $_POST['latitude'];
    $lng = $_POST['longitude'];

    // First check if email exists
    $check_sql = "SELECT id FROM users WHERE email = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        $error = "This email is already registered. <a href='consumer_login.php'>Try logging in</a> instead.";
    } else {
        // Handle profile photo
        $profile_photo = null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
            $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $photo_name = uniqid("photo_") . "." . $ext;
            $upload_path = "uploads/" . $photo_name;
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                $profile_photo = $photo_name;
            }
        }

        $sql = "INSERT INTO users (name, email, password, user_type, latitude, longitude, profile_photo)
                VALUES (?, ?, ?, 'consumer', ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssdds", $name, $email, $password, $lat, $lng, $profile_photo);

        if ($stmt->execute()) {
            $success = "Signup successful! <a href='consumer_login.php'>Login now</a>";
        } else {
            $error = "Error: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consumer Signup | Service Portal</title>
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

        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, var(--light), var(--info));
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .signup-container {
            background-color: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 40px;
            width: 500px;
            max-width: 100%;
            transform-style: preserve-3d;
            animation: fadeInUp 0.8s ease-out;
            position: relative;
            overflow: hidden;
            transition: var(--transition);
        }

        .signup-container:hover {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .signup-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: linear-gradient(to right, var(--primary), var(--success));
        }
        
        h2 {
            color: var(--primary);
            text-align: center;
            margin-bottom: 30px;
            font-weight: 600;
            position: relative;
            font-size: 28px;
        }
        
        h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--success);
            border-radius: 2px;
        }
        
        form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        input {
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: var(--transition);
            outline: none;
            width: 100%;
        }
        
        input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }
        
        input::placeholder {
            color: var(--gray);
            opacity: 0.7;
        }

        .file-input-container {
            position: relative;
            margin: 15px 0;
        }

        .file-input-label {
            display: block;
            padding: 12px 15px;
            background-color: var(--light);
            border: 2px dashed var(--gray);
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-input-label:hover {
            background-color: #e9ecef;
            border-color: var(--primary);
        }

        .file-input-label i {
            margin-right: 8px;
            color: var(--primary);
        }

        input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
        }

        .location-status {
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            margin: 10px 0;
            transition: var(--transition);
        }

        .location-status.success {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
        }

        .location-status.error {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--danger);
        }

        .location-status i {
            margin-right: 8px;
        }
        
        button {
            background: linear-gradient(to right, var(--primary), var(--primary-light));
            color: var(--white);
            border: none;
            padding: 15px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
        }
        
        button:hover {
            background: linear-gradient(to right, var(--primary-light), var(--secondary));
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(67, 97, 238, 0.3);
        }
        
        button:active {
            transform: translateY(1px);
        }

        .message {
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin: 20px 0 0;
            animation: fadeIn 0.5s ease-out;
        }

        .success-message {
            background-color: rgba(76, 201, 240, 0.2);
            color: var(--success);
            border: 1px solid var(--success);
        }

        .error-message {
            background-color: rgba(247, 37, 133, 0.2);
            color: var(--danger);
            border: 1px solid var(--danger);
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            color: var(--gray);
        }
        
        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .login-link a:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .pulse {
            animation: pulse 2s infinite;
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <h2>Consumer Signup</h2>
        
        <?php if (!empty($success)): ?>
            <div class="message success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="message error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="post" enctype="multipart/form-data" onsubmit="return validateLocation();">
            <input name="name" placeholder="Full Name" required>
            <input name="email" type="email" placeholder="Email Address" required>
            <input name="password" type="password" placeholder="Create Password" required>

            <div class="file-input-container">
                <label class="file-input-label">
                    <i class="fas fa-camera"></i>
                    <span id="file-label-text">Upload Profile Photo</span>
                </label>
                <input type="file" name="profile_photo" accept="image/*" id="profile-photo" onchange="updateFileName()">
            </div>

            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">

            <div id="location-status" class="location-status">
                <i class="fas fa-map-marker-alt"></i>
                <span>Getting your location...</span>
            </div>
            
            <button type="submit" class="pulse">Create Account</button>
        </form>
        
        <p class="login-link">Already have an account? <a href="consumer_login.php">Login here</a></p>
    </div>

    <script>
        function validateLocation() {
            if (!document.getElementById('latitude').value) {
                const status = document.getElementById('location-status');
                status.innerHTML = '<i class="fas fa-exclamation-circle"></i><span>Location access required. Please allow location access.</span>';
                status.className = 'location-status error';
                return false;
            }
            return true;
        }

        function updateFileName() {
            const fileInput = document.getElementById('profile-photo');
            const labelText = document.getElementById('file-label-text');
            
            if (fileInput.files.length > 0) {
                labelText.textContent = fileInput.files[0].name;
            } else {
                labelText.textContent = 'Upload Profile Photo';
            }
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                document.getElementById('latitude').value = position.coords.latitude;
                document.getElementById('longitude').value = position.coords.longitude;
                const status = document.getElementById('location-status');
                status.innerHTML = '<i class="fas fa-check-circle"></i><span>Location detected successfully!</span>';
                status.className = 'location-status success';
            },
            (error) => {
                const status = document.getElementById('location-status');
                status.innerHTML = '<i class="fas fa-exclamation-circle"></i><span>Unable to get location. Please allow access.</span>';
                status.className = 'location-status error';
            }
        );
    </script>
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</body>
</html>