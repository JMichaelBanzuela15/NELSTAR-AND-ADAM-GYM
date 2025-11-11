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
    // Get user profile data
    $stmt = $conn->prepare("
        SELECT id, full_name, age, fitness_level, health_conditions
        FROM users 
        WHERE id = ?
    ");
    
    $stmt->execute([$_SESSION['user_id']]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        // If no profile found, return empty values
        $profile = [
            'full_name' => '',
            'age' => '',
            'fitness_level' => '',
            'health_conditions' => ''
        ];
    }

    echo json_encode([
        'success' => true,
        'profile' => $profile
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
