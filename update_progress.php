<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

try {
    // Get user's points and calories
    $stmt = $conn->prepare("
        SELECT 
            COALESCE(u.total_points, 0) as total_points,
            COALESCE(SUM(CASE 
                WHEN DATE(ce.completed_at) = CURRENT_DATE THEN ce.calories_burned 
                ELSE 0 
            END), 0) as today_calories,
            COALESCE(SUM(ce.calories_burned), 0) as total_calories
        FROM users u
        LEFT JOIN completed_exercises ce ON u.id = ce.user_id
        WHERE u.id = ?
        GROUP BY u.id, u.total_points
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        $data = [
            'total_points' => 0,
            'today_calories' => 0,
            'total_calories' => 0
        ];
    }

    $points = $data['total_points'];

    // Determine level and next level points
    if ($points < 100) {
        $current_level = 'Beginner';
        $next_level_points = 100;
    } elseif ($points < 200) {
        $current_level = 'Intermediate';
        $next_level_points = 200;
    } else {
        $current_level = 'Advanced';
        $next_level_points = 300;
    }

    echo json_encode([
        'success' => true,
        'points' => $points,
        'next_level_points' => $next_level_points,
        'current_level' => $current_level,
        'calories_burned' => round($data['total_calories'], 1),
        'today_calories_burned' => round($data['today_calories'], 1),
        'daily_goal' => 500 // Adjustable daily calorie goal
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>