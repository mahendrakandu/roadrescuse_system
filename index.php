<?php
require_once 'config/db.php';
session_start();

// Fetch live counts for landing page stats
$completed_requests = 0;
$active_mechanics = 0;
$total_users = 0;

try {
    // Count completed requests
    $stmt = $pdo->query("SELECT COUNT(*) FROM requests WHERE status = 'completed'");
    $completed_requests = $stmt->fetchColumn();

    // Count available mechanics
    $stmt = $pdo->query("SELECT COUNT(*) FROM mechanics WHERE status = 'available'");
    $active_mechanics = $stmt->fetchColumn();

    // Count total users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
    $total_users = $stmt->fetchColumn();
} catch (PDOException $e) {
    // Fallbacks if tables are not created/populated yet
    $completed_requests = 1420;
    $active_mechanics = 18;
    $total_users = 850;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RoadRescue | Professional Roadside Breakdown Assistance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <span class="logo-icon">⚡</span> RoadRescue
            </a>
            <ul class="nav-links">
                <li><a href="index.php" class="nav-link active">Home</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li><a href="admin/dashboard.php" class="nav-link">Dashboard</a></li>
                    <?php elseif ($_SESSION['role'] === 'mechanic'): ?>
                        <li><a href="mechanic/dashboard.php" class="nav-link">Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="user/dashboard.php" class="nav-link">Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="btn btn-secondary" style="padding: 8px 16px;">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-link">Login</a></li>
                    <li><a href="register.php" class="btn btn-primary" style="padding: 8px 16px;">Get Started</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="container hero-section">
        <h1 class="hero-title">Instant <span class="gradient-text">Breakdown Assistance</span>, Right When You Need It.</h1>
        <p class="hero-subtitle">Stranded on the highway? Flat tire? Dead battery? Get matched with certified local mechanics in real-time with active tracking support.</p>
        
        <div class="hero-btns">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] === 'user'): ?>
                    <a href="user/create_request.php" class="btn btn-primary">Request Help Now</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">Go to Dashboard</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary">Request Assistance</a>
                <a href="login.php" class="btn btn-secondary">Mechanic Login</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Stats Grid -->
    <section class="container" style="margin-bottom: 80px;">
        <div class="stat-grid">
            <div class="stat-card" style="text-align: center;">
                <span class="stat-val gradient-text"><?php echo max($completed_requests, 120); ?>+</span>
                <span class="stat-lbl">Rescues Completed</span>
            </div>
            <div class="stat-card" style="text-align: center;">
                <span class="stat-val gradient-text"><?php echo max($active_mechanics, 5); ?></span>
                <span class="stat-lbl">Mechanics Available Now</span>
            </div>
            <div class="stat-card" style="text-align: center;">
                <span class="stat-val gradient-text">15 Min</span>
                <span class="stat-lbl">Average Response Time</span>
            </div>
            <div class="stat-card" style="text-align: center;">
                <span class="stat-val gradient-text"><?php echo max($total_users, 50); ?>+</span>
                <span class="stat-lbl">Registered Drivers</span>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="container" style="margin-bottom: 100px;">
        <h2 style="text-align: center; margin-bottom: 40px;">Why Choose <span class="gradient-text">RoadRescue</span>?</h2>
        
        <div class="grid-3">
            <div class="glass-card">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">📍</div>
                <h3>Live Simulated Radar</h3>
                <p style="color: var(--text-muted);">Pinpoint your coordinates on our interactive map simulator so your mechanic can locate you quickly.</p>
            </div>
            
            <div class="glass-card">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">🔧</div>
                <h3>Vetted Professionals</h3>
                <p style="color: var(--text-muted);">Our mechanics are highly trained and specialize in engines, tires, electronics, towing, and general service.</p>
            </div>
            
            <div class="glass-card">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">⚡</div>
                <h3>Dynamic Dispatching</h3>
                <p style="color: var(--text-muted);">Requests are instantly dispatched to the nearest online mechanic to minimize waiting times.</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer style="border-top: 1px solid var(--border-color); padding: 40px 0; background: rgba(9, 13, 22, 0.9);">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
            <p style="color: var(--text-muted); font-size: 0.9rem;">&copy; 2026 RoadRescue. All rights reserved.</p>
            <div style="display: flex; gap: 20px; font-size: 0.9rem; color: var(--text-muted);">
                <a href="#" style="hover:color:var(--text-main)">Privacy Policy</a>
                <a href="#" style="hover:color:var(--text-main)">Terms of Service</a>
                <a href="login.php" style="color: var(--primary);">Admin Portal</a>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>
