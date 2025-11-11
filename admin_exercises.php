<?php
session_start();
require 'db.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: index.php');
    exit;
}

// Handle exercise approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['exercise_id'])) {
    $status = $_POST['action'] === 'approve' ? 'approved' : 'rejected'; // Using lowercase status
    
    try {
        $stmt = $conn->prepare("UPDATE exercise_requests SET status = ? WHERE id = ?");
        $stmt->execute([$status, $_POST['exercise_id']]);
        header('Location: admin_exercises.php?success=1');
        exit;
    } catch (PDOException $e) {
        $error = "Error updating exercise: " . $e->getMessage();
    }
}

// Fetch all exercises
try {
    $stmt = $conn->prepare("
        SELECT er.id, er.exercise_name, er.status, er.created_at, u.username, er.notes 
        FROM exercise_requests er 
        JOIN users u ON er.user_id = u.id 
        ORDER BY er.created_at DESC
    ");
    $stmt->execute();
    $exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching exercises: " . $e->getMessage();
    $exercises = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Exercise Requests</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8f9fa;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 8px;
        }
        .btn-approve {
            background-color: #28a745;
            color: white;
        }
        .btn-reject {
            background-color: #dc3545;
            color: white;
        }
        .success {
            color: #28a745;
            margin-bottom: 20px;
        }
        .error {
            color: #dc3545;
            margin-bottom: 20px;
        }
        .rejected { color: #dc3545; }
        .approved { color: #28a745; }
        .pending { color: #ffc107; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Exercise Requests Management</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <p class="success">Exercise request updated successfully!</p>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if (empty($exercises)): ?>
            <p>No exercises found.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Exercise</th>
                        <th>Status</th>
                        <th>Requested On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exercises as $exercise): ?>
                        <?php 
                        $status = strtolower($exercise['status']);
                        $statusClass = $status;
                        $displayStatus = ucfirst($status);
                        if ($status === 'rejected' && !empty($exercise['notes'])) {
                            $displayStatus = "Rejected - " . htmlspecialchars($exercise['notes']);
                        }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($exercise['username']); ?></td>
                            <td><?php echo htmlspecialchars($exercise['exercise_name']); ?></td>
                            <td class="<?php echo $statusClass; ?>"><?php echo $displayStatus; ?></td>
                            <td><?php echo date('M j, Y H:i', strtotime($exercise['created_at'])); ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="exercise_id" value="<?php echo $exercise['id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-approve">Approve</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-reject">Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
