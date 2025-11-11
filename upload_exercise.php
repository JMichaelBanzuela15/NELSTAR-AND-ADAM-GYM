<?php
session_start();
require 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Create uploads directory if it doesn't exist
        $uploadDir = 'gifs/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Handle file upload
        $gifFile = $_FILES['exercise_gif'];
        $fileName = uniqid() . '_' . basename($gifFile['name']);
        $targetPath = $uploadDir . $fileName;

        // Validate file type
        $allowedTypes = ['image/gif'];
        if (!in_array($gifFile['type'], $allowedTypes)) {
            throw new Exception('Only GIF files are allowed.');
        }

        // Move uploaded file
        if (!move_uploaded_file($gifFile['tmp_name'], $targetPath)) {
            throw new Exception('Failed to upload file.');
        }

        // Insert exercise into database
        $stmt = $conn->prepare("
            INSERT INTO exercises (
                title, 
                gif_path, 
                category, 
                beginner_reps, 
                beginner_sets, 
                intermediate_reps, 
                intermediate_sets
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $_POST['title'],
            $targetPath,
            $_POST['category'],
            $_POST['beginner_reps'],
            $_POST['beginner_sets'],
            $_POST['intermediate_reps'],
            $_POST['intermediate_sets']
        ]);

        $_SESSION['message'] = 'Exercise added successfully!';
        header('Location: dashboard.php');
        exit();

    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
        header('Location: dashboard.php');
        exit();
    }
}
?>
