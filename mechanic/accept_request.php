<?php
require_once '../config/db.php';
session_start();

// Authorization checks
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mechanic') {
    header('Location: ../login.php');
    exit;
}

$mechanic_user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $request_id = intval($_POST['request_id']);

    try {
        $pdo->beginTransaction();

        // 1. Verify that the mechanic is available
        $stmt = $pdo->prepare("SELECT status FROM mechanics WHERE user_id = ?");
        $stmt->execute([$mechanic_user_id]);
        $mechanic = $stmt->fetch();

        if (!$mechanic || $mechanic['status'] !== 'available') {
            $_SESSION['error_message'] = 'You must set your status to Available before accepting jobs.';
            $pdo->rollBack();
            header('Location: dashboard.php');
            exit;
        }

        // 2. Verify that the request is still pending
        $stmt = $pdo->prepare("SELECT status FROM requests WHERE id = ? FOR UPDATE");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if (!$request || $request['status'] !== 'pending') {
            $_SESSION['error_message'] = 'This request has already been claimed by another mechanic.';
            $pdo->rollBack();
            header('Location: dashboard.php');
            exit;
        }

        // 3. Assign mechanic and set request status to 'accepted'
        $stmt = $pdo->prepare("UPDATE requests SET mechanic_id = ?, status = 'accepted' WHERE id = ?");
        $stmt->execute([$mechanic_user_id, $request_id]);

        // 4. Set mechanic status to 'busy'
        $stmt = $pdo->prepare("UPDATE mechanics SET status = 'busy' WHERE user_id = ?");
        $stmt->execute([$mechanic_user_id]);

        $pdo->commit();
        $_SESSION['success_message'] = 'Breakdown request accepted! Please proceed to location.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = 'Failed to accept the request. Please try again.';
    }
}

header('Location: dashboard.php');
exit;
?>
