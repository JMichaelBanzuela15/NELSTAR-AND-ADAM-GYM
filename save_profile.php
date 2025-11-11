<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (empty($data['fullName']) || empty($data['age']) || empty($data['fitnessLevel']) || empty($data['healthConditions'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

try {
    $stmt = $conn->prepare("
        UPDATE users 
        SET full_name = ?, 
            age = ?, 
            fitness_level = ?, 
            health_conditions = ?
        WHERE id = ?
    ");
    
    $result = $stmt->execute([
        $data['fullName'],
        $data['age'],
        $data['fitnessLevel'],
        $data['healthConditions'],
        $_SESSION['user_id']
    ]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        throw new Exception('Failed to update profile');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
