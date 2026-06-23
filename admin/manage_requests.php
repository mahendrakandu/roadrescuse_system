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
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Handle Delete Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_request_id'])) {
    $delete_id = intval($_POST['delete_request_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM requests WHERE id = ?");
        $stmt->execute([$delete_id]);
        if ($stmt->rowCount() > 0) {
            $success = 'Breakdown request record deleted successfully.';
        } else {
            $error = 'Request record not found.';
        }
    } catch (PDOException $e) {
        $error = 'Failed to delete request record.';
    }
}

// Handle Force Assign Mechanic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_request_id'])) {
    $req_id = intval($_POST['assign_request_id']);
    $mechanic_id = intval($_POST['mechanic_id']);

    try {
        $pdo->beginTransaction();

        if ($mechanic_id === 0) {
            // Unassign request: set mechanic_id to NULL and request status back to 'pending'
            // But we must also verify if the previous mechanic was set to busy, we may need to make them available.
            // Let's first fetch the previous mechanic
            $stmt = $pdo->prepare("SELECT mechanic_id FROM requests WHERE id = ?");
            $stmt->execute([$req_id]);
            $prev_mech_id = $stmt->fetchColumn();

            if ($prev_mech_id) {
                $stmt = $pdo->prepare("UPDATE mechanics SET status = 'available' WHERE user_id = ?");
                $stmt->execute([$prev_mech_id]);
            }

            $stmt = $pdo->prepare("UPDATE requests SET mechanic_id = NULL, status = 'pending' WHERE id = ?");
            $stmt->execute([$req_id]);
            $success = 'Request unassigned successfully. Ticket status reset to Pending.';
        } else {
            // Assign request: set mechanic_id, request status to 'accepted'
            // Set mechanic status to 'busy'
            $stmt = $pdo->prepare("UPDATE requests SET mechanic_id = ?, status = 'accepted' WHERE id = ?");
            $stmt->execute([$mechanic_id, $req_id]);

            $stmt = $pdo->prepare("UPDATE mechanics SET status = 'busy' WHERE user_id = ?");
            $stmt->execute([$mechanic_id]);

            $success = 'Mechanic successfully assigned to breakdown request.';
        }

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = 'Failed to assign mechanic to request.';
    }
}

// Fetch all available/busy mechanics for assignment dropdown
$all_mechanics = [];
try {
    $stmt = $pdo->query("
        SELECT u.id, u.username, m.specialty, m.status
        FROM users u
        JOIN mechanics m ON u.id = m.user_id
        WHERE u.role = 'mechanic'
        ORDER BY u.username ASC
    ");
    $all_mechanics = $stmt->fetchAll();
} catch (PDOException $e) {}

// Fetch requests based on filter
$requests = [];
try {
    $query = "
        SELECT r.*, u.username as driver_name, u.phone as driver_phone, m.username as mechanic_name
        FROM requests r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN users m ON r.mechanic_id = m.id
    ";
    
    $params = [];
    if (in_array($status_filter, ['pending', 'accepted', 'en_route', 'completed', 'cancelled'])) {
        $query .= " WHERE r.status = ?";
        $params[] = $status_filter;
    }
    
    $query .= " ORDER BY r.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to load requests logbook.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rescue Logbook | RoadRescue</title>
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
            <a href="dashboard.php" class="sidebar-link">📊 System Metrics</a>
            <a href="manage_users.php" class="sidebar-link">👥 Manage Drivers</a>
            <a href="manage_mechanics.php" class="sidebar-link">🔧 Manage Mechanics</a>
            <a href="manage_requests.php" class="sidebar-link active">📋 Rescue Logbook</a>
        </aside>

        <!-- Main Body -->
        <main class="dashboard-content">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h2 class="gradient-text">Rescue Ticket Logbook</h2>
                    <p style="color: var(--text-muted);">Monitor incidents, reassign mechanical staff, and wipe archived tickets.</p>
                </div>

                <!-- Filter Form -->
                <form method="GET" action="manage_requests.php" style="display: flex; gap: 10px; align-items: center;">
                    <label for="status" style="font-size: 0.9rem; color: var(--text-muted); font-weight: 600;">Status:</label>
                    <select id="status" name="status" class="select-field" style="width: auto; padding: 8px 16px;" onchange="this.form.submit()">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Incidents</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="accepted" <?php echo $status_filter === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                        <option value="en_route" <?php echo $status_filter === 'en_route' ? 'selected' : ''; ?>>En Route</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </form>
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

            <!-- Requests Table -->
            <div class="glass-card">
                <?php if (count($requests) > 0): ?>
                    <div class="table-responsive">
                        <table class="glass-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Driver (Contact)</th>
                                    <th>Vehicle Details</th>
                                    <th>Issue Category</th>
                                    <th>Coordinates & Address</th>
                                    <th>Roster Assignment</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Action Control</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $req): ?>
                                    <tr>
                                        <td>#<?php echo $req['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($req['driver_name']); ?></strong><br>
                                            <span style="font-size: 0.8rem; color: var(--text-muted);">📞 <?php echo htmlspecialchars($req['driver_phone']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($req['vehicle_model']); ?> (<code><?php echo htmlspecialchars($req['license_plate']); ?></code>)</td>
                                        <td><span style="color:var(--secondary); font-weight:500;"><?php echo htmlspecialchars($req['issue_type']); ?></span></td>
                                        <td>
                                            <span style="font-size: 0.85rem;">Lat: <?php echo htmlspecialchars($req['latitude']); ?>, Lng: <?php echo htmlspecialchars($req['longitude']); ?></span><br>
                                            <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($req['address']); ?></span>
                                        </td>
                                        
                                        <!-- Reassignment Form -->
                                        <td>
                                            <?php if ($req['status'] !== 'completed' && $req['status'] !== 'cancelled'): ?>
                                                <form method="POST" action="manage_requests.php" style="display:flex; gap:5px; align-items:center;">
                                                    <input type="hidden" name="assign_request_id" value="<?php echo $req['id']; ?>">
                                                    <select name="mechanic_id" class="select-field" style="padding: 6px 10px; font-size: 0.85rem; width: auto;" required>
                                                        <option value="0">-- Unassigned --</option>
                                                        <?php foreach ($all_mechanics as $m): ?>
                                                            <?php 
                                                            // Highlight if currently assigned
                                                            $selected = ($req['mechanic_name'] === $m['username']) ? 'selected' : '';
                                                            // Show availability
                                                            $lbl = $m['username'] . ' (' . $m['specialty'] . ') - ' . ucfirst($m['status']);
                                                            ?>
                                                            <option value="<?php echo $m['id']; ?>" <?php echo $selected; ?>>
                                                                <?php echo htmlspecialchars($lbl); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn btn-secondary" style="padding: 6px 10px; font-size: 0.85rem;">Assign</button>
                                                </form>
                                            <?php else: ?>
                                                <span style="font-weight:500; color:var(--text-muted);"><?php echo $req['mechanic_name'] ? htmlspecialchars($req['mechanic_name']) : 'N/A'; ?></span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <span class="badge badge-<?php echo $req['status']; ?>">
                                                <?php echo str_replace('_', ' ', $req['status']); ?>
                                            </span>
                                        </td>
                                        <td style="text-align: right;">
                                            <form method="POST" action="manage_requests.php" onsubmit="return confirm('WARNING: Are you sure you want to permanently delete this request incident record?');">
                                                <input type="hidden" name="delete_request_id" value="<?php echo $req['id']; ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.8rem;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 0.95rem; text-align: center; padding: 30px 0;">No roadside incident tickets logged.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
