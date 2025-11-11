<?php
session_start();
require_once 'db_connection.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

try {
    // Get all user information
    $stmt = $conn->prepare("
        SELECT u.username, 
               ui.fitness_level,
               ui.health_conditions,
               ui.age,
               ui.weight,
               ui.height
        FROM users u 
        LEFT JOIN user_info ui ON u.id = ui.user_id
    ");
    $stmt->execute();
    $userInfo = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>View Personal Information</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
    </style>
</head>

<body>
    <h2>User Personal Information</h2>
    <table>
        <tr>
            <th>Username</th>
            <th>Fitness Level</th>
            <th>Health Conditions</th>
            <th>Age</th>
            <th>Weight (kg)</th>
            <th>Height (cm)</th>
        </tr>
        <?php foreach ($userInfo as $info): ?>
            <tr>
                <td><?php echo htmlspecialchars($info['username']); ?></td>
                <td><?php echo htmlspecialchars($info['fitness_level'] ?? 'Not specified'); ?></td>
                <td><?php echo htmlspecialchars($info['health_conditions'] ?? 'None'); ?></td>
                <td><?php echo htmlspecialchars($info['age'] ?? 'Not specified'); ?></td>
                <td><?php echo htmlspecialchars($info['weight'] ?? 'Not specified'); ?></td>
                <td><?php echo htmlspecialchars($info['height'] ?? 'Not specified'); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <p><a href="dashboard.php">Back to Dashboard</a></p>
</body>

</html>