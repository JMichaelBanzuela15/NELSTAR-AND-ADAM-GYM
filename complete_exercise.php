<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

// Prevent any HTML output before JSON response
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Not authenticated'
    ]);
    exit;
}

try {
    if (!isset($_POST['exercise_name']) || empty($_POST['exercise_name'])) {
        throw new Exception('Exercise name is required');
    }

    // Start transaction
    $conn->beginTransaction();

    // Delete the exercise from user_exercises
    $stmt = $conn->prepare("
        DELETE FROM user_exercises 
        WHERE user_id = :user_id 
        AND exercise_name = :exercise_name
    ");

    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'exercise_name' => $_POST['exercise_name']
    ]);

    // Log the completed exercise
    $logStmt = $conn->prepare("
        INSERT INTO completed_exercises 
        (user_id, exercise_name, completed_at) 
        VALUES (:user_id, :exercise_name, NOW())
    ");

    $logStmt->execute([
        'user_id' => $_SESSION['user_id'],
        'exercise_name' => $_POST['exercise_name']
    ]);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Exercise marked as completed'
    ]);

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
