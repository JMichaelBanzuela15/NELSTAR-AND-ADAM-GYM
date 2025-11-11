<?php
// Prevent any HTML output from error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start session
session_start();

// Set JSON header immediately
header('Content-Type: application/json');

// Define constant to allow database connection
define('ALLOW_ACCESS', true);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'error' => 'User not logged in'
    ]);
    exit;
}

try {
    // Include database connection
    require_once 'db_connection.php';

    // Get POST data
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    // Debug log
    error_log("Received data: " . print_r($data, true));

    // Validate JSON data
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON data: ' . json_last_error_msg());
    }

    $userId = $_SESSION['user_id'];

    // Validate required fields
    if (
        !isset($data['fullName']) || !isset($data['age']) ||
        !isset($data['fitnessLevel']) || !isset($data['healthConditions'])
    ) {
        throw new Exception('Missing required fields');
    }

    $fullName = trim($data['fullName']);
    $age = intval($data['age']);
    $fitnessLevel = trim($data['fitnessLevel']);
    $healthConditions = trim($data['healthConditions']);

    // Prepare statement
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, age = ?, fitness_level = ?, health_conditions = ? WHERE id = ?");

    if (!$stmt) {
        throw new Exception('Prepare statement failed: ' . $conn->error);
    }

    // Bind parameters
    if (!$stmt->bind_param("sissi", $fullName, $age, $fitnessLevel, $healthConditions, $userId)) {
        throw new Exception('Binding parameters failed: ' . $stmt->error);
    }

    // Execute the statement
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully'
    ]);

} catch (Exception $e) {
    error_log("Profile update error: " . $e->getMessage());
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