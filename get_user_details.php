<?php
session_start();
define('ALLOW_ACCESS', true);
require_once 'db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

try {
    $userId = $_GET['id'];

    $stmt = $conn->prepare("SELECT id, username, full_name, age, fitness_level, 
                           health_conditions, status, feedback 
                           FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();

    echo json_encode($userData);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    if (isset($stmt))
        $stmt->close();
    $conn->close();
}
?>