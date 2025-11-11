<?php
require 'db.php';
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['meal_id'])) {
    try {
        // Get the meal details to delete the image file
        $stmt = $conn->prepare("SELECT image_path FROM meal_suggestions WHERE id = ?");
        $stmt->execute([$_POST['meal_id']]);
        $meal = $stmt->fetch(PDO::FETCH_ASSOC);

        // Delete the image file if it exists
        if ($meal && file_exists($meal['image_path'])) {
            unlink($meal['image_path']);
        }

        // Delete the meal suggestion from database
        $stmt = $conn->prepare("DELETE FROM meal_suggestions WHERE id = ?");
        $stmt->execute([$_POST['meal_id']]);

        $_SESSION['success_message'] = "Meal suggestion deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting meal suggestion: " . $e->getMessage();
    }
}

// Redirect back to dashboard
header('Location: dashboard.php#meal-suggestions');
exit();