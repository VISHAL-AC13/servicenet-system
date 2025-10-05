<?php
session_start();
include 'serviceconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    echo "Unauthorized access.";
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch consumer location
$loc_sql = "SELECT latitude, longitude FROM users WHERE id = $user_id";
$loc_result = $conn->query($loc_sql);
$location = $loc_result->fetch_assoc();
$lat = $location['latitude'];
$lng = $location['longitude'];

// Fetch nearby providers (within 20 km for example)
$provider_sql = "
SELECT *, (
    6371 * acos(
        cos(radians($lat)) * cos(radians(latitude)) *
        cos(radians(longitude) - radians($lng)) +
        sin(radians($lat)) * sin(radians(latitude))
    )
) AS distance
FROM users
WHERE user_type = 'provider' AND availability = 'available'
HAVING distance < 20
ORDER BY distance ASC
";
$provider_result = $conn->query($provider_sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Nearby Providers</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4cc9f0;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #4bb543;
            --warning-color: #fca311;
            --danger-color: #ef233c;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f5f7ff;
            color: var(--dark-color);
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            animation: fadeInDown 0.8s ease-out;
        }
        
        h2 {
            color: var(--primary-color);
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .subtitle {
            color: #666;
            font-size: 16px;
            margin-bottom: 20px;
        }
        
        .back-btn {
            padding: 10px 20px;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .back-btn:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0, 0, 0, 0.15);
        }
        
        .back-btn i {
            margin-right: 8px;
        }
        
        .providers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        
        .provider-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease-out;
            cursor: pointer;
        }
        
        .provider-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }
        
        .card-header {
            padding: 20px;
            text-align: center;
            position: relative;
        }
        
        .provider-photo {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid var(--accent-color);
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        
        .provider-card:hover .provider-photo {
            transform: scale(1.05);
        }
        
        .provider-name {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .rating {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .rating-stars {
            color: var(--warning-color);
            margin-right: 5px;
        }
        
        .distance {
            background: var(--primary-color);
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        .skills {
            font-size: 14px;
            color: #555;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .card-details {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease-out, padding 0.5s ease;
        }
        
        .card-details.active {
            padding: 20px;
            max-height: 1000px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--dark-color);
        }
        
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border 0.3s ease;
        }
        
        input:focus, select:focus, textarea:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .radio-group {
            display: flex;
            gap: 15px;
            margin-top: 5px;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
        }
        
        .radio-option input {
            width: auto;
            margin-right: 5px;
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .no-providers {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            animation: fadeIn 0.8s ease-out;
        }
        
        .no-providers i {
            font-size: 50px;
            color: #ccc;
            margin-bottom: 20px;
        }
        
        .no-providers p {
            font-size: 18px;
            color: #666;
        }
        
        .divider {
            height: 1px;
            background: #eee;
            margin: 20px 0;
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
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .providers-grid {
                grid-template-columns: 1fr;
            }
            
            header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .back-btn {
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h2><i class="fas fa-search"></i> Nearby Available Providers</h2>
                <p class="subtitle">Showing providers within 20km radius of your location</p>
            </div>
            <a href="consumer.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </header>

        <div class="providers-grid">
            <?php if ($provider_result && $provider_result->num_rows > 0): ?>
                <?php while($provider = $provider_result->fetch_assoc()): ?>
                    <div class="provider-card">
                        <div class="card-header" onclick="toggleDetails(this)">
                            <span class="distance"><?= round($provider['distance'], 1) ?> km away</span>
                            <img class="provider-photo" src="<?= $provider['profile_photo'] ? 'uploads/' . htmlspecialchars($provider['profile_photo']) : 'default-avatar.png' ?>" alt="Profile Photo">
                            <h3 class="provider-name"><?= htmlspecialchars($provider['name']) ?></h3>
                            <div class="rating">
                                <div class="rating-stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?= $i > $provider['rating'] ? '-half-alt' : '' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span>(<?= $provider['rating'] ?>)</span>
                            </div>
                            <p class="skills"><?= nl2br(htmlspecialchars($provider['skills'])) ?></p>
                        </div>

                        <div class="card-details">
                            <form action="place_booking.php" method="POST">
                                <input type="hidden" name="provider_id" value="<?= $provider['id'] ?>">
                                <input type="hidden" name="consumer_id" value="<?= $user_id ?>">

                                <div class="form-group">
                                    <label for="service_type"><i class="fas fa-tools"></i> Service Type</label>
                                    <select name="service_type" id="service_type" required>
                                        <option value="">Select a service</option>
                                        <option value="Electrician">Electrician</option>
                                        <option value="Plumber">Plumber</option>
                                        <option value="Carpenter">Carpenter</option>
                                        <option value="Painter">Painter</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="description"><i class="fas fa-comment-alt"></i> Issue Description</label>
                                    <textarea name="description" id="description" required placeholder="Describe your issue in detail..."></textarea>
                                </div>

                                <div class="form-group">
                                    <label><i class="fas fa-clock"></i> Urgency</label>
                                    <div class="radio-group">
                                        <div class="radio-option">
                                            <input type="radio" name="urgency" id="urgent_<?= $provider['id'] ?>" value="urgent" required>
                                            <label for="urgent_<?= $provider['id'] ?>">Urgent</label>
                                        </div>
                                        <div class="radio-option">
                                            <input type="radio" name="urgency" id="scheduled_<?= $provider['id'] ?>" value="scheduled" required>
                                            <label for="scheduled_<?= $provider['id'] ?>">Scheduled</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group" id="scheduled_time_group_<?= $provider['id'] ?>" style="display:none;">
                                    <label for="scheduled_time_<?= $provider['id'] ?>"><i class="fas fa-calendar-alt"></i> Schedule Time</label>
                                    <input type="datetime-local" name="scheduled_time" id="scheduled_time_<?= $provider['id'] ?>">
                                </div>

                                <div class="form-group">
                                    <label for="address_<?= $provider['id'] ?>"><i class="fas fa-map-marker-alt"></i> Service Address</label>
                                    <input type="text" name="address" id="address_<?= $provider['id'] ?>" required placeholder="Enter your address">
                                </div>

                                <button type="submit" class="btn btn-primary"><i class="fas fa-calendar-check"></i> Book Now</button>
                            </form>

                            <div class="divider"></div>

                            <form action="rate_provider.php" method="POST">
                                <input type="hidden" name="provider_id" value="<?= $provider['id'] ?>">
                                <div class="form-group">
                                    <label><i class="fas fa-star"></i> Rate Provider</label>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <select name="rating" required style="flex: 1;">
                                            <option value="">-- Select Rating --</option>
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <option value="<?= $i ?>"><?= $i ?> Star<?= $i > 1 ? 's' : '' ?></option>
                                            <?php endfor; ?>
                                        </select>
                                        <button type="submit" class="btn" style="background: var(--warning-color); color: white;"><i class="fas fa-check"></i> Submit</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-providers">
                    <i class="fas fa-user-times"></i>
                    <p>No available providers found near your location.<br>Try expanding your search radius or check back later.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function toggleDetails(header) {
        const card = header.parentElement;
        const details = card.querySelector('.card-details');
        
        // Toggle active class
        details.classList.toggle('active');
        
        // Toggle chevron icon if you add one
        // const icon = header.querySelector('.toggle-icon');
        // icon.classList.toggle('fa-chevron-down');
        // icon.classList.toggle('fa-chevron-up');
    }
    
    // Show/hide scheduled time based on urgency selection
    document.querySelectorAll('input[name="urgency"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const providerId = this.id.split('_')[1];
            const timeGroup = document.getElementById(`scheduled_time_group_${providerId}`);
            
            if (this.value === 'scheduled') {
                timeGroup.style.display = 'block';
            } else {
                timeGroup.style.display = 'none';
            }
        });
    });
    
    // Add animation to cards as they appear
    document.addEventListener('DOMContentLoaded', () => {
        const cards = document.querySelectorAll('.provider-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });
    });
    </script>
</body>
</html>