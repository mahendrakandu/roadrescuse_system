<?php
require_once '../config/db.php';
session_start();

// Authorization checks
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mechanic') {
    header('Location: ../login.php');
    exit;
}

$mechanic_user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id']) && isset($_POST['status'])) {
    $request_id = intval($_POST['request_id']);
    $new_status = $_POST['status'];

    try {
        $pdo->beginTransaction();

        // Verify request belongs to this mechanic
        $stmt = $pdo->prepare("SELECT status FROM requests WHERE id = ? AND mechanic_id = ?");
        $stmt->execute([$request_id, $mechanic_user_id]);
        $request = $stmt->fetch();

        if ($request) {
            if ($new_status === 'en_route') {
                // Update request to 'en_route'
                $stmt = $pdo->prepare("UPDATE requests SET status = 'en_route' WHERE id = ?");
                $stmt->execute([$request_id]);
                $_SESSION['success_message'] = 'Status updated: You are now en route to coordinates.';
            } elseif ($new_status === 'completed') {
                // Update request to 'completed'
                $stmt = $pdo->prepare("UPDATE requests SET status = 'completed' WHERE id = ?");
                $stmt->execute([$request_id]);
                
                // Set mechanic back to 'available'
                $stmt = $pdo->prepare("UPDATE mechanics SET status = 'available' WHERE user_id = ?");
                $stmt->execute([$mechanic_user_id]);
                $_SESSION['success_message'] = 'Rescue completed successfully. Good job!';
            } elseif ($new_status === 'cancelled_by_mechanic') {
                // Reset request to 'pending' and clear mechanic ID
                $stmt = $pdo->prepare("UPDATE requests SET status = 'pending', mechanic_id = NULL WHERE id = ?");
                $stmt->execute([$request_id]);

                // Set mechanic back to 'available'
                $stmt = $pdo->prepare("UPDATE mechanics SET status = 'available' WHERE user_id = ?");
                $stmt->execute([$mechanic_user_id]);
                $_SESSION['success_message'] = 'Job released. The ticket is back in the pending dispatch queue.';
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = 'Failed to update job status.';
    }
}

header('Location: dashboard.php');
exit;
?>
