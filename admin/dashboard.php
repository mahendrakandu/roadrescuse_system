<?php
require_once '../config/db.php';
session_start();

// Admin security check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$error = '';
$success = '';

// Fetch stats
$total_drivers = 0;
$total_mechanics = 0;
$active_requests = 0;
$completed_requests = 0;

try {
    $total_drivers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $total_mechanics = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mechanic'")->fetchColumn();
    $active_requests = $pdo->query("SELECT COUNT(*) FROM requests WHERE status IN ('pending', 'accepted', 'en_route')")->fetchColumn();
    $completed_requests = $pdo->query("SELECT COUNT(*) FROM requests WHERE status = 'completed'")->fetchColumn();
} catch (PDOException $e) {
    $error = 'Failed to load system metrics.';
}

// Fetch 5 most recent requests
$recent_requests = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, u.username as driver_name, m.username as mechanic_name
        FROM requests r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN users m ON r.mechanic_id = m.id
        ORDER BY r.created_at DESC
        LIMIT 5
    ");
    $recent_requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to load recent requests log.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | RoadRescue</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container nav-container">
            <a href="../index.php" class="logo">
                <span class="logo-icon">⚡</span> RoadRescue
            </a>
            <ul class="nav-links">
                <li><span style="color: var(--text-muted);">Role: <strong>Administrator</strong></span></li>
                <li><a href="../logout.php" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.85rem;">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Content Layout -->
    <div class="container dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <a href="dashboard.php" class="sidebar-link active">📊 System Metrics</a>
            <a href="manage_users.php" class="sidebar-link">👥 Manage Drivers</a>
            <a href="manage_mechanics.php" class="sidebar-link">🔧 Manage Mechanics</a>
            <a href="manage_requests.php" class="sidebar-link">📋 Rescue Logbook</a>
        </aside>

        <!-- Main Body -->
        <main class="dashboard-content">
            <div>
                <h2 class="gradient-text">Administrator Command Center</h2>
                <p style="color: var(--text-muted);">Monitor platform operational status, adjust staff states, and manage database records.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Metrics Grid -->
            <div class="stat-grid">
                <div class="stat-card">
                    <span class="stat-val gradient-text"><?php echo $total_drivers; ?></span>
                    <span class="stat-lbl">Drivers (Users)</span>
                </div>
                <div class="stat-card">
                    <span class="stat-val gradient-text"><?php echo $total_mechanics; ?></span>
                    <span class="stat-lbl">Active Mechanics</span>
                </div>
                <div class="stat-card" style="border-color: rgba(14, 165, 233, 0.4);">
                    <span class="stat-val gradient-text" style="color: var(--info);"><?php echo $active_requests; ?></span>
                    <span class="stat-lbl">Active Dispatches</span>
                </div>
                <div class="stat-card" style="border-color: rgba(16, 185, 129, 0.4);">
                    <span class="stat-val gradient-text" style="color: var(--success);"><?php echo $completed_requests; ?></span>
                    <span class="stat-lbl">Completed Rescues</span>
                </div>
            </div>

            <!-- Recent Requests Log -->
            <div class="glass-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                    <h3>Recent Breakdown Incidents</h3>
                    <a href="manage_requests.php" class="btn btn-secondary" style="font-size: 0.85rem; padding: 8px 16px;">View Full Logbook</a>
                </div>

                <?php if (count($recent_requests) > 0): ?>
                    <div class="table-responsive">
                        <table class="glass-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Driver</th>
                                    <th>Vehicle Model</th>
                                    <th>Issue Category</th>
                                    <th>Incident Address</th>
                                    <th>Assigned Mechanic</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_requests as $req): ?>
                                    <tr>
                                        <td>#<?php echo $req['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($req['driver_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($req['vehicle_model']); ?></td>
                                        <td><span style="color:var(--secondary); font-weight:500;"><?php echo htmlspecialchars($req['issue_type']); ?></span></td>
                                        <td><span style="font-size: 0.85rem; color: var(--text-muted);"><?php echo htmlspecialchars($req['address']); ?></span></td>
                                        <td>
                                            <?php if ($req['mechanic_name']): ?>
                                                <span style="font-weight:500;"><?php echo htmlspecialchars($req['mechanic_name']); ?></span>
                                            <?php else: ?>
                                                <span style="color: var(--text-muted); font-style: italic;">Unassigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $req['status']; ?>">
                                                <?php echo str_replace('_', ' ', $req['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 0.95rem;">No registered requests yet.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
