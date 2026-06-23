<?php
require_once '../config/db.php';
session_start();

// Authentication and Authorization check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_request_id'])) {
    $cancel_id = intval($_POST['cancel_request_id']);
    try {
        $stmt = $pdo->prepare("UPDATE requests SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status IN ('pending', 'accepted', 'en_route')");
        $stmt->execute([$cancel_id, $user_id]);
        if ($stmt->rowCount() > 0) {
            $success = 'Breakdown request cancelled successfully.';
        } else {
            $error = 'Unable to cancel this request (it may have already been resolved).';
        }
    } catch (PDOException $e) {
        $error = 'An error occurred. Please try again.';
    }
}

// Fetch Active Request (if any)
$active_request = null;
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.username as mechanic_name, u.phone as mechanic_phone, m.specialty as mechanic_specialty
        FROM requests r
        LEFT JOIN users u ON r.mechanic_id = u.id
        LEFT JOIN mechanics m ON u.id = m.user_id
        WHERE r.user_id = ? AND r.status IN ('pending', 'accepted', 'en_route')
        ORDER BY r.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $active_request = $stmt->fetch();
} catch (PDOException $e) {
    $error = 'Database error occurred while retrieving active requests.';
}

// Fetch past requests count
$total_rescues = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_rescues = $stmt->fetchColumn();
} catch (PDOException $e) {}

// Fetch recent 3 historical requests
$recent_requests = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.username as mechanic_name 
        FROM requests r 
        LEFT JOIN users u ON r.mechanic_id = u.id 
        WHERE r.user_id = ? AND r.status IN ('completed', 'cancelled') 
        ORDER BY r.created_at DESC 
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $recent_requests = $stmt->fetchAll();
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard | RoadRescue</title>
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
                <li><span style="color: var(--text-muted);">Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span></li>
                <li><a href="../logout.php" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.85rem;">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Content Layout -->
    <div class="container dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <a href="dashboard.php" class="sidebar-link active">📊 Dashboard</a>
            <a href="create_request.php" class="sidebar-link">➕ Request Rescue</a>
            <a href="my_requests.php" class="sidebar-link">📁 My Requests</a>
        </aside>

        <!-- Main Body -->
        <main class="dashboard-content">
            <div>
                <h2 class="gradient-text">Driver Dashboard</h2>
                <p style="color: var(--text-muted);">Manage your active requests and monitor rescue services in real-time.</p>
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

            <!-- Active Breakdown Request Tracker -->
            <?php if ($active_request): ?>
                <div class="glass-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 15px;">
                        <div>
                            <span class="badge badge-<?php echo $active_request['status']; ?>" style="margin-bottom: 8px;">
                                Active: <?php echo str_replace('_', ' ', $active_request['status']); ?>
                            </span>
                            <h3>Rescue Request ID #<?php echo $active_request['id']; ?></h3>
                            <p style="font-size: 0.9rem; color: var(--text-muted);">Filed on <?php echo date('M d, Y h:i A', strtotime($active_request['created_at'])); ?></p>
                        </div>
                        <form method="POST" action="dashboard.php" onsubmit="return confirm('Are you sure you want to cancel this assistance request?');">
                            <input type="hidden" name="cancel_request_id" value="<?php echo $active_request['id']; ?>">
                            <button type="submit" class="btn btn-danger">Cancel Request</button>
                        </form>
                    </div>

                    <!-- Progress Stepper -->
                    <?php
                    $status = $active_request['status'];
                    $step_class = ['pending' => 1, 'accepted' => 2, 'en_route' => 3, 'completed' => 4];
                    $current_step = isset($step_class[$status]) ? $step_class[$status] : 1;
                    $progress_pct = (($current_step - 1) / 3) * 100;
                    ?>
                    <div class="stepper">
                        <div class="stepper-progress" style="width: <?php echo $progress_pct; ?>%;"></div>
                        <div class="step <?php echo $current_step >= 1 ? ($current_step > 1 ? 'completed' : 'active') : ''; ?>">
                            <div class="step-icon">1</div>
                            <div class="step-label">Dispatched</div>
                        </div>
                        <div class="step <?php echo $current_step >= 2 ? ($current_step > 2 ? 'completed' : 'active') : ''; ?>">
                            <div class="step-icon">2</div>
                            <div class="step-label">Accepted</div>
                        </div>
                        <div class="step <?php echo $current_step >= 3 ? ($current_step > 3 ? 'completed' : 'active') : ''; ?>">
                            <div class="step-icon">3</div>
                            <div class="step-label">En Route</div>
                        </div>
                        <div class="step <?php echo $current_step >= 4 ? ($current_step > 4 ? 'completed' : 'active') : ''; ?>">
                            <div class="step-icon">4</div>
                            <div class="step-label">Resolved</div>
                        </div>
                    </div>

                    <!-- Layout: Details & Map -->
                    <div class="grid-2" style="margin-top: 30px;">
                        <div>
                            <h4 style="border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Breakdown Details</h4>
                            <table style="width:100%; border-collapse:collapse; font-size:0.95rem; margin-bottom: 20px;">
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px 0; color: var(--text-muted);">Vehicle</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right;"><?php echo htmlspecialchars($active_request['vehicle_model']); ?> (<?php echo htmlspecialchars($active_request['license_plate']); ?>)</td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px 0; color: var(--text-muted);">Issue Category</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right;"><?php echo htmlspecialchars($active_request['issue_type']); ?></td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px 0; color: var(--text-muted);">Description</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right; font-style: italic;"><?php echo htmlspecialchars($active_request['description']); ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; color: var(--text-muted);">Address Location</td>
                                    <td style="padding: 10px 0; font-weight: 500; text-align: right;"><?php echo htmlspecialchars($active_request['address']); ?></td>
                                </tr>
                            </table>

                            <?php if ($active_request['mechanic_id']): ?>
                                <h4 style="border-bottom: 1px solid var(--border-color); padding-bottom: 8px; margin-top: 20px;">Assigned Mechanic</h4>
                                <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: 8px; padding: 12px 16px; margin-top: 10px;">
                                    <p style="font-weight: 600; font-size: 1.05rem;"><?php echo htmlspecialchars($active_request['mechanic_name']); ?></p>
                                    <p style="font-size: 0.85rem; color: var(--secondary); font-weight: 500;"><?php echo htmlspecialchars($active_request['mechanic_specialty']); ?></p>
                                    <p style="font-size: 0.9rem; margin-top: 8px; color: var(--text-muted);">📞 <?php echo htmlspecialchars($active_request['mechanic_phone']); ?></p>
                                </div>
                            <?php else: ?>
                                <div style="background: rgba(245,158,11,0.05); border: 1px solid rgba(245,158,11,0.15); border-radius: 8px; padding: 15px; margin-top: 20px; display: flex; align-items: center; gap: 10px;">
                                    <span style="font-size: 1.5rem; animation: pulseMarker 1.5s infinite;">⏳</span>
                                    <p style="font-size: 0.9rem; color: var(--text-muted);">Searching for available mechanics in your area. Please stay put...</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Animated Radar Simulator -->
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <h4 style="border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Live Dispatch Tracking</h4>
                            <div id="static-tracker-map" class="mock-map" 
                                 data-cust-lat="<?php echo htmlspecialchars($active_request['latitude']); ?>" 
                                 data-cust-lng="<?php echo htmlspecialchars($active_request['longitude']); ?>" 
                                 data-status="<?php echo htmlspecialchars($active_request['status']); ?>">
                                <div class="map-grid-overlay"></div>
                                <div class="map-radar-ring"></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- No Active Request -->
                <div class="glass-card" style="text-align: center; padding: 50px 30px;">
                    <div style="font-size: 3.5rem; margin-bottom: 20px;">🛡️</div>
                    <h3>No Active Requests</h3>
                    <p style="color: var(--text-muted); max-width: 500px; margin: 0 auto 30px;">Your vehicle status is currently secure. If you have broken down or require mechanical assistance, submit a new rescue ticket.</p>
                    <a href="create_request.php" class="btn btn-primary">File a Breakdown Ticket</a>
                </div>
            <?php endif; ?>

            <!-- Historical Snapshot -->
            <div class="glass-card">
                <h3 style="margin-bottom: 20px;">Recent Activity Logs</h3>
                <?php if (count($recent_requests) > 0): ?>
                    <div class="table-responsive">
                        <table class="glass-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Vehicle Details</th>
                                    <th>Issue Category</th>
                                    <th>Resolved By</th>
                                    <th>Completed At</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_requests as $req): ?>
                                    <tr>
                                        <td>#<?php echo $req['id']; ?></td>
                                        <td><?php echo htmlspecialchars($req['vehicle_model']); ?> (<?php echo htmlspecialchars($req['license_plate']); ?>)</td>
                                        <td><?php echo htmlspecialchars($req['issue_type']); ?></td>
                                        <td><?php echo $req['mechanic_name'] ? htmlspecialchars($req['mechanic_name']) : '<em style="color:var(--text-muted)">Unassigned</em>'; ?></td>
                                        <td><?php echo date('M d, h:i A', strtotime($req['updated_at'])); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $req['status']; ?>">
                                                <?php echo $req['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 0.95rem;">No historical breakdown logs found.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
