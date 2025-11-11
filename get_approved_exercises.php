<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    // Get exercises for the user with a 5-second cache to prevent frequent refreshes
    $cacheKey = 'user_exercises_' . $_SESSION['user_id'];
    if (isset($_SESSION[$cacheKey]) && (time() - $_SESSION[$cacheKey]['time'] < 5)) {
        echo json_encode([
            'success' => true,
            'exercises' => $_SESSION[$cacheKey]['data']
        ]);
        exit;
    }

    // Get all exercises for the user
    $stmt = $conn->prepare("
        SELECT exercise_name, status, created_at, notes 
        FROM exercise_requests 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format the exercises for display
    foreach ($exercises as &$exercise) {
        $status = strtolower($exercise['status']);
        if ($status === 'rejected' && !empty($exercise['notes'])) {
            $exercise['status'] = 'Rejected - ' . $exercise['notes'];
        } else {
            $exercise['status'] = ucfirst($status);
        }
        unset($exercise['notes']);
    }

    // Cache the results
    $_SESSION[$cacheKey] = [
        'time' => time(),
        'data' => $exercises
    ];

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
