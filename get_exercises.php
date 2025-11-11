<?php
header('Content-Type: application/json');
require 'db.php';

try {
    $category = isset($_GET['category']) ? $_GET['category'] : null;
    
    $sql = "SELECT * FROM exercises";
    if ($category) {
        $sql .= " WHERE category = :category";
    }
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $conn->prepare($sql);
    if ($category) {
        $stmt->bindParam(':category', $category);
    }
    $stmt->execute();
    $exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($exercises);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>