<?php
require_once '../config/db.php';
session_start();

// Authentication and Authorization check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mechanic') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// 1. Fetch current mechanic details
try {
    $stmt = $pdo->prepare("SELECT * FROM mechanics WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $mechanic = $stmt->fetch();
    
    // Auto-create mechanic profile if missing
    if (!$mechanic) {
        $stmt = $pdo->prepare("INSERT INTO mechanics (user_id, specialty, status) VALUES (?, 'General Diagnostics', 'offline')");
        $stmt->execute([$user_id]);
        $stmt = $pdo->prepare("SELECT * FROM mechanics WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $mechanic = $stmt->fetch();
    }
} catch (PDOException $e) {
    $error = 'Failed to load mechanic profile.';
}

// 2. Handle Status Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_availability'])) {
    $new_status = $_POST['status_toggle'];
    if (in_array($new_status, ['available', 'busy', 'offline'])) {
        try {
            $stmt = $pdo->prepare("UPDATE mechanics SET status = ? WHERE user_id = ?");
            $stmt->execute([$new_status, $user_id]);
            $mechanic['status'] = $new_status;
            $success = 'Your status has been updated to: ' . ucfirst($new_status);
        } catch (PDOException $e) {
            $error = 'Failed to update status.';
        }
    }
}

// 3. Fetch Active Job (if assigned)
$active_job = null;
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.username as driver_name, u.phone as driver_phone
        FROM requests r
        JOIN users u ON r.user_id = u.id
        WHERE r.mechanic_id = ? AND r.status IN ('accepted', 'en_route')
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $active_job = $stmt->fetch();
} catch (PDOException $e) {
    $error = 'Failed to load active job.';
}

// 4. Fetch Pending Requests (Only if available and doesn't have an active job)
$pending_requests = [];
if ($mechanic && $mechanic['status'] === 'available' && !$active_job) {
    try {
        $stmt = $pdo->prepare("
            SELECT r.*, u.username as driver_name, u.phone as driver_phone
            FROM requests r
            JOIN users u ON r.user_id = u.id
            WHERE r.status = 'pending'
            ORDER BY r.created_at ASC
        ");
        $stmt->execute();
        $pending_requests = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = 'Failed to load pending requests feed.';
    }
}

// 5. Fetch Completed Jobs Count
$jobs_completed = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE mechanic_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $jobs_completed = $stmt->fetchColumn();
} catch (PDOException $e) {}

// 6. Fetch Completed Jobs History
$recent_jobs = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.username as driver_name
        FROM requests r
        JOIN users u ON r.user_id = u.id
        WHERE r.mechanic_id = ? AND r.status = 'completed'
        ORDER BY r.updated_at DESC
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $recent_jobs = $stmt->fetchAll();
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mechanic Dashboard | RoadRescue</title>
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
                <li><span style="color: var(--text-muted);">Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> (Mechanic)</span></li>
                <li><a href="../logout.php" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.85rem;">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Content Layout -->
    <div class="container dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <a href="dashboard.php" class="sidebar-link active">📊 Dashboard</a>
            <a href="../logout.php" class="sidebar-link">🚪 Logout</a>
        </aside>

        <!-- Main Body -->
        <main class="dashboard-content">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h2 class="gradient-text">Mechanic Panel</h2>
                    <p style="color: var(--text-muted);">Toggle your status, accept pending roadside breakdown tickets, and update active service status.</p>
                </div>

                <!-- Status Selector Form -->
                <div class="glass-card" style="padding: 15px 20px; animation: none;">
                    <form method="POST" action="dashboard.php" style="display: flex; align-items: center; gap: 12px;">
                        <input type="hidden" name="update_availability" value="1">
                        <label for="status_toggle" style="font-size: 0.85rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">My Status:</label>
                        <select id="status_toggle" name="status_toggle" class="select-field" style="width: auto; padding: 6px 12px;" onchange="this.form.submit()">
                            <option value="offline" <?php echo $mechanic['status'] === 'offline' ? 'selected' : ''; ?>>🔴 Offline</option>
                            <option value="available" <?php echo $mechanic['status'] === 'available' ? 'selected' : ''; ?>>🟢 Available</option>
                            <option value="busy" <?php echo $mechanic['status'] === 'busy' ? 'selected' : ''; ?>>🟡 Busy</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <span>✓</span> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Stats grid -->
            <div class="stat-grid">
                <div class="stat-card">
                    <span class="stat-val gradient-text">
                        <?php 
                        if ($mechanic['status'] === 'available') echo 'Available';
                        elseif ($mechanic['status'] === 'busy') echo 'Busy';
                        else echo 'Offline';
                        ?>
                    </span>
                    <span class="stat-lbl">Dispatch Status</span>
                </div>
                <div class="stat-card">
                    <span class="stat-val gradient-text"><?php echo $jobs_completed; ?></span>
                    <span class="stat-lbl">Rescues Resolved</span>
                </div>
                <div class="stat-card">
                    <span class="stat-val gradient-text"><?php echo htmlspecialchars($mechanic['specialty']); ?></span>
                    <span class="stat-lbl">My Specialty Role</span>
                </div>
            </div>

            <!-- 1. Active Assigned Job Section -->
            <?php if ($active_job): ?>
                <div class="glass-card" style="border-color: var(--primary);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 20px;">
                        <div>
                            <span class="badge badge-<?php echo $active_job['status']; ?>" style="margin-bottom: 8px;">
                                Active Job: <?php echo str_replace('_', ' ', $active_job['status']); ?>
                            </span>
                            <h3>Rescue Order #<?php echo $active_job['id']; ?></h3>
                            <p style="font-size: 0.9rem; color: var(--text-muted);">Assigned on <?php echo date('M d, Y h:i A', strtotime($active_job['updated_at'])); ?></p>
                        </div>

                        <!-- Status Action Form -->
                        <div style="display:flex; gap:10px;">
                            <form method="POST" action="update_status.php">
                                <input type="hidden" name="request_id" value="<?php echo $active_job['id']; ?>">
                                <?php if ($active_job['status'] === 'accepted'): ?>
                                    <input type="hidden" name="status" value="en_route">
                                    <button type="submit" class="btn btn-primary">Mark as En Route</button>
                                <?php elseif ($active_job['status'] === 'en_route'): ?>
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" class="btn btn-success">Mark as Completed / Resolved</button>
                                <?php endif; ?>
                            </form>

                            <form method="POST" action="update_status.php" onsubmit="return confirm('Cancel this job? This will reset the ticket to pending for other mechanics.');">
                                <input type="hidden" name="request_id" value="<?php echo $active_job['id']; ?>">
                                <input type="hidden" name="status" value="cancelled_by_mechanic">
                                <button type="submit" class="btn btn-danger">Release Job</button>
                            </form>
                        </div>
                    </div>

                    <!-- Details and tracking -->
                    <div class="grid-2">
                        <div>
                            <h4 style="border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Customer Contact & Vehicle</h4>
                            <table style="width:100%; border-collapse:collapse; font-size:0.95rem; margin-bottom: 20px;">
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px 0; color: var(--text-muted);">Customer Driver</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right;"><?php echo htmlspecialchars($active_job['driver_name']); ?></td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px 0; color: var(--text-muted);">Phone Number</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right; color: var(--primary);">📞 <?php echo htmlspecialchars($active_job['driver_phone']); ?></td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px 0; color: var(--text-muted);">Vehicle</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right;"><?php echo htmlspecialchars($active_job['vehicle_model']); ?> (<?php echo htmlspecialchars($active_job['license_plate']); ?>)</td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px 0; color: var(--text-muted);">Breakdown Category</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right;"><?php echo htmlspecialchars($active_job['issue_type']); ?></td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px 0; color: var(--text-muted);">Incident Details</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right; font-style: italic;"><?php echo htmlspecialchars($active_job['description']); ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; color: var(--text-muted);">Location Address</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right;"><?php echo htmlspecialchars($active_job['address']); ?></td>
                                </tr>
                            </table>
                        </div>

                        <!-- Static Map showing routing -->
                        <div>
                            <h4 style="border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Radar Dispatch Routing</h4>
                            <div id="static-tracker-map" class="mock-map" 
                                 data-cust-lat="<?php echo htmlspecialchars($active_job['latitude']); ?>" 
                                 data-cust-lng="<?php echo htmlspecialchars($active_job['longitude']); ?>" 
                                 data-status="<?php echo htmlspecialchars($active_job['status']); ?>">
                                <div class="map-grid-overlay"></div>
                                <div class="map-radar-ring"></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- 2. Pending Request Board (Only visible if Available) -->
                <div class="glass-card">
                    <h3 style="margin-bottom: 10px;">Pending Dispatch Requests</h3>
                    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 20px;">
                        <?php if ($mechanic['status'] === 'available'): ?>
                            Accept active road emergency calls below to begin service.
                        <?php else: ?>
                            <span style="color: var(--danger)">● Offline mode active.</span> Toggle your status to "Available" above to receive dispatch requests.
                        <?php endif; ?>
                    </p>

                    <?php if ($mechanic['status'] === 'available'): ?>
                        <?php if (count($pending_requests) > 0): ?>
                            <div class="table-responsive">
                                <table class="glass-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Driver Name</th>
                                            <th>Vehicle Model</th>
                                            <th>Issue</th>
                                            <th>Address</th>
                                            <th>Filed Date</th>
                                            <th style="text-align: right;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_requests as $preq): ?>
                                            <tr>
                                                <td>#<?php echo $preq['id']; ?></td>
                                                <td><?php echo htmlspecialchars($preq['driver_name']); ?></td>
                                                <td><?php echo htmlspecialchars($preq['vehicle_model']); ?></td>
                                                <td><span style="color: var(--secondary); font-weight: 500;"><?php echo htmlspecialchars($preq['issue_type']); ?></span></td>
                                                <td><span style="font-size: 0.85rem; color: var(--text-muted);"><?php echo htmlspecialchars($preq['address']); ?></span></td>
                                                <td><?php echo date('h:i A', strtotime($preq['created_at'])); ?></td>
                                                <td style="text-align: right;">
                                                    <form method="POST" action="accept_request.php">
                                                        <input type="hidden" name="request_id" value="<?php echo $preq['id']; ?>">
                                                        <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.85rem;">Accept Job</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; padding: 30px 0;">
                                <span style="font-size: 2.2rem; animation: pulseMarker 2s infinite;">📡</span>
                                <p style="color: var(--text-muted); margin-top: 15px; font-size: 0.95rem;">No pending breakdown calls in your area. Monitoring radio feeds...</p>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Historical Job Feed -->
            <div class="glass-card">
                <h3 style="margin-bottom: 20px;">My Resolved Rescues</h3>
                <?php if (count($recent_jobs) > 0): ?>
                    <div class="table-responsive">
                        <table class="glass-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Driver Name</th>
                                    <th>Vehicle Details</th>
                                    <th>Issue Category</th>
                                    <th>Address</th>
                                    <th>Resolved Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_jobs as $job): ?>
                                    <tr>
                                        <td>#<?php echo $job['id']; ?></td>
                                        <td><?php echo htmlspecialchars($job['driver_name']); ?></td>
                                        <td><?php echo htmlspecialchars($job['vehicle_model']); ?> (<?php echo htmlspecialchars($job['license_plate']); ?>)</td>
                                        <td><?php echo htmlspecialchars($job['issue_type']); ?></td>
                                        <td><span style="font-size: 0.85rem; color: var(--text-muted);"><?php echo htmlspecialchars($job['address']); ?></span></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($job['updated_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 0.95rem;">No resolved tickets logged.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
