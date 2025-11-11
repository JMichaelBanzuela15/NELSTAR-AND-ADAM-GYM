<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exercise_name = $_POST['exercise_name'];
    $user_id = $_POST['user_id'];
    $admin_id = $_SESSION['user_id'];

    try {
        $stmt = $conn->prepare("INSERT INTO assigned_exercises (exercise_name, user_id, assigned_by) VALUES (?, ?, ?)");
        $stmt->execute([$exercise_name, $user_id, $admin_id]);
        
        echo json_encode(['success' => true, 'message' => 'Exercise assigned successfully']);
    } catch (PDOException $e) {
        header('HTTP/1.1 500 Internal Server Error');
        echo json_encode(['success' => false, 'message' => 'Error assigning exercise: ' . $e->getMessage()]);
    }
}
?>
