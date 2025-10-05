<?php
session_start();
include 'serviceconnection.php';
// Ensure provider is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: provider_login.php");
    exit;
}

$provider_id = $_SESSION['user_id'];

// Handle availability toggle if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_availability'])) {
    // Get current availability status
    $current_sql = "SELECT availability FROM users WHERE id = $provider_id";
    $current_result = $conn->query($current_sql);
    $current = $current_result->fetch_assoc();
    
    // Toggle the status
    $new_availability = $current['availability'] === 'available' ? 'not_available' : 'available';
    
    $stmt = $conn->prepare("UPDATE users SET availability = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("si", $new_availability, $provider_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['availability'] = $new_availability;
        header("Location: provider.php"); // Refresh to reflect new status
        exit;
    }
}

// Handle marking as completed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_booking'])) {
    $booking_id = $_POST['complete_booking'];
    $stmt = $conn->prepare("UPDATE bookings SET status = 'completed' WHERE id = ? AND provider_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $booking_id, $provider_id);
        $stmt->execute();
        $stmt->close();
        header("Location: provider.php");
        exit;
    }
}

// Fetch provider info
$user_sql = "SELECT name, latitude, longitude, availability, profile_photo, skills FROM users WHERE id = $provider_id";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

// Date statistics
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$this_week_start = date('Y-m-d', strtotime('monday this week'));
$this_month_start = date('Y-m-01');

$total_sql = "
    SELECT 
        COUNT(*) AS total,
        SUM(status = 'accepted') AS accepted,
        SUM(status = 'rejected') AS rejected,
       SUM(provider_completed = 1 AND consumer_completed = 1) AS completed

    FROM bookings
    WHERE provider_id = $provider_id
";
$totals = $conn->query($total_sql)->fetch_assoc();

$today_sql = "
    SELECT 
        COUNT(*) AS total_today,
        SUM(status = 'accepted') AS accepted_today,
        SUM(status = 'rejected') AS rejected_today,
       SUM(provider_completed = 1 AND consumer_completed = 1) AS completed_today
    FROM bookings
    WHERE provider_id = $provider_id
      AND DATE(created_at) = '$today'
";
$today_stats = $conn->query($today_sql)->fetch_assoc();

$yesterday_sql = "
    SELECT 
        SUM(status = 'accepted') AS accepted_yesterday,
        SUM(status = 'rejected') AS rejected_yesterday,
        SUM(provider_completed = 1 AND consumer_completed = 1) AS completed_yesterday
    FROM bookings
    WHERE provider_id = $provider_id
      AND DATE(created_at) = '$yesterday'
";
$yesterday_stats = $conn->query($yesterday_sql)->fetch_assoc();

$week_sql = "
    SELECT 
        COUNT(*) AS total_week,
        SUM(status = 'accepted') AS accepted_week,
        SUM(status = 'rejected') AS rejected_week,
        SUM(provider_completed = 1 AND consumer_completed = 1) AS completed_week
    FROM bookings
    WHERE provider_id = $provider_id
      AND DATE(created_at) >= '$this_week_start'
";
$week_stats = $conn->query($week_sql)->fetch_assoc();

$month_sql = "
    SELECT 
        COUNT(*) AS total_month,
        SUM(status = 'accepted') AS accepted_month,
        SUM(status = 'rejected') AS rejected_month,
       SUM(provider_completed = 1 AND consumer_completed = 1) AS completed_month
    FROM bookings
    WHERE provider_id = $provider_id
      AND DATE(created_at) >= '$this_month_start'
";
$month_stats = $conn->query($month_sql)->fetch_assoc();
$totals['completed'] = (int)($totals['completed'] ?? 0);
$today_stats['completed_today'] = (int)($today_stats['completed_today'] ?? 0);
$week_stats['completed_week'] = (int)($week_stats['completed_week'] ?? 0);
$month_stats['completed_month'] = (int)($month_stats['completed_month'] ?? 0);

// Calculate earnings (assuming $50 per completed service)
$earnings_total = $totals['completed'] * 50;
$earnings_today = $today_stats['completed_today'] * 50;
$earnings_week = $week_stats['completed_week'] * 50;
$earnings_month = $month_stats['completed_month'] * 50;

function percentChange($today, $yesterday) {
    if ($yesterday == 0) return $today > 0 ? 100 : 0;
    return round((($today - $yesterday) / $yesterday) * 100);
}
$today_stats['accepted_today'] = (int)($today_stats['accepted_today'] ?? 0);
$today_stats['rejected_today'] = (int)($today_stats['rejected_today'] ?? 0);
$today_stats['completed_today'] = (int)($today_stats['completed_today'] ?? 0);

$yesterday_stats['accepted_yesterday'] = (int)($yesterday_stats['accepted_yesterday'] ?? 0);
$yesterday_stats['rejected_yesterday'] = (int)($yesterday_stats['rejected_yesterday'] ?? 0);
$yesterday_stats['completed_yesterday'] = (int)($yesterday_stats['completed_yesterday'] ?? 0);

$accepted_change = percentChange($today_stats['accepted_today'], $yesterday_stats['accepted_yesterday']);
$rejected_change = percentChange($today_stats['rejected_today'], $yesterday_stats['rejected_yesterday']);
$completed_change = percentChange($today_stats['completed_today'], $yesterday_stats['completed_yesterday']);

// Fetch provider's bookings
$sql = "SELECT b.*, u.name AS consumer_name, u.profile_photo AS consumer_photo
        FROM bookings b
        JOIN users u ON b.consumer_id = u.id
        WHERE b.provider_id = $provider_id
        ORDER BY b.created_at DESC
        LIMIT 10";
$result = $conn->query($sql);

// Fetch upcoming scheduled bookings
$upcoming_sql = "SELECT b.*, u.name AS consumer_name 
                 FROM bookings b
                 JOIN users u ON b.consumer_id = u.id
                 WHERE b.provider_id = $provider_id
                   AND b.status = 'accepted'
                   AND b.scheduled_time > NOW()
                 ORDER BY b.scheduled_time ASC
                 LIMIT 3";
$upcoming_result = $conn->query($upcoming_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider Dashboard | ServiceConnect</title>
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

    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        box-shadow: var(--shadow);
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 5px;
        height: 100%;
    }

    .stat-card.total::before {
        background: var(--primary);
    }

    .stat-card.accepted::before {
        background: var(--success);
    }

    .stat-card.rejected::before {
        background: var(--danger);
    }

    .stat-card.completed::before {
        background: var(--warning);
    }

    .stat-card.earnings::before {
        background: #4cc9f0;
    }

    .stat-value {
        font-size: 28px;
        font-weight: 700;
        margin: 5px 0;
    }

    .stat-label {
        font-size: 14px;
        color: var(--gray);
    }

    .stat-change {
        font-size: 12px;
        margin-top: 5px;
        display: flex;
        align-items: center;
    }

    .change-up {
        color: #28a745;
    }

    .change-down {
        color: #dc3545;
    }

    /* Availability Toggle */
    .availability-section {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
    }

    .availability-status {
        display: flex;
        align-items: center;
        font-weight: 500;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 14px;
        margin-left: 10px;
    }

    .status-available {
        background-color: #d4edda;
        color: #155724;
    }

    .status-not-available {
        background-color: #f8d7da;
        color: #721c24;
    }

    /* Map Section */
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

    .booking-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .booking-consumer {
        display: flex;
        align-items: center;
    }

    .booking-consumer img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        margin-right: 10px;
        object-fit: cover;
    }

    .booking-service {
        font-weight: 600;
        color: var(--primary);
    }

    .booking-status {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }

    .status-pending {
        background-color: #fff3cd;
        color: #856404;
    }

    .status-accepted {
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

    .booking-actions {
        margin-top: 15px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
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

    /* Upcoming Bookings */
    .upcoming-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }

    .upcoming-card {
        background: white;
        border-radius: 8px;
        padding: 15px;
        box-shadow: var(--shadow);
        transition: var(--transition);
        border-left: 4px solid var(--success);
    }

    .upcoming-card:hover {
        transform: translateY(-5px);
    }

    .upcoming-time {
        font-weight: 600;
        color: var(--success);
        margin-bottom: 5px;
    }

    .upcoming-service {
        font-weight: 500;
        margin-bottom: 5px;
    }

    .upcoming-consumer {
        display: flex;
        align-items: center;
        margin-top: 10px;
    }

    .upcoming-consumer img {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        margin-right: 10px;
        object-fit: cover;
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

    /* Responsive */
    @media (max-width: 768px) {
        .location-form {
            grid-template-columns: 1fr;
        }
        
        .stats-grid {
            grid-template-columns: 1fr 1fr;
        }
        
        .upcoming-container {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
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
            <div class="user-info">
                <img src="uploads/<?= htmlspecialchars($user['profile_photo'] ?? 'default-avatar.png') ?>" alt="Profile">
                <span><?= htmlspecialchars($user['name']) ?></span>
            </div>
        </div>
    </header>

    <div class="container">
        <!-- Stats Section -->
        <section class="dashboard-section animate-fade">
            <h2 class="section-title">
                <i class="fas fa-chart-line"></i>
                Performance Overview
            </h2>
            
            <div class="stats-grid">
                <div class="stat-card total animate-fade delay-1">
                    <div class="stat-value"><?= $totals['total'] ?></div>
                    <div class="stat-label">Total Bookings</div>
                    <div class="stat-change">
                        <i class="fas fa-calendar-week"></i> <?= $week_stats['total_week'] ?> this week
                    </div>
                </div>
                
                <div class="stat-card accepted animate-fade delay-2">
                    <div class="stat-value"><?= $totals['accepted'] ?></div>
                    <div class="stat-label">Accepted</div>
                    <div class="stat-change <?= $accepted_change >= 0 ? 'change-up' : 'change-down' ?>">
                        <i class="fas fa-arrow-<?= $accepted_change >= 0 ? 'up' : 'down' ?>"></i>
                        <?= abs($accepted_change) ?>% from yesterday
                    </div>
                </div>
                
                <div class="stat-card rejected animate-fade delay-3">
                    <div class="stat-value"><?= $totals['rejected'] ?></div>
                    <div class="stat-label">Rejected</div>
                    <div class="stat-change <?= $rejected_change >= 0 ? 'change-up' : 'change-down' ?>">
                        <i class="fas fa-arrow-<?= $rejected_change >= 0 ? 'up' : 'down' ?>"></i>
                        <?= abs($rejected_change) ?>% from yesterday
                    </div>
                </div>
                
                <div class="stat-card completed animate-fade delay-4">
                    <div class="stat-value"><?= $totals['completed'] ?></div>
                    <div class="stat-label">Completed</div>
                    <div class="stat-change <?= $completed_change >= 0 ? 'change-up' : 'change-down' ?>">
                        <i class="fas fa-arrow-<?= $completed_change >= 0 ? 'up' : 'down' ?>"></i>
                        <?= abs($completed_change) ?>% from yesterday
                    </div>
                </div>
                
                <div class="stat-card earnings animate-fade delay-1">
                    <div class="stat-value">$<?= number_format($earnings_total) ?></div>
                    <div class="stat-label">Total Earnings</div>
                    <div class="stat-change">
                        <i class="fas fa-wallet"></i> $<?= number_format($earnings_month) ?> this month
                    </div>
                </div>
            </div>
            
            <div class="availability-section">
                <div>
                    <h3 class="section-title" style="margin-bottom: 5px;">
                        <i class="fas fa-toggle-on"></i>
                        Availability Status
                    </h3>
                    <div class="availability-status">
                        Current Status:
                        <span class="status-badge <?= $user['availability'] === 'available' ? 'status-available' : 'status-not-available' ?>">
                            <?= $user['availability'] === 'available' ? 'Available' : 'Not Available' ?>
                            <i class="fas fa-<?= $user['availability'] === 'available' ? 'check' : 'times' ?>"></i>
                        </span>
                    </div>
                </div>
                
                <form method="post">
                    <input type="hidden" name="toggle_availability" value="1">
                    <button type="submit" class="btn <?= $user['availability'] === 'available' ? 'btn-danger' : 'btn-success' ?>">
                        <i class="fas fa-<?= $user['availability'] === 'available' ? 'times' : 'check' ?>"></i>
                        <?= $user['availability'] === 'available' ? 'Set Not Available' : 'Set Available' ?>
                    </button>
                </form>
            </div>
        </section>

        <!-- Upcoming Bookings Section -->
        <section class="dashboard-section animate-fade delay-1">
            <h2 class="section-title">
                <i class="fas fa-calendar-alt"></i>
                Upcoming Appointments
            </h2>
            
            <?php if ($upcoming_result && $upcoming_result->num_rows > 0): ?>
                <div class="upcoming-container">
                    <?php while($row = $upcoming_result->fetch_assoc()): ?>
                        <?php if ($row['consumer_completed'] != 1): ?>
                        <div class="upcoming-card animate-fade delay-<?= $row['id'] % 3 ?>">
                            <div class="upcoming-time">
                                <i class="fas fa-clock"></i>
                                <?= date('D, M j, h:i A', strtotime($row['scheduled_time'])) ?>
                            </div>
                            <div class="upcoming-service">
                                <?= $row['service_type'] ?>
                            </div>
                            <p><?= substr($row['description'], 0, 50) ?>...</p>
                            <div class="upcoming-consumer">
                                
                                <span><?= htmlspecialchars($row['consumer_name']) ?></span>
                            </div>
                        </div>
                           <?php endif; ?>
                    <?php endwhile; ?>
                   
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No Upcoming Appointments</h3>
                    <p>You don't have any scheduled services at the moment.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Location Section -->
        <section class="dashboard-section animate-fade delay-2">
            <h2 class="section-title">
                <i class="fas fa-map-marker-alt"></i>
                Your Working Location
            </h2>
            <form method="post" action="update_location.php" class="location-form">
                <div class="form-group">
                    <label for="latitude">Latitude</label>
                    <input type="text" name="latitude" id="latitude" required value="<?= $user['latitude'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label for="longitude">Longitude</label>
                    <input type="text" name="longitude" id="longitude" required value="<?= $user['longitude'] ?? '' ?>">
                </div>
                <div style="grid-column: span 2;">
                    <div id="map"></div>
                </div>
                <button type="submit" class="btn">
                    <i class="fas fa-save"></i> Update Location
                </button>
            </form>
        </section>

        <!-- Recent Bookings Section -->
        <section class="dashboard-section animate-fade delay-3">
            <h2 class="section-title">
                <i class="fas fa-clipboard-list"></i>
                Recent Booking Requests
            </h2>
           <?php if ($result && $result->num_rows > 0): ?>
    <ul class="booking-list">
        <?php while($row = $result->fetch_assoc()): ?>
            <li class="booking-item animate-fade delay-<?= $row['id'] % 3 ?>">
                <div class="booking-header">
                    <div class="booking-consumer">
                        <img src="uploads/<?= htmlspecialchars($row['consumer_photo'] ?? 'default-avatar.png') ?>" alt="Consumer">
                        <div>
                            <div class="booking-service"><?= $row['service_type'] ?></div>
                            <div><?= htmlspecialchars($row['consumer_name']) ?></div>
                        </div>
                    </div>
                    <span class="booking-status status-<?= strtolower($row['status'] ?? '') ?>">
                        <?= ucfirst($row['status'] ?? '') ?>
                    </span>
                </div>

                <div class="booking-meta">
                    <div class="booking-meta-item">
                        <i class="fas fa-calendar-alt"></i>
                        <?= date('M j, Y', strtotime($row['created_at'])) ?>
                    </div>
                    <div class="booking-meta-item">
                        <i class="fas fa-clock"></i>
                        <?= date('h:i A', strtotime($row['created_at'])) ?>
                    </div>
                    <?php if ($row['urgency']): ?>
                        <div class="booking-meta-item">
                            <i class="fas fa-<?= $row['urgency'] == 'urgent' ? 'exclamation-triangle' : 'calendar-check' ?>"></i>
                            <?= ucfirst($row['urgency']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <p><strong>Description:</strong> <?= htmlspecialchars($row['description']) ?></p>
                <p><strong>Address:</strong> <?= htmlspecialchars($row['address']) ?></p>



                <!-- Action Area -->
         <div class="booking-actions">
<?php if ($row['status'] == 'pending'): ?>
    <form method="post" action="update_status.php">
        <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">

        <?php if ($row['urgency'] == 'scheduled'): ?>
            <!-- Show Original Scheduled Time -->
            <div class="form-group">
                <strong>Original Scheduled Time:</strong><br>
                <i class="fas fa-clock"></i>
                <?= date('M j, Y h:i A', strtotime($row['scheduled_time'])) ?>
            </div>

            <!-- Suggest Alternate Time -->
            <div class="form-group" style="width: 100%;">
                <label>Suggest Alternate Time</label>
                <input type="datetime-local" name="alternate_time" class="form-control">
            </div>
        <?php endif; ?>

        <!-- Show Alternate Time & Consumer Response -->
        <?php if (!empty($row['alternate_time'])): ?>
            <div class="mt-2">
                <strong>Suggested Alternate Time:</strong><br>
                <i class="fas fa-clock"></i> <?= date('M j, Y h:i A', strtotime($row['alternate_time'])) ?>
            </div>

            <?php if ($row['consumer_response'] === 'accepted'): ?>
                <div class="alert alert-success mt-2">
                    <i class="fas fa-check-circle"></i> Consumer accepted the alternate time.
                </div>
            <?php elseif ($row['consumer_response'] === 'rejected'): ?>
                <div class="alert alert-danger mt-2">
                    <i class="fas fa-times-circle"></i> Consumer rejected the alternate time.
                </div>
            <?php elseif ($row['consumer_response'] === 'pending'): ?>
                <div class="alert alert-warning mt-2">
                    <i class="fas fa-hourglass-half"></i> Awaiting consumer response to the alternate time.
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Conditional Buttons -->
        <?php if ($row['consumer_response'] === 'rejected'): ?>
            <button class="btn btn-secondary" disabled>
                <i class="fas fa-ban"></i> Cannot Accept (Consumer rejected time)
            </button>
        <?php else: ?>
            <button name="status" value="accepted" class="btn btn-success">
                <i class="fas fa-check"></i> Accept
            </button>
            <button name="status" value="rejected" class="btn btn-danger">
                <i class="fas fa-times"></i> Reject
            </button>
        <?php endif; ?>
    </form>
<?php endif; ?>


    <!-- Show consumer response to alternate time (in any status if alternate_time is present) -->
    <?php if (!empty($row['alternate_time'])): ?>
        <div class="mt-2">
            <strong>Suggested Alternate Time:</strong><br>
            <i class="fas fa-clock"></i> <?= date('M j, Y h:i A', strtotime($row['alternate_time'])) ?>
        </div>

        <?php if ($row['consumer_response'] === 'accepted'): ?>
            <div class="alert alert-success mt-2">
                <i class="fas fa-check-circle"></i> Consumer accepted the alternate time.
            </div>
        <?php elseif ($row['consumer_response'] === 'rejected'): ?>
            <div class="alert alert-danger mt-2">
                <i class="fas fa-times-circle"></i> Consumer rejected the alternate time.
            </div>
        <?php elseif ($row['consumer_response'] === 'pending'): ?>
            <div class="alert alert-warning mt-2">
                <i class="fas fa-hourglass-half"></i> Awaiting consumer response to the alternate time.
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- If booking is accepted -->
    <?php if ($row['status'] == 'accepted' && !$row['consumer_cancelled']): ?>

        <!-- Estimated Cost Input if Not Set -->
        <?php if (empty($row['estimated_cost'])): ?>
            <form method="post" action="update_cost.php">
                <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                <div class="form-group">
                    <label>Enter Estimated Cost</label>
                    <input type="number" step="0.01" name="estimated_cost" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-rupee-sign"></i> Submit Cost
                </button>
            </form>
        <?php else: ?>
            <p><strong>Estimated Cost:</strong> ₹<?= $row['estimated_cost'] ?></p>
        <?php endif; ?>

        <!-- Completion Status -->
        <?php if (!$row['provider_completed']): ?>
            <form method="post" action="mark_completed.php">
                <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-check-circle"></i> Mark as Completed
                </button>
            </form>
        <?php elseif ($row['provider_completed'] && !$row['consumer_completed']): ?>
            <button class="btn btn-info" disabled>
                <i class="fas fa-hourglass-half"></i> Waiting for Consumer Confirmation
            </button>
        <?php elseif ($row['provider_completed'] && $row['consumer_completed']): ?>
            <button class="btn btn-success" disabled>
                <i class="fas fa-wallet"></i> Payment will be transferred
            </button>
        <?php endif; ?>

    <!-- If booking is cancelled or rejected -->
    <?php elseif ($row['status'] == 'rejected' || $row['consumer_cancelled']): ?>
        <button class="btn btn-danger" disabled>
            <i class="fas fa-ban"></i> Booking Cancelled
        </button>
    <?php endif; ?>

</div>

            </li>
        <?php endwhile; ?>
    </ul>

    <a href="all_bookings.php" class="btn" style="width: 100%; margin-top: 20px;">
        <i class="fas fa-list"></i> View All Bookings
    </a>
<?php else: ?>
    <div class="empty-state">
        <i class="fas fa-clipboard"></i>
        <h3>No Booking Requests</h3>
        <p>You haven't received any service requests yet.</p>
    </div>
<?php endif; ?>


    <!-- Floating Action Button -->
    <div class="fab" onclick="window.scrollTo({top: 0, behavior: 'smooth'})">
        <i class="fas fa-arrow-up"></i>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    // Initialize Map with custom icon
    const defaultLat = <?= $user['latitude'] ?? 12.9716 ?>;
    const defaultLng = <?= $user['longitude'] ?? 77.5946 ?>;
    
    const map = L.map('map').setView([defaultLat, defaultLng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Custom icon
    const providerIcon = L.icon({
        iconUrl: 'https://cdn0.iconfinder.com/data/icons/small-n-flat/24/678111-map-marker-512.png',
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -32]
    });

    let marker = L.marker([defaultLat, defaultLng], {
        draggable: true,
        icon: providerIcon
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

    // Add animation to cards on scroll
    document.addEventListener('DOMContentLoaded', function() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.stat-card, .upcoming-card, .booking-item').forEach(card => {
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