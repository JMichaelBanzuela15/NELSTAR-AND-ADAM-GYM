<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Handle image upload
        $targetDir = "uploads/meals/";
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $imageFileType = strtolower(pathinfo($_FILES["meal_image"]["name"], PATHINFO_EXTENSION));
        $imageName = uniqid() . '.' . $imageFileType;
        $targetFile = $targetDir . $imageName;

        // Check file size and type
        if ($_FILES["meal_image"]["size"] > 2000000) {
            throw new Exception("File is too large. Maximum size is 2MB.");
        }

        if (!in_array($imageFileType, ["jpg", "jpeg", "png", "gif"])) {
            throw new Exception("Only JPG, JPEG, PNG & GIF files are allowed.");
        }

        if (move_uploaded_file($_FILES["meal_image"]["tmp_name"], $targetFile)) {
            $stmt = $conn->prepare("
                INSERT INTO meal_suggestions 
                (user_id, meal_name, description, workout_type, image_path) 
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $_POST['user_id'],
                $_POST['meal_name'],
                $_POST['meal_description'],
                $_POST['workout_type'],
                $targetFile
            ]);

            $_SESSION['success'] = "Meal suggestion added successfully!";
        } else {
            throw new Exception("Error uploading file.");
        }

    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }

    header('Location: dashboard.php#meal-suggestions');
    exit();
}
?>