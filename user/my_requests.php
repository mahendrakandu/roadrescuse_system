<?php
require_once '../config/db.php';
session_start();

// Authentication check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Fetch requests with mechanic details
try {
    $query = "
        SELECT r.*, u.username as mechanic_name, u.phone as mechanic_phone
        FROM requests r
        LEFT JOIN users u ON r.mechanic_id = u.id
        WHERE r.user_id = ?
    ";
    
    $params = [$user_id];
    
    if (in_array($status_filter, ['pending', 'accepted', 'en_route', 'completed', 'cancelled'])) {
        $query .= " AND r.status = ?";
        $params[] = $status_filter;
    }
    
    $query .= " ORDER BY r.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to load requests.';
    $requests = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests | RoadRescue</title>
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
            <a href="dashboard.php" class="sidebar-link">📊 Dashboard</a>
            <a href="create_request.php" class="sidebar-link">➕ Request Rescue</a>
            <a href="my_requests.php" class="sidebar-link active">📁 My Requests</a>
        </aside>

        <!-- Main Body -->
        <main class="dashboard-content">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h2 class="gradient-text">Breakdown History Logs</h2>
                    <p style="color: var(--text-muted);">Review and audit all your roadside assistance request tickets.</p>
                </div>
                
                <!-- Filter form -->
                <form method="GET" action="my_requests.php" style="display: flex; gap: 10px; align-items: center;">
                    <label for="status" style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">Filter:</label>
                    <select id="status" name="status" class="select-field" style="width: auto; padding: 8px 16px;" onchange="this.form.submit()">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Tickets</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="accepted" <?php echo $status_filter === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                        <option value="en_route" <?php echo $status_filter === 'en_route' ? 'selected' : ''; ?>>En Route</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </form>
            </div>

            <!-- Table -->
            <div class="glass-card">
                <?php if (count($requests) > 0): ?>
                    <div class="table-responsive">
                        <table class="glass-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Vehicle Model</th>
                                    <th>License Plate</th>
                                    <th>Breakdown Type</th>
                                    <th>Incident Address</th>
                                    <th>Date Filed</th>
                                    <th>Mechanic Assigned</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $req): ?>
                                    <tr>
                                        <td>#<?php echo $req['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($req['vehicle_model']); ?></strong></td>
                                        <td><code><?php echo htmlspecialchars($req['license_plate']); ?></code></td>
                                        <td><?php echo htmlspecialchars($req['issue_type']); ?></td>
                                        <td><span style="font-size: 0.85rem; color: var(--text-muted);"><?php echo htmlspecialchars($req['address']); ?></span></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($req['created_at'])); ?></td>
                                        <td>
                                            <?php if ($req['mechanic_name']): ?>
                                                <span style="font-weight: 500;"><?php echo htmlspecialchars($req['mechanic_name']); ?></span><br>
                                                <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($req['mechanic_phone']); ?></span>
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
                    <div style="text-align: center; padding: 40px 0;">
                        <span style="font-size: 2.5rem;">📂</span>
                        <p style="color: var(--text-muted); margin-top: 15px;">No requests found matching your filter selection.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
