<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    // Get rejected exercises for the user
    $stmt = $conn->prepare("
        SELECT exercise_name, status, created_at 
        FROM exercise_requests 
        WHERE user_id = :user_id AND LOWER(status) = 'rejected'
        ORDER BY created_at DESC
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Convert status to proper case for display
    foreach ($exercises as &$exercise) {
        $exercise['status'] = ucfirst(strtolower($exercise['status']));
    }

    echo json_encode([
        'success' => true,
        'exercises' => $exercises
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
