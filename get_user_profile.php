<?php
session_start();
define('ALLOW_ACCESS', true);
require_once 'db_connection.php';

header('Content-Type: application/json');

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('User not logged in');
    }

    $userId = $_SESSION['user_id'];

    $stmt = $conn->prepare("SELECT full_name, age, fitness_level, health_conditions FROM users WHERE id = ?");
    if (!$stmt) {
        throw new Exception('Failed to prepare statement');
    }

    $stmt->bind_param("i", $userId);

    if (!$stmt->execute()) {
        throw new Exception('Failed to execute query');
    }

    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();

    if (!$userData) {
        throw new Exception('User data not found');
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'full_name' => $userData['full_name'],
            'age' => $userData['age'],
            'fitness_level' => $userData['fitness_level'],
            'health_conditions' => $userData['health_conditions']
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?>