<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_POST['exercise_name'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    $exerciseName = $_POST['exercise_name'];

    // Get the approved exercise calories
    $stmt = $conn->prepare("
        SELECT calories_per_set 
        FROM exercise_requests 
        WHERE exercise_name = ? 
        AND user_id = ? 
        AND status = 'approved'
        ORDER BY id DESC 
        LIMIT 1
    ");
    $stmt->execute([$exerciseName, $_SESSION['user_id']]);
    $exercise = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$exercise) {
        throw new Exception('Exercise not found or not approved');
    }

    // Record the completed exercise with calories
    $stmt = $conn->prepare("
        INSERT INTO completed_exercises 
        (user_id, exercise_name, calories_burned, completed_at) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        $exerciseName,
        $exercise['calories_per_set']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Exercise completed successfully!',
        'calories_burned' => $exercise['calories_per_set']
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>