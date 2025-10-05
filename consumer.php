<?php
session_start();
include 'serviceconnection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: consumer_login.php?error=unauthorized");
    exit;
}

$user_id = $_SESSION['user_id'];


// Fetch consumer location
$loc_sql = "SELECT latitude, longitude, name, profile_photo FROM users WHERE id = $user_id";
$loc_result = $conn->query($loc_sql);
$location = $loc_result->fetch_assoc();

// Fetch consumer bookings
$sql = "SELECT * FROM bookings WHERE consumer_id = $user_id ORDER BY created_at DESC";
$result = $conn->query($sql);

// Fetch available providers
$provider_sql = "SELECT id, name, latitude, longitude, rating, skills, profile_photo, verified FROM users 
                 WHERE user_type = 'provider' AND availability = 'available'";

$provider_result = $conn->query($provider_sql);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consumer Dashboard | ServiceConnect</title>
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
        background-color: #f5f7fa;
        color: var(--dark);
        line-height: 1.6;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }

    header {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        padding: 20px 0;
        box-shadow: var(--shadow);
        margin-bottom: 30px;
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .logo {
        font-size: 24px;
        font-weight: 700;
        display: flex;
        align-items: center;
    }

    .logo i {
        margin-right: 10px;
    }

    .user-info {
        display: flex;
        align-items: center;
    }

    .user-info img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        margin-right: 10px;
        object-fit: cover;
    }

    .dashboard-section {
        background: var(--white);
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--shadow);
        transition: var(--transition);
    }

    .dashboard-section:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }

    .section-title {
        font-size: 22px;
        margin-bottom: 20px;
        color: var(--primary);
        display: flex;
        align-items: center;
    }

    .section-title i {
        margin-right: 10px;
    }

    /* Location Section */
    #map { 
        height: 300px; 
        margin: 15px 0;
        border-radius: 8px;
        box-shadow: var(--shadow);
    }

    .location-form {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
    }

    .form-group input {
        width: 100%;
        padding: 10px 15px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-family: inherit;
        transition: var(--transition);
    }

    .form-group input:focus {
        border-color: var(--primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
    }

    .btn {
        display: inline-block;
        padding: 10px 20px;
        background-color: var(--primary);
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-family: inherit;
        font-weight: 500;
        text-align: center;
        transition: var(--transition);
        text-decoration: none;
    }

    .btn:hover {
        background-color: var(--primary-light);
        transform: translateY(-2px);
    }

    .btn-success {
        background-color: var(--success);
    }

    .btn-success:hover {
        background-color: #3aa8d8;
    }

    .btn-danger {
        background-color: var(--danger);
    }

    .btn-danger:hover {
        background-color: #e5177a;
    }

    .btn-warning {
        background-color: var(--warning);
    }

    .btn-warning:hover {
        background-color: #e68a1b;
    }

    /* Providers Section */
    .provider-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .provider-card {
        background: var(--white);
        border-radius: 10px;
        overflow: hidden;
        box-shadow: var(--shadow);
        transition: var(--transition);
        position: relative;
    }

    .provider-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }

    .provider-header {
        padding: 20px;
        text-align: center;
        cursor: pointer;
    }

    .provider-photo {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid var(--primary);
        margin: 0 auto 15px;
        transition: var(--transition);
    }

    .provider-card:hover .provider-photo {
        transform: scale(1.05);
    }

    .provider-name {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 5px;
        color: var(--dark);
    }

    .provider-rating {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 10px;
    }

    .stars {
        color: #ffc107;
        margin-right: 5px;
    }

    .provider-skills {
        font-size: 14px;
        color: var(--gray);
        margin-bottom: 10px;
    }

    .provider-details {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.5s ease-out;
        padding: 0 20px;
    }

    .provider-details.active {
        max-height: 1000px;
        padding: 20px;
        border-top: 1px solid #eee;
    }

    .booking-form .form-group {
        margin-bottom: 15px;
    }

    .booking-form label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
    }

    .booking-form select,
    .booking-form textarea,
    .booking-form input[type="text"],
    .booking-form input[type="datetime-local"] {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-family: inherit;
    }

    .booking-form textarea {
        min-height: 80px;
        resize: vertical;
    }

    .radio-group {
        display: flex;
        gap: 15px;
        margin: 10px 0;
    }

    .radio-option {
        display: flex;
        align-items: center;
    }

    .radio-option input {
        margin-right: 5px;
    }

    /* Bookings Section */
    .booking-list {
        list-style: none;
    }

    .booking-item {
        background: var(--white);
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 15px;
        box-shadow: var(--shadow);
        transition: var(--transition);
    }

    .booking-item:hover {
        transform: translateX(5px);
    }

    .booking-service {
        font-weight: 600;
        color: var(--primary);
        margin-bottom: 5px;
    }

    .booking-status {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        margin-bottom: 10px;
    }

    .status-pending {
        background-color: #fff3cd;
        color: #856404;
    }

    .status-confirmed {
        background-color: #d4edda;
        color: #155724;
    }

    .status-rejected {
        background-color: #f8d7da;
        color: #721c24;
    }

    .status-completed {
        background-color: #d1ecf1;
        color: #0c5460;
    }

    .booking-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 10px;
    }

    .booking-meta-item {
        display: flex;
        align-items: center;
        font-size: 14px;
    }

    .booking-meta-item i {
        margin-right: 5px;
        color: var(--primary);
    }

    .alternate-time {
        background-color: #fff3cd;
        padding: 10px;
        border-radius: 5px;
        margin: 10px 0;
        display: flex;
        align-items: center;
    }

    .alternate-time i {
        margin-right: 10px;
        color: #ffc107;
    }

    .response-buttons {
        display: flex;
        gap: 10px;
        margin-top: 10px;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: var(--gray);
    }

    .empty-state i {
        font-size: 50px;
        margin-bottom: 15px;
        color: #ddd;
    }

    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .animate-fade {
        animation: fadeIn 0.6s ease-out forwards;
    }

    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }
    .delay-3 { animation-delay: 0.3s; }
    .delay-4 { animation-delay: 0.4s; }

    /* Responsive */
    @media (max-width: 768px) {
        .location-form {
            grid-template-columns: 1fr;
        }
        
        .provider-container {
            grid-template-columns: 1fr;
        }
    }

    /* Floating action button */
    .fab {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 60px;
        height: 60px;
        background-color: var(--primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        cursor: pointer;
        z-index: 100;
        transition: var(--transition);
    }

    .fab:hover {
        background-color: var(--primary-light);
        transform: scale(1.1);
    }

    /* Tooltip */
    .tooltip {
        position: relative;
        display: inline-block;
    }

    .tooltip .tooltiptext {
        visibility: hidden;
        width: 120px;
        background-color: #555;
        color: #fff;
        text-align: center;
        border-radius: 6px;
        padding: 5px;
        position: absolute;
        z-index: 1;
        bottom: 125%;
        left: 50%;
        margin-left: -60px;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .tooltip:hover .tooltiptext {
        visibility: visible;
        opacity: 1;
    }
    .top-right-profile {
    position: absolute;
    top: 10px;
    right: 20px;
    z-index: 999;
}

.profile-thumb {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #ddd;
}
.verified-badge {
    margin-left: 8px;
    color: #2ecc71;
    font-size: 1rem;
    vertical-align: middle;
}

</style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-hands-helping"></i>
                <span>ServiceConnect</span>
            </div>
           
        </div>
        <div class="top-right-profile">
    <img src="uploads/<?= htmlspecialchars($location['profile_photo'] ?? 'default-avatar.png') ?>" 
         alt="My Profile" 
         class="profile-thumb"><br>
         <span><?= htmlspecialchars($location['name']) ?></span>

</div>

    </header>

    <div class="container">
        <!-- Location Section -->
        <section class="dashboard-section animate-fade">
            <h2 class="section-title">
                <i class="fas fa-map-marker-alt"></i>
                Your Location
            </h2>
            <form method="post" action="update_location.php" class="location-form">
                <div class="form-group">
                    <label for="latitude">Latitude</label>
                    <input type="text" name="latitude" id="latitude" required value="<?= $location['latitude'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label for="longitude">Longitude</label>
                    <input type="text" name="longitude" id="longitude" required value="<?= $location['longitude'] ?? '' ?>">
                </div>
                <div style="grid-column: span 2;">
                    <div id="map"></div>
                </div>
                <button type="submit" class="btn">
                    <i class="fas fa-save"></i> Update Location
                </button>
                <a href="nearby_providers.php" class="btn btn-success">
                    <i class="fas fa-search-location"></i> View Nearby Providers
                </a>
            </form>
        </section>

        <!-- Available Providers Section -->
        <section class="dashboard-section animate-fade delay-1">
            <h2 class="section-title">
                <i class="fas fa-user-cog"></i>
                Available Service Providers
            </h2>
            
            <div class="provider-container">
                <?php if ($provider_result && $provider_result->num_rows > 0): ?>
                    <?php while($provider = $provider_result->fetch_assoc()): ?>
                        <div class="provider-card animate-fade delay-<?= $provider['id'] % 4 ?>">
                            <div class="provider-header" onclick="toggleDetails(<?= $provider['id'] ?>)">
                                <img class="provider-photo" 
                                     src="<?= $provider['profile_photo'] ? 'uploads/' . htmlspecialchars($provider['profile_photo']) : 'default-avatar.png' ?>" 
                                     alt="<?= htmlspecialchars($provider['name']) ?>">
                            <h3 class="provider-name">
    <?= htmlspecialchars($provider['name']) ?>
    <?php if ($provider['verified'] === 'yes'): ?>
    <span class="verified-badge"><i class="fas fa-check-circle" style="color: #28a745;"></i> Verified</span>
<?php endif; ?>


</h3>

                                <div class="provider-rating">
                                    <div class="stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?= $i > $provider['rating'] ? '-half-alt' : '' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span>(<?= number_format($provider['rating'], 1) ?>)</span>
                                </div>
                                <p class="provider-skills"><?= nl2br(htmlspecialchars($provider['skills'])) ?></p>
                                <button class="btn btn-warning" style="width: 100%;">
                                    <i class="fas fa-calendar-plus"></i> Book Service
                                </button>
                            </div>

                            <div class="provider-details" id="details-<?= $provider['id'] ?>">
                                <form action="place_booking.php" method="POST" class="booking-form">
                                    <input type="hidden" name="provider_id" value="<?= $provider['id'] ?>">
                                    <input type="hidden" name="consumer_id" value="<?= $user_id ?>">

                                    <div class="form-group">
                                        <label>Service Type</label>
                                        <select name="service_type" required>
                                            <option value="">-- Select Service --</option>
                                            <option value="Electrician">Electrician</option>
                                            <option value="Plumber">Plumber</option>
                                            <option value="Carpenter">Carpenter</option>
                                            <option value="AC Repair">AC Repair</option>
                                            <option value="Cleaning">Cleaning</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Issue Description</label>
                                        <textarea name="description" placeholder="Describe your issue in detail..." required></textarea>
                                    </div>

                                    <div class="form-group">
                                        <label>Urgency</label>
                                        <div class="radio-group">
                                            <label class="radio-option">
                                                <input type="radio" name="urgency" value="urgent" required> 
                                                <i class="fas fa-exclamation-circle"></i> Urgent
                                            </label>
                                            <label class="radio-option">
                                                <input type="radio" name="urgency" value="scheduled" required> 
                                                <i class="fas fa-calendar-check"></i> Scheduled
                                            </label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Schedule Time</label>
                                        <input type="datetime-local" name="scheduled_time">
                                    </div>

                                    <div class="form-group">
                                        <label>Service Address</label>
                                        <input type="text" name="address" placeholder="Enter your full address" required>
                                    </div>

                                    <button type="submit" class="btn" style="width: 100%;">
                                        <i class="fas fa-paper-plane"></i> Confirm Booking
                                    </button>
                                </form>

                                <hr>

                                <form action="rate_provider.php" method="POST" style="margin-top: 15px;">
                                    <input type="hidden" name="provider_id" value="<?= $provider['id'] ?>">
                                    <div class="form-group">
                                        <label>Rate This Provider</label>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <select name="rating" class="stars-select" required style="flex-grow: 1;">
                                                <option value="">-- Select Rating --</option>
                                                <option value="1">★ Poor</option>
                                                <option value="2">★★ Fair</option>
                                                <option value="3">★★★ Good</option>
                                                <option value="4">★★★★ Very Good</option>
                                                <option value="5">★★★★★ Excellent</option>
                                            </select>
                                            <button type="submit" class="btn btn-warning">
                                                <i class="fas fa-star"></i> Rate
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state" style="grid-column: 1 / -1;">
                        <i class="fas fa-user-slash"></i>
                        <h3>No Available Providers</h3>
                        <p>There are currently no service providers available in your area.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Bookings Section -->
        <section class="dashboard-section animate-fade delay-2">
            <h2 class="section-title">
                <i class="fas fa-clipboard-list"></i>
                Your Service Bookings
            </h2>
            
           <?php if ($result && $result->num_rows > 0): ?>
    <ul class="booking-list">
        <?php while($row = $result->fetch_assoc()): ?>
            <li class="booking-item animate-fade delay-<?= $row['id'] % 3 ?>">
                <div class="booking-service">
                    <i class="fas fa-<?= 
                        $row['service_type'] == 'Electrician' ? 'bolt' : 
                        ($row['service_type'] == 'Plumber' ? 'faucet' : 'tools') 
                    ?>"></i>
                    <?= $row['service_type'] ?>
                </div>
                <span class="booking-status status-<?= strtolower($row['status'] ?? '') ?>">
                    <?= ucfirst($row['status'] ?? '') ?>
                </span>

                <div class="booking-meta">
                    <div class="booking-meta-item">
                        <i class="fas fa-calendar-alt"></i>
                        <?= date('M j, Y', strtotime($row['created_at'])) ?>
                    </div>
                    <div class="booking-meta-item">
                        <i class="fas fa-clock"></i>
                        <?= date('h:i A', strtotime($row['created_at'])) ?>
                    </div>
                    <?php if ($row['scheduled_time']): ?>
                        <div class="booking-meta-item">
                            <i class="fas fa-clock"></i>
                            Scheduled: <?= date('M j, h:i A', strtotime($row['scheduled_time'])) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <p><strong>Description:</strong> <?= htmlspecialchars($row['description']) ?></p>
                <p><strong>Address:</strong> <?= htmlspecialchars($row['address']) ?></p>

                <?php if (!empty($row['estimated_cost'])): ?>
                    <p><strong>Estimated Cost:</strong> ₹<?= htmlspecialchars($row['estimated_cost']) ?></p>
                <?php elseif ($row['status'] == 'pending'): ?>
                    <p><strong>Estimated Cost:</strong> Waiting for provider...</p>
                <?php endif; ?>
<?php if (
    !empty($row['alternate_time']) &&
    $row['consumer_response'] === 'pending'
): ?>

                    <div class="alternate-time">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <strong>Provider suggested a new time:</strong> 
                            <?= date('M j, Y h:i A', strtotime($row['alternate_time'])) ?>
                        </div>
                    </div>
                    <form method="post" action="respond_alternate.php">
                        <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                        <div class="response-buttons">
                            <button name="response" value="accepted" class="btn btn-success">
                                <i class="fas fa-check"></i> Accept
                            </button>
                            <button name="response" value="rejected" class="btn btn-danger">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Booking Action Area -->
                <div class="booking-actions">
    <?php if (!$row['consumer_cancelled'] && $row['status'] == 'accepted'): ?>

        <!-- Show Estimated Cost -->
        <?php if (!empty($row['estimated_cost'])): ?>
            

            <?php if (!$row['paid']): ?>
                <!-- Payment Button -->
                <form method="post" action="pay_now.php" style="display:inline-block;">
                    <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                    <input type="hidden" name="amount" value="<?= $row['estimated_cost'] ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-money-bill-wave"></i> Pay Now
                    </button>
                </form>
            <?php else: ?>
                <!-- Post Payment Actions -->
                <?php if ($row['provider_completed'] && !$row['consumer_completed']): ?>
                    <form method="post" action="mark_consumer_completed.php" style="display:inline-block;">
                        <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check-circle"></i> Mark Service as Completed
                        </button>
                    </form>
                <?php elseif ($row['provider_completed'] && $row['consumer_completed']): ?>
                    <button class="btn btn-success" disabled>
                        <i class="fas fa-wallet"></i> Payment Transferred
                    </button>
                <?php elseif ($row['provider_completed'] && !$row['consumer_completed']): ?>
                    <button class="btn btn-warning" disabled>
                        <i class="fas fa-hourglass-half"></i> Waiting for Your Confirmation
                    </button>
                <?php else: ?>
                    <button class="btn btn-info" disabled>
                        <i class="fas fa-check"></i> Payment Done. Awaiting Provider Completion
                    </button>
                <?php endif; ?>
            <?php endif; ?>
        <?php else: ?>
            <p><em>Waiting for provider to set estimated cost...</em></p>
        <?php endif; ?>

        <!-- Cancel Booking (if not yet paid or completed) -->
        <?php if (!$row['paid'] && !$row['consumer_completed']): ?>
            <form method="post" action="cancel_booking.php" style="display:inline-block; margin-top:10px;">
                <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-times-circle"></i> Cancel Booking
                </button>
            </form>
        <?php endif; ?>

    <?php elseif ($row['consumer_cancelled']): ?>
        <button class="btn btn-danger" disabled>
            <i class="fas fa-ban"></i> You Cancelled This Booking
        </button>
    <?php endif; ?>
</div>
            </li>
        <?php endwhile; ?>  
    </ul>
<?php else: ?>
    <div class="empty-state">
        <i class="fas fa-clipboard"></i>
        <h3>No Bookings Yet</h3>
        <p>You haven't made any service bookings yet. Book a provider to get started!</p>
    </div>
<?php endif; ?>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    // Initialize Map
    const defaultLat = <?= $location['latitude'] ?? 12.9716 ?>;
    const defaultLng = <?= $location['longitude'] ?? 77.5946 ?>;
    
    const map = L.map('map').setView([defaultLat, defaultLng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Custom icon
    const userIcon = L.icon({
        iconUrl: 'https://cdn0.iconfinder.com/data/icons/small-n-flat/24/678111-map-marker-512.png',
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -32]
    });

    let marker = L.marker([defaultLat, defaultLng], {
        draggable: true,
        icon: userIcon
    }).addTo(map);
    
    marker.on('dragend', function(e) {
        const pos = marker.getLatLng();
        document.getElementById('latitude').value = pos.lat.toFixed(6);
        document.getElementById('longitude').value = pos.lng.toFixed(6);
    });

    map.on('click', function(e) {
        const lat = e.latlng.lat.toFixed(6);
        const lng = e.latlng.lng.toFixed(6);
        marker.setLatLng([lat, lng]);
        document.getElementById('latitude').value = lat;
        document.getElementById('longitude').value = lng;
    });

    // Toggle provider details
    function toggleDetails(id) {
        const detail = document.getElementById("details-" + id);
        detail.classList.toggle("active");
        
        // Scroll to the details if opening
        if (detail.classList.contains("active")) {
            detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    // Add animation to cards on scroll
    document.addEventListener('DOMContentLoaded', function() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.provider-card, .booking-item').forEach(card => {
            observer.observe(card);
        });
    });

    // Show/hide FAB based on scroll position
    window.addEventListener('scroll', function() {
        const fab = document.querySelector('.fab');
        if (window.scrollY > 300) {
            fab.style.display = 'flex';
        } else {
            fab.style.display = 'none';
        }
    });
    </script>
</body>
</html>