<?php
require 'db.php';
session_start();

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$requestId = $_POST['request_id'] ?? null;
$status = $_POST['exercise_action'] ?? null;
$notes = $_POST['rejection_reason'] ?? null;

if (!$requestId || !$status) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $conn->beginTransaction();

    // Get exercise request details
    $stmt = $conn->prepare("SELECT user_id, exercise_name FROM exercise_requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        throw new Exception('Exercise request not found');
    }

    // Update exercise request status
    $stmt = $conn->prepare("UPDATE exercise_requests SET status = ? WHERE id = ?");
    $stmt->execute([$status, $requestId]);

    // If approved, add to completed_exercises and log history
    if ($status === 'approved') {
        $stmt = $conn->prepare("INSERT INTO completed_exercises (user_id, exercise_name) VALUES (?, ?)");
        $stmt->execute([$request['user_id'], $request['exercise_name']]);

        // Log approval with completion in history
        $stmt = $conn->prepare("INSERT INTO exercise_history (user_id, exercise_name, status, admin_notes) VALUES (?, ?, ?, ?)");
        $stmt->execute([$request['user_id'], $request['exercise_name'], 'completed', $notes ?: 'Exercise approved and completed']);
    } else {
        // Log rejection in history
        $stmt = $conn->prepare("INSERT INTO exercise_history (user_id, exercise_name, status, admin_notes) VALUES (?, ?, ?, ?)");
        $stmt->execute([$request['user_id'], $request['exercise_name'], $status, $notes]);
    }

    $conn->commit();
    $_SESSION['success_message'] = $status === 'approved' ? 'Exercise request approved!' : 'Exercise request rejected!';
    header('Location: dashboard.php');
    exit;
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
