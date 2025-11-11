<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $conn->prepare("SELECT exercise_name, is_completed FROM assigned_exercises WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'assignments' => $assignments]);
    } catch (PDOException $e) {
        header('HTTP/1.1 500 Internal Server Error');
        echo json_encode(['success' => false, 'message' => 'Error checking assignments: ' . $e->getMessage()]);
    }
}
?>
