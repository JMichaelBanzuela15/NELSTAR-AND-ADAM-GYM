<?php
session_start();
header('Content-Type: application/json');

try {
    require 'db.php'; // Make sure this path is correct

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('User not logged in');
    }

    // Validate input
    if (!isset($_POST['exercise_name']) || empty($_POST['exercise_name'])) {
        throw new Exception('Exercise name is required');
    }

    // Insert the exercise request
    $stmt = $conn->prepare("INSERT INTO exercise_requests (user_id, exercise_name, status) VALUES (?, ?, 'Pending')");
    $stmt->execute([$_SESSION['user_id'], $_POST['exercise_name']]);

    echo json_encode([
        'success' => true,
        'message' => 'Exercise request submitted successfully'
    ]);

} catch (Exception $e) {
    error_log('Exercise submission error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}