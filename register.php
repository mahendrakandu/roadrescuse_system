<?php
require_once 'config/db.php';
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'mechanic') {
        header('Location: mechanic/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    // Basic Validation
    if (empty($username) || empty($email) || empty($phone) || empty($password) || empty($confirm_password) || empty($role)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif (!in_array($role, ['user', 'mechanic'])) {
        $error = 'Invalid account role selected.';
    } else {
        // Additional mechanic validations
        $specialty = '';
        if ($role === 'mechanic') {
            $specialty = trim($_POST['specialty'] ?? '');
            if (empty($specialty)) {
                $error = 'Mechanic specialty is required.';
            }
        }

        if (empty($error)) {
            try {
                // Check if username or email exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                if ($stmt->rowCount() > 0) {
                    $error = 'Username or email already exists.';
                } else {
                    $pdo->beginTransaction();

                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Insert User
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, phone, role) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$username, $email, $hashed_password, $phone, $role]);
                    $user_id = $pdo->lastInsertId();

                    // If mechanic, insert into mechanics table
                    if ($role === 'mechanic') {
                        $stmt = $pdo->prepare("INSERT INTO mechanics (user_id, specialty, status) VALUES (?, ?, 'offline')");
                        $stmt->execute([$user_id, $specialty]);
                    }

                    $pdo->commit();
                    $success = 'Account created successfully! You can now log in.';
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'An error occurred during registration. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Vehicle Breakdown System</title>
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
                <li><a href="index.php" class="nav-link">Home</a></li>
                <li><a href="login.php" class="nav-link">Login</a></li>
                <li><a href="register.php" class="nav-link active">Register</a></li>
            </ul>
        </div>
    </nav>

    <!-- Content -->
    <div class="container" style="max-width: 550px; margin-top: 60px; margin-bottom: 60px;">
        <div class="glass-card">
            <h2 class="gradient-text" style="text-align: center; margin-bottom: 10px;">Create Account</h2>
            <p style="color: var(--text-muted); text-align: center; margin-bottom: 30px;">Sign up to get assistance or provide services</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <span>✓</span> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form id="register-form" method="POST" action="register.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="input-field" required placeholder="Choose a unique username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="input-field" required placeholder="you@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="input-field" required placeholder="e.g. +1234567890" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="role">Select Account Type</label>
                    <select id="role" name="role" class="select-field" required>
                        <option value="user" <?php echo (isset($_POST['role']) && $_POST['role'] === 'user') ? 'selected' : ''; ?>>Standard User (Driver in Need)</option>
                        <option value="mechanic" <?php echo (isset($_POST['role']) && $_POST['role'] === 'mechanic') ? 'selected' : ''; ?>>Mechanic (Service Provider)</option>
                    </select>
                </div>

                <!-- Mechanic Specific Fields -->
                <div id="mechanic-fields" style="display: none; border-left: 2px solid var(--primary); padding-left: 15px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="specialty">Mechanic Specialty</label>
                        <select id="specialty" name="specialty" class="select-field">
                            <option value="General Diagnostics">General Diagnostics</option>
                            <option value="Engine Repair">Engine Repair</option>
                            <option value="Tire & Wheel Services">Tire & Wheel Services</option>
                            <option value="Electrical Systems">Electrical Systems</option>
                            <option value="Brake Systems">Brake Systems</option>
                            <option value="Towing Assistance">Towing Assistance</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="input-field" required placeholder="Minimum 6 characters">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="input-field" required placeholder="Re-enter password">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Sign Up</button>
            </form>

            <p style="text-align: center; margin-top: 20px; font-size: 0.9rem; color: var(--text-muted);">
                Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 600;">Log In</a>
            </p>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
