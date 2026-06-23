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

// Handle Delete User request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    $delete_id = intval($_POST['delete_user_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
        $stmt->execute([$delete_id]);
        if ($stmt->rowCount() > 0) {
            $success = 'Driver record deleted successfully.';
        } else {
            $error = 'Driver record not found or could not be deleted.';
        }
    } catch (PDOException $e) {
        $error = 'Failed to delete driver record due to database constraints.';
    }
}

// Fetch all drivers
$drivers = [];
try {
    $stmt = $pdo->query("SELECT id, username, email, phone, created_at FROM users WHERE role = 'user' ORDER BY created_at DESC");
    $drivers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to fetch driver records.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Drivers | RoadRescue</title>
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
            <a href="manage_users.php" class="sidebar-link active">👥 Manage Drivers</a>
            <a href="manage_mechanics.php" class="sidebar-link">🔧 Manage Mechanics</a>
            <a href="manage_requests.php" class="sidebar-link">📋 Rescue Logbook</a>
        </aside>

        <!-- Main Body -->
        <main class="dashboard-content">
            <div>
                <h2 class="gradient-text">Manage Driver Profiles</h2>
                <p style="color: var(--text-muted);">Audit registered driver particulars and remove inactive accounts.</p>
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

            <!-- Table of Drivers -->
            <div class="glass-card">
                <?php if (count($drivers) > 0): ?>
                    <div class="table-responsive">
                        <table class="glass-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email Address</th>
                                    <th>Phone Number</th>
                                    <th>Registered Date</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($drivers as $driver): ?>
                                    <tr>
                                        <td>#<?php echo $driver['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($driver['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($driver['email']); ?></td>
                                        <td><?php echo htmlspecialchars($driver['phone']); ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($driver['created_at'])); ?></td>
                                        <td style="text-align: right;">
                                            <form method="POST" action="manage_users.php" onsubmit="return confirm('WARNING: Are you sure you want to permanently delete this driver and all their request history?');">
                                                <input type="hidden" name="delete_user_id" value="<?php echo $driver['id']; ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.8rem;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 0.95rem; text-align: center; padding: 30px 0;">No registered drivers found in the system database.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
