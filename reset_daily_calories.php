<?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    
    if ($user_id > 0) {
        try {
            // Get today's date
            $today = date('Y-m-d');
            
            // Check if there's already an entry for today
            $stmt = $conn->prepare("SELECT id FROM daily_calories WHERE user_id = ? AND workout_date = ?");
            $stmt->bind_param("is", $user_id, $today);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                // Insert new record with 0 calories for today
                $stmt = $conn->prepare("INSERT INTO daily_calories (user_id, calories_burned, workout_date) VALUES (?, 0, ?)");
                $stmt->bind_param("is", $user_id, $today);
                $stmt->execute();
            } else {
                // Reset calories to 0 for today's record
                $stmt = $conn->prepare("UPDATE daily_calories SET calories_burned = 0 WHERE user_id = ? AND workout_date = ?");
                $stmt->bind_param("is", $user_id, $today);
                $stmt->execute();
            }
            
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>
