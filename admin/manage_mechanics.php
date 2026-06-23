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

// Handle Delete Mechanic request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_mechanic_id'])) {
    $delete_id = intval($_POST['delete_mechanic_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'mechanic'");
        $stmt->execute([$delete_id]);
        if ($stmt->rowCount() > 0) {
            $success = 'Mechanic profile removed successfully.';
        } else {
            $error = 'Mechanic profile not found or could not be deleted.';
        }
    } catch (PDOException $e) {
        $error = 'Failed to delete mechanic record.';
    }
}

// Handle Update Specialty/Status request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_mechanic_id'])) {
    $mech_id = intval($_POST['update_mechanic_id']);
    $specialty = trim($_POST['specialty']);
    $status = $_POST['status'];

    if (empty($specialty) || !in_array($status, ['available', 'busy', 'offline'])) {
        $error = 'Invalid specialty or status selection.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE mechanics SET specialty = ?, status = ? WHERE user_id = ?");
            $stmt->execute([$specialty, $status, $mech_id]);
            $success = 'Mechanic record updated successfully.';
        } catch (PDOException $e) {
            $error = 'Failed to update mechanic record details.';
        }
    }
}

// Fetch all mechanics
$mechanics = [];
try {
    $stmt = $pdo->query("
        SELECT u.id, u.username, u.email, u.phone, m.specialty, m.status, u.created_at
        FROM users u
        JOIN mechanics m ON u.id = m.user_id
        WHERE u.role = 'mechanic'
        ORDER BY u.created_at DESC
    ");
    $mechanics = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to retrieve mechanic records.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Mechanics | RoadRescue</title>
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
            <a href="manage_mechanics.php" class="sidebar-link active">🔧 Manage Mechanics</a>
            <a href="manage_requests.php" class="sidebar-link">📋 Rescue Logbook</a>
        </aside>

        <!-- Main Body -->
        <main class="dashboard-content">
            <div>
                <h2 class="gradient-text">Manage Mechanical Staff</h2>
                <p style="color: var(--text-muted);">Coordinate active mechanic rosters, update specialties, toggle status overlays, and audit logs.</p>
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

            <!-- Mechanics Table -->
            <div class="glass-card">
                <?php if (count($mechanics) > 0): ?>
                    <div class="table-responsive">
                        <table class="glass-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Contact Info</th>
                                    <th>Specialty Specialty</th>
                                    <th>Roster Status</th>
                                    <th style="text-align: right;">Action Control</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mechanics as $mech): ?>
                                    <tr>
                                        <td>#<?php echo $mech['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($mech['username']); ?></strong></td>
                                        <td>
                                            <span style="font-size: 0.9rem;"><?php echo htmlspecialchars($mech['email']); ?></span><br>
                                            <span style="font-size: 0.8rem; color: var(--text-muted);">📞 <?php echo htmlspecialchars($mech['phone']); ?></span>
                                        </td>
                                        
                                        <!-- Inline update form -->
                                        <form method="POST" action="manage_mechanics.php">
                                            <input type="hidden" name="update_mechanic_id" value="<?php echo $mech['id']; ?>">
                                            <td>
                                                <select name="specialty" class="select-field" style="padding: 6px 10px; font-size: 0.85rem; width: auto;" required>
                                                    <option value="General Diagnostics" <?php echo $mech['specialty'] === 'General Diagnostics' ? 'selected' : ''; ?>>General Diagnostics</option>
                                                    <option value="Engine Repair" <?php echo $mech['specialty'] === 'Engine Repair' ? 'selected' : ''; ?>>Engine Repair</option>
                                                    <option value="Tire & Wheel Services" <?php echo $mech['specialty'] === 'Tire & Wheel Services' ? 'selected' : ''; ?>>Tire & Wheel Services</option>
                                                    <option value="Electrical Systems" <?php echo $mech['specialty'] === 'Electrical Systems' ? 'selected' : ''; ?>>Electrical Systems</option>
                                                    <option value="Brake Systems" <?php echo $mech['specialty'] === 'Brake Systems' ? 'selected' : ''; ?>>Brake Systems</option>
                                                    <option value="Towing Assistance" <?php echo $mech['specialty'] === 'Towing Assistance' ? 'selected' : ''; ?>>Towing Assistance</option>
                                                </select>
                                            </td>
                                            <td>
                                                <select name="status" class="select-field" style="padding: 6px 10px; font-size: 0.85rem; width: auto;" required>
                                                    <option value="offline" <?php echo $mech['status'] === 'offline' ? 'selected' : ''; ?>>🔴 Offline</option>
                                                    <option value="available" <?php echo $mech['status'] === 'available' ? 'selected' : ''; ?>>🟢 Available</option>
                                                    <option value="busy" <?php echo $mech['status'] === 'busy' ? 'selected' : ''; ?>>&#128993; Busy</option>
                                                </select>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <button type="submit" class="btn btn-success" style="padding: 6px 12px; font-size: 0.8rem; margin-right: 5px;">Save</button>
                                        </form>
                                                <form method="POST" action="manage_mechanics.php" style="display:inline;" onsubmit="return confirm('WARNING: Are you sure you want to permanently delete this mechanic and all their job associations?');">
                                                    <input type="hidden" name="delete_mechanic_id" value="<?php echo $mech['id']; ?>">
                                                    <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.8rem;">Delete</button>
                                                </form>
                                            </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 0.95rem; text-align: center; padding: 30px 0;">No registered mechanics found.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
