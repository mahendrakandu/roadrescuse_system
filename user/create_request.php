<?php
require_once '../config/db.php';
session_start();

// Authentication check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if user already has an active breakdown request
try {
    $stmt = $pdo->prepare("SELECT id FROM requests WHERE user_id = ? AND status IN ('pending', 'accepted', 'en_route') LIMIT 1");
    $stmt->execute([$user_id]);
    if ($stmt->fetch()) {
        $_SESSION['error_message'] = 'You already have an active breakdown request. You must resolve or cancel it before filing a new one.';
        header('Location: dashboard.php');
        exit;
    }
} catch (PDOException $e) {
    $error = 'Database check failed. Please try again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_model = trim($_POST['vehicle_model']);
    $license_plate = trim($_POST['license_plate']);
    $issue_type = $_POST['issue_type'];
    $description = trim($_POST['description']);
    $address = trim($_POST['address']);
    $latitude = trim($_POST['latitude']);
    $longitude = trim($_POST['longitude']);

    if (empty($vehicle_model) || empty($license_plate) || empty($issue_type) || empty($description) || empty($address) || empty($latitude) || empty($longitude)) {
        $error = 'All fields, including simulated map location coordinates, are required.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO requests (user_id, vehicle_model, license_plate, issue_type, description, address, latitude, longitude, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$user_id, $vehicle_model, $license_plate, $issue_type, $description, $address, $latitude, $longitude]);
            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Failed to submit request. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Rescue | RoadRescue</title>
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
            <a href="create_request.php" class="sidebar-link active">➕ Request Rescue</a>
            <a href="my_requests.php" class="sidebar-link">📁 My Requests</a>
        </aside>

        <!-- Main Body -->
        <main class="dashboard-content">
            <div>
                <h2 class="gradient-text">File Breakdown Ticket</h2>
                <p style="color: var(--text-muted);">Provide your vehicle particulars and lock your position coordinates to summon immediate help.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="glass-card">
                <form method="POST" action="create_request.php">
                    <div class="grid-2">
                        <!-- Left inputs column -->
                        <div>
                            <h3 style="border-bottom: 1px solid var(--border-color); padding-bottom: 8px; margin-bottom: 20px;">Vehicle & Issue</h3>

                            <div class="form-group">
                                <label for="vehicle_model">Vehicle Make / Model</label>
                                <input type="text" id="vehicle_model" name="vehicle_model" class="input-field" required placeholder="e.g. Tesla Model 3 (Blue)" value="<?php echo isset($_POST['vehicle_model']) ? htmlspecialchars($_POST['vehicle_model']) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="license_plate">License Plate Number</label>
                                <input type="text" id="license_plate" name="license_plate" class="input-field" required placeholder="e.g. 7XYZ54" value="<?php echo isset($_POST['license_plate']) ? htmlspecialchars($_POST['license_plate']) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="issue_type">Breakdown Category</label>
                                <select id="issue_type" name="issue_type" class="select-field" required>
                                    <option value="">-- Choose Issue --</option>
                                    <option value="Engine Overheating" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] === 'Engine Overheating') ? 'selected' : ''; ?>>Engine Overheating / Stall</option>
                                    <option value="Flat Tire" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] === 'Flat Tire') ? 'selected' : ''; ?>>Flat Tire</option>
                                    <option value="Dead Battery" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] === 'Dead Battery') ? 'selected' : ''; ?>>Dead Battery / Electrical</option>
                                    <option value="Out of Fuel" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] === 'Out of Fuel') ? 'selected' : ''; ?>>Out of Fuel / Fluids</option>
                                    <option value="Brake Failure" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] === 'Brake Failure') ? 'selected' : ''; ?>>Brake Failure</option>
                                    <option value="Towing Service" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] === 'Towing Service') ? 'selected' : ''; ?>>Towing Assistance Required</option>
                                    <option value="Accident Recovery" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] === 'Accident Recovery') ? 'selected' : ''; ?>>Accident Recovery</option>
                                    <option value="Other" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] === 'Other') ? 'selected' : ''; ?>>Other Mechanical Issue</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="description">Detailed Description of Symptoms</label>
                                <textarea id="description" name="description" class="textarea-field" rows="4" required placeholder="Describe what happened (e.g. white smoke rising from radiator, loud squealing noises, nail stuck in tire)..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                            </div>
                        </div>

                        <!-- Right coordinates column -->
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <h3 style="border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Simulated Radar Coordinates</h3>
                            
                            <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.4;">
                                Click on the radar grid area below to simulate locking in your vehicle's physical location. The system will record the coordinates.
                            </p>

                            <!-- Interactive Radar Grid -->
                            <div id="interactive-map" class="mock-map">
                                <div class="map-grid-overlay"></div>
                                <div class="map-radar-ring"></div>
                                <div class="map-info-box" style="bottom: 16px; right: 16px;">
                                    <strong>Radar Grid Mode</strong><br>Click anywhere to select coordinates.
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address">Approximate Address or Landmark</label>
                                <input type="text" id="address" name="address" class="input-field" required placeholder="e.g. Mile Marker 45, Highway 101 North" value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
                            </div>

                            <div class="grid-2">
                                <div class="form-group">
                                    <label for="latitude">Latitude</label>
                                    <input type="text" id="latitude" name="latitude" class="input-field" readonly required placeholder="Click map to lock" value="<?php echo isset($_POST['latitude']) ? htmlspecialchars($_POST['latitude']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label for="longitude">Longitude</label>
                                    <input type="text" id="longitude" name="longitude" class="input-field" readonly required placeholder="Click map to lock" value="<?php echo isset($_POST['longitude']) ? htmlspecialchars($_POST['longitude']) : ''; ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="border-top: 1px solid var(--border-color); padding-top: 20px; margin-top: 20px; display: flex; justify-content: flex-end; gap: 12px;">
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Dispatch RoadRescue</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
