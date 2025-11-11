<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();

        // Insert meal plan
        $stmt = $conn->prepare("
            INSERT INTO meal_plans (user_id, meal_name, description, calories, meal_time)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $_POST['user_id'],
            $_POST['meal_name'],
            $_POST['meal_description'],
            $_POST['calories'],
            $_POST['meal_time']
        ]);

        $mealPlanId = $conn->lastInsertId();

        // Insert suggested exercises if any
        if (isset($_POST['suggested_exercises']) && is_array($_POST['suggested_exercises'])) {
            $stmt = $conn->prepare("
                INSERT INTO meal_exercises (meal_plan_id, exercise_name)
                VALUES (?, ?)
            ");

            foreach ($_POST['suggested_exercises'] as $exercise) {
                $stmt->execute([$mealPlanId, $exercise]);
            }
        }

        $conn->commit();
        $_SESSION['success'] = "Meal plan assigned successfully!";
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }

    header('Location: dashboard.php#meal-management');
    exit();
}
?>