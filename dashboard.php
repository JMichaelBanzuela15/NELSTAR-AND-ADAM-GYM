<?php

require 'db.php';

session_start();
// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
} elseif ($_SESSION['role'] !== 'admin') {
    if ($_SESSION['role'] == 'user') {
        header('Location: index.php');
    } else {
        header('Location: logout.php');
    }

}

// Get exercise history with filters
try {
    $where_conditions = ["er.status IN ('approved', 'pending')"];
    $params = [];

    if (!empty($_GET['start_date'])) {
        $where_conditions[] = "DATE(er.created_at) >= ?";
        $params[] = $_GET['start_date'];
    }

    if (!empty($_GET['end_date'])) {
        $where_conditions[] = "DATE(er.created_at) <= ?";
        $params[] = $_GET['end_date'];
    }

    if (!empty($_GET['status_filter'])) {
        $where_conditions[] = "er.status = ?";
        $params[] = $_GET['status_filter'];
    }

    $where_clause = implode(' AND ', $where_conditions);

    $stmt = $conn->prepare("
        SELECT 
            er.status as action_type,
            DATE_FORMAT(er.created_at, '%Y-%m-%d %H:%i') as action_date,
            CASE 
                WHEN er.status = 'approved' THEN 'Exercise approved'
                WHEN er.status = 'pending' THEN 'Exercise pending'
                ELSE ''
            END as notes,
            u.username,
            er.exercise_name
        FROM exercise_requests er
        JOIN users u ON er.user_id = u.id
        WHERE {$where_clause}
        ORDER BY er.created_at DESC
        LIMIT 50
    ");
    $stmt->execute($params);
    $exerciseHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching exercise history: " . $e->getMessage();
    $exerciseHistory = [];
}

// Get user management data
try {
    $stmt = $conn->prepare("
        SELECT 
            u.id,
            u.username,
            u.full_name,
            u.age,
            u.fitness_level,
            u.health_conditions,
            COUNT(ce.id) as total_exercises
        FROM users u
        LEFT JOIN completed_exercises ce ON u.id = ce.user_id
        WHERE u.role = 'user'
        GROUP BY u.id, u.username, u.full_name, u.age, u.fitness_level, u.health_conditions
        ORDER BY u.username
    ");
    $stmt->execute();
    $userProgress = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching user progress: " . $e->getMessage();
    $userProgress = [];
}

// Get notifications count
try {
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM exercise_requests WHERE status = 'pending') as exercise_requests,
            (SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending') as password_resets
    ");
    $stmt->execute();
    $notifications = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalNotifications = $notifications['exercise_requests'] + $notifications['password_resets'];

    // Get member statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_members,
            SUM(CASE 
                WHEN EXISTS (
                    SELECT 1 FROM completed_exercises ce 
                    WHERE ce.user_id = u.id 
                    AND ce.completed_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                ) THEN 1 
                ELSE 0 
            END) as active_members,
            SUM(CASE 
                WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 
                ELSE 0 
            END) as new_members
        FROM users u
        WHERE role = 'user'
    ");
    $stmt->execute();
    $memberStats = $stmt->fetch(PDO::FETCH_ASSOC);
    $memberStats['inactive_members'] = $memberStats['total_members'] - $memberStats['active_members'];

} catch (PDOException $e) {
    $error = "Error fetching data: " . $e->getMessage();
    $totalNotifications = 0;
}

// Add this near other database queries
try {
    $stmt = $conn->prepare("
        SELECT id, username, email, created_at 
        FROM users 
        WHERE status = 'pending' AND role = 'user'
        ORDER BY created_at DESC
    ");
    $stmt->execute();
    $pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching pending users: " . $e->getMessage();
    $pendingUsers = [];
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['exercise_action'])) {
        $requestId = $_POST['request_id'];
        $action = $_POST['exercise_action'];

        try {
            if ($action === 'approve') {
                try {
                    // Get exercise request details
                    $stmt = $conn->prepare("SELECT user_id, exercise_name FROM exercise_requests WHERE id = ?");
                    $stmt->execute([$requestId]);
                    $request = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$request) {
                        throw new Exception('Exercise request not found');
                    }

                    // Begin transaction
                    $conn->beginTransaction();

                    // Calculate calories based on exercise type
                    $caloriesPerSet = getExerciseCalories($request['exercise_name']);

                    // Add points (5 points per exercise completion)
                    $points = 5;

                    // Update exercise request status
                    $stmt = $conn->prepare("UPDATE exercise_requests SET status = 'approved' WHERE id = ?");
                    $stmt->execute([$requestId]);

                    // Add to completed_exercises with calories
                    $stmt = $conn->prepare("
                        INSERT INTO completed_exercises 
                        (user_id, exercise_name, calories_burned, points_earned, completed_at) 
                        VALUES (?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $request['user_id'],
                        $request['exercise_name'],
                        $caloriesPerSet,
                        $points
                    ]);

                    // Update user's total points in users table
                    $stmt = $conn->prepare("
                        UPDATE users 
                        SET total_points = COALESCE(total_points, 0) + ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$points, $request['user_id']]);

                    // Commit transaction
                    $conn->commit();

                    $_SESSION['success_message'] = "Exercise request approved successfully!";
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollBack();
                    $_SESSION['error'] = "Error: " . $e->getMessage();
                }
            } elseif ($action === 'reject' && !empty($_POST['rejection_reason'])) {
                // Update exercise request status
                $stmt = $conn->prepare("UPDATE exercise_requests SET status = ?, rejection_reason = ? WHERE id = ?");
                $stmt->execute(['rejected', $_POST['rejection_reason'], $requestId]);

                $_SESSION['success_message'] = "Exercise request rejected successfully!";
            }

            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
    }

    if (isset($_POST['edit_user'])) {
        $userId = intval($_POST['user_id']);
        $newUsername = trim($_POST['new_username']);
        $newEmail = trim($_POST['new_email']);

        try {
            // Begin transaction
            $conn->beginTransaction();

            // Check if username or email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$newUsername, $newEmail, $userId]);
            if ($stmt->rowCount() > 0) {
                throw new PDOException("Username or email already exists!");
            }

            // Update user information
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            if (!$stmt->execute([$newUsername, $newEmail, $userId])) {
                throw new PDOException("Failed to update user information");
            }

            // Commit transaction
            $conn->commit();
            $_SESSION['message'] = "User information updated successfully!";
        } catch (PDOException $e) {
            // Rollback transaction on error
            $conn->rollBack();
            $_SESSION['error'] = "Error updating user: " . $e->getMessage();
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    if (isset($_POST['change_password'])) {
        $userId = $_POST['user_id'];
        $newPassword = $_POST['new_password'];

        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);
            $_SESSION['message'] = "Password changed successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error changing password: " . $e->getMessage();
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    if (isset($_POST['exercise_action'])) {
        $requestId = $_POST['request_id'];
        $action = $_POST['exercise_action'];

        try {
            if ($action === 'approve') {
                try {
                    // Get the exercise request details first
                    $stmt = $conn->prepare("SELECT user_id, exercise_name, calories_per_set FROM exercise_requests WHERE id = ?");
                    $stmt->execute([$requestId]);
                    $request = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$request) {
                        throw new PDOException("Exercise request not found");
                    }

                    // Update the request status
                    $stmt = $conn->prepare("UPDATE exercise_requests SET status = 'Approved' WHERE id = ?");
                    $stmt->execute([$requestId]);

                    // Record in history (if table exists)
                    try {
                        $stmt = $conn->prepare("INSERT INTO exercise_history (user_id, exercise_id, action_type) VALUES (?, ?, 'approved')");
                        $stmt->execute([$request['user_id'], $request['exercise_name']]);
                    } catch (PDOException $e) {
                        // Ignore history recording error
                    }

                    $_SESSION['message'] = "Exercise request approved!";
                } catch (PDOException $e) {
                    $conn->rollBack();
                    throw $e;
                }
            } elseif ($action === 'reject' && !empty($_POST['rejection_reason'])) {
                try {
                    // Get the exercise request details first
                    $stmt = $conn->prepare("SELECT user_id, exercise_name, calories_per_set FROM exercise_requests WHERE id = ?");
                    $stmt->execute([$requestId]);
                    $request = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$request) {
                        throw new PDOException("Exercise request not found");
                    }

                    // Update the request status
                    $stmt = $conn->prepare("UPDATE exercise_requests SET status = 'Rejected', notes = ? WHERE id = ?");
                    $stmt->execute([$_POST['rejection_reason'], $requestId]);

                    // Record in history (if table exists)
                    try {
                        $stmt = $conn->prepare("INSERT INTO exercise_history (user_id, exercise_id, action_type, notes) VALUES (?, ?, 'rejected', ?)");
                        $stmt->execute([$request['user_id'], $request['exercise_name'], $_POST['rejection_reason']]);
                    } catch (PDOException $e) {
                        // Ignore history recording error
                    }

                    $_SESSION['message'] = "Exercise request rejected!";
                } catch (PDOException $e) {
                    $conn->rollBack();
                    throw $e;
                }
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating exercise request: " . $e->getMessage();
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    if (isset($_POST['reset_password'])) {
        $userEmail = $_POST['user_email'];
        $newPassword = $_POST['new_password'];

        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt->execute([$hashedPassword, $userEmail]);
            $stmt = $conn->prepare("UPDATE password_reset_requests SET status = 'approved' WHERE user_email = ?");
            $stmt->execute([$userEmail]);
            $_SESSION['message'] = "Password reset successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error resetting password: " . $e->getMessage();
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    if (isset($_POST['approve_user'])) {
        $userId = $_POST['user_id'];
        try {
            $stmt = $conn->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
            $stmt->execute([$userId]);
            $_SESSION['success_message'] = "User approved successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error approving user: " . $e->getMessage();
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    if (isset($_POST['reject_user'])) {
        $userId = $_POST['user_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND status = 'pending'");
            $stmt->execute([$userId]);
            $_SESSION['success_message'] = "User rejected and removed successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error rejecting user: " . $e->getMessage();
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get any messages
$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['message'], $_SESSION['error']);

// Fetch users for management
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE role != 'admin'");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching users: " . $e->getMessage();
    $users = [];
}

// Fetch exercise requests
try {
    $stmt = $conn->prepare("
        SELECT er.id, er.exercise_name, er.status, er.created_at, er.notes, u.username, u.id as user_id
        FROM exercise_requests er 
        JOIN users u ON er.user_id = u.id 
        WHERE er.status = 'pending'
        ORDER BY er.created_at DESC
    ");
    $stmt->execute();
    $exerciseRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching exercise requests: " . $e->getMessage();
    $exerciseRequests = [];
}

// Fetch user progress
try {
    $stmt = $conn->prepare("
        SELECT u.id, u.username, u.full_name, u.age, u.fitness_level, u.health_conditions
        FROM users u
        WHERE u.role != 'admin'
    ");
    $stmt->execute();
    $userProgress = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching user progress: " . $e->getMessage();
    $userProgress = [];
}

// Add this function to calculate calories for different exercises
function getExerciseCalories($exerciseName)
{
    // Define more realistic calorie values for different exercises (5-15 calories per set)
    $calorieValues = [
        // Body Building Exercises
        'Bench Press' => 8,
        'Incline Bench Press' => 8,
        'Decline Bench Press' => 8,
        'DB Fly' => 6,
        'Triceps Push Down' => 5,
        'DB Curl' => 5,
        'DB Side Raise' => 5,
        'DB Overhead' => 6,
        'DB Pull over' => 6,
        'DB Overhead Extn' => 5,
        'Barbell Curl' => 7,
        'Preacher Curl' => 6,
        'Upright Row' => 7,
        'Lat Pulldown' => 8,
        'Back Row' => 7,
        'T-Bar Row' => 8,
        'Military Press' => 7,
        'Squat' => 15,
        'Calf Raises' => 5,
        'Lunge' => 12,
        'Seated Leg Curl' => 6,
        'Leg Press' => 12,
        'Lying Leg Curl' => 6,
        'Crunch' => 5,

        // Weight Reducing Exercises
        'Stationary Bike' => 15,
        'Side Bend' => 5,
        'Figure Twister' => 6,
        'DB Row' => 7,
        'Decline Press' => 8,
        'Dumbbell Press' => 8,
        'Dumbbell Fly' => 6
    ];

    return $calorieValues[$exerciseName] ?? 5; // Default 5 calories if exercise not found
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #388E3C;
            --sidebar-width: 250px;
        }

        /* Note Modal Styles */
        .note-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .note-modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 20px;
            border-radius: 5px;
            width: 80%;
            max-width: 500px;
        }

        .note-modal textarea {
            width: 100%;
            min-height: 150px;
            margin: 10px 0;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: monospace;
            font-size: 14px;
            line-height: 1.5;
            white-space: pre-wrap;
        }

        .note-format-help {
            font-size: 0.9em;
            color: #666;
            margin: 5px 0;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }

        .note-format-help pre {
            margin: 5px 0;
            padding: 8px;
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .note-modal .btn-container {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .send-note-btn {
            padding: 8px 15px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9em;
        }

        .send-note-btn i {
            font-size: 1.1em;
        }

        .action-buttons {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }


        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            min-height: 100vh;
            display: flex;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background-color: #2c3e50;
            color: #fff;
            padding: 20px 0;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .sidebar-header h2 {
            color: #fff;
            margin: 0;
        }

        .nav-menu {
            list-style: none;
            padding: 20px 0;
        }

        .nav-item {
            padding: 15px 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            color: #fff;
            text-decoration: none;
        }

        .nav-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .nav-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 20px;
            background-color: #f8f9fa;
        }

        /* Messages */
        .message,
        .error {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .message {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Status Badges */
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.9em;
            font-weight: 500;
        }

        .status-badge.approved {
            background-color: #c3e6cb;
            color: #155724;
        }

        .status-badge.rejected {
            background-color: #f8d7da;
            color: #721c24;
        }

        .status-badge.requested {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-badge.assigned {
            background-color: #cce5ff;
            color: #004085;
        }

        .status-badge.completed {
            background-color: #d4edda;
            color: #155724;
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background-color: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        /* Forms */
        form {
            display: inline;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 5px;
        }

        /* Buttons */
        button {
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            background-color: var(--primary-color);
            color: white;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin: 0 5px;
        }

        button:hover {
            background-color: var(--primary-dark);
        }

        button[name="delete_user"],
        .reject-btn {
            background-color: #dc3545;
        }

        button[name="delete_user"]:hover,
        .reject-btn:hover {
            background-color: #c82333;
        }

        /* Headers */
        h2 {
            color: #2c3e50;
            margin: 25px 0 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Rejection Popup */
        .rejection-popup {
            display: none;
            position: absolute;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }

        .rejection-popup input {
            width: 100%;
            margin-bottom: 10px;
        }

        /* Logout Button */
        .logout-container {
            position: absolute;
            top: 20px;
            right: 20px;
        }

        .logout-btn {
            background-color: #dc3545;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .logout-btn:hover {
            background-color: #c82333;
        }

        /* Stat Boxes Styles */
        .stat-boxes {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 40px;
            padding: 20px;
        }

        .stat-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .stat-box:hover {
            transform: translateY(-5px);
        }

        .stat-box i {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .stat-box h3 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.2em;
        }

        .stat-box .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #007bff;
            margin: 10px 0;
        }

        .stat-box .stat-label {
            color: #666;
            font-size: 0.9em;
        }

        .active-members i {
            color: #28a745;
        }

        .inactive-members i {
            color: #dc3545;
        }

        .new-members i {
            color: #007bff;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                width: 60px;
            }

            .sidebar-header h2,
            .nav-item span {
                display: none;
            }

            .main-content {
                margin-left: 60px;
            }

            .nav-item i {
                margin-right: 0;
            }
        }

        .notification-badge {
            background-color: #ff4444;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            position: absolute;
            right: 15px;
            display: inline-block;
        }

        .notification-count {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #ff4444;
            color: white;
            border-radius: 50%;
            padding: 5px 10px;
            font-size: 14px;
            font-weight: bold;
        }

        .notification-summary {
            background-color: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #ffeeba;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            margin: 20px auto;
            max-width: 700px;
        }

        .chart-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            height: 400px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .chart-title {
            font-size: 1.1em;
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }

        /* Add these styles */
        .edit-form {
            display: inline-block;
            margin-right: 10px;
        }

        .edit-form input[type="text"],
        .edit-form input[type="email"] {
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-right: 5px;
            width: 150px;
        }

        .edit-form button {
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
        }

        .edit-form button:hover {
            background-color: #45a049;
        }

        .form-container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .admin-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .input-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .submit-btn {
            background-color: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }

        .submit-btn:hover {
            background-color: var(--primary-dark);
        }

        /* Success Message Popup */
        .success-popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #4CAF50;
            color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            animation: fadeIn 0.3s, fadeOut 0.3s 2.7s;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes fadeOut {
            from {
                opacity: 1;
            }

            to {
                opacity: 0;
            }
        }
    </style>
    <style>
        /* Add your custom styles here */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f6f9;
        }

        /* Success Message */
        .success-message {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background-color: #4CAF50;
            color: white;
            padding: 20px 40px;
            text-align: center;
            border-radius: 6px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            animation: slideDown 0.5s ease-out;
            font-size: 16px;
            font-weight: 500;
        }

        /* Level Badges */
        .badge {
            padding: 5px 10px;
            border-radius: 15px;
            color: white;
            font-size: 12px;
            font-weight: 500;
        }

        .badge.beginner {
            background-color: #2196F3;
        }

        .badge.intermediate {
            background-color: #FF9800;
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
            margin: 20px 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            font-size: 14px;
        }

        .user-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
            padding: 15px;
            text-align: left;
            border-bottom: 2px solid #e9ecef;
            white-space: nowrap;
        }

        .user-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        .user-table tr:hover {
            background-color: #f8f9fa;
        }

        .user-table .text-center {
            text-align: center;
        }

        .user-table .no-data {
            text-align: center;
            padding: 30px;
            color: #6c757d;
            font-style: italic;
        }

        .send-note-btn {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .send-note-btn:hover {
            background: #388E3C;
            transform: translateY(-1px);
        }

        /* Filter Styles */
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .filter-section form {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .filter-section select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 15px;
            min-width: 200px;
            background: #f8f9fa;
        }

        .filter-section select:focus {
            border-color: #4CAF50;
            outline: none;
        }

        .filter-btn {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.3s;
        }

        .filter-btn:hover {
            background: #388E3C;
        }

        .reset-btn {
            background: #f44336;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 500;
            transition: background 0.3s;
        }

        .reset-btn:hover {
            background: #d32f2f;
        }

        @keyframes slideDown {
            from {
                top: -100px;
                opacity: 0;
            }

            to {
                top: 20px;
                opacity: 1;
            }
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Admin Dashboard</h2>
            <?php if ($totalNotifications > 0): ?>
                <div class="notification-count"><?php echo $totalNotifications; ?></div>
            <?php endif; ?>
        </div>
        <ul class="nav-menu">
            <a href="#user-management" class="nav-item">
                <i class="fas fa-users"></i>
                <span>User Management</span>
            </a>
            <a href="#assign-exercise" class="nav-item">
                <i class="fas fa-dumbbell"></i>
                <span>Assign Exercise</span>
            </a>
            <a href="#exercise-requests" class="nav-item">
                <i class="fas fa-dumbbell"></i>
                <span>Exercise Requests</span>
                <?php if ($notifications['exercise_requests'] > 0): ?>
                    <span class="notification-badge"><?php echo $notifications['exercise_requests']; ?></span>
                <?php endif; ?>
            </a>
            <a href="#password-requests" class="nav-item">
                <i class="fas fa-key"></i>
                <span>Password Reset Requests</span>
                <?php if ($notifications['password_resets'] > 0): ?>
                    <span class="notification-badge"><?php echo $notifications['password_resets']; ?></span>
                <?php endif; ?>
            </a>
            <a href="#add-exercise" class="nav-item">
                <i class="fas fa-plus"></i>
                <span>Add New Exercise</span>
            </a>
            <a href="#exercise-history" class="nav-item">
                <i class="fas fa-history"></i>
                <span>Exercise History</span>
            </a>
            <a href="#pending-users" class="nav-item">
                <i class="fas fa-user-clock"></i>
                <span>Pending User Approval</span>
            </a>
            <a href="#user-progress" class="nav-item">
                <i class="fas fa-chart-line"></i>
                <span>User Progress & Charts</span>
            </a>
            <a href="#meal-suggestions" class="nav-item">
                <i class="fas fa-utensils"></i>
                <span>Meal Suggestions</span>
            </a>
        </ul>
    </div>

    <div class="main-content">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success-message"><?php echo $_SESSION['success_message']; ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <!-- Member Statistics Boxes -->
        <div class="stat-boxes">
            <div class="stat-box active-members">
                <i class="fas fa-users"></i>
                <h3>Active Members</h3>
                <p class="stat-number"><?php echo $memberStats['active_members']; ?></p>
                <p class="stat-label">Last 30 Days</p>
            </div>
            <div class="stat-box inactive-members">
                <i class="fas fa-user-slash"></i>
                <h3>Inactive Members</h3>
                <p class="stat-number"><?php echo $memberStats['inactive_members']; ?></p>
                <p class="stat-label">Last 30 Days</p>
            </div>
            <div class="stat-box new-members">
                <i class="fas fa-user-plus"></i>
                <h3>New Members</h3>
                <p class="stat-number"><?php echo $memberStats['new_members']; ?></p>
                <p class="stat-label">Last 30 Days</p>
            </div>
        </div>

        <!-- Exercise Assignment Section -->
        <section id="assign-exercise">
            <h2><i class="fas fa-dumbbell"></i> Assign Exercises</h2>
            <div class="form-container">
                <form id="assignExerciseForm" class="admin-form">
                    <div class="form-group">
                        <label for="userSelect">Select User:</label>
                        <select id="userSelect" name="user_id" required>
                            <?php
                            try {
                                $stmt = $conn->prepare("SELECT id, username FROM users WHERE role = 'user'");
                                $stmt->execute();
                                while ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value=\"{$user['id']}\">{$user['username']}</option>";
                                }
                            } catch (PDOException $e) {
                                echo "<option value=\"\">Error loading users</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="exerciseSelect">Select Exercise:</label>
                        <select id="exerciseSelect" name="exercise_name" required>
                            <optgroup label="Body Building">
                                <option value="Bench Press">Bench Press</option>
                                <option value="Incline Bench Press">Incline Bench Press</option>
                                <option value="Decline Bench Press">Decline Bench Press</option>
                                <option value="Squat">Squat</option>
                                <option value="DB Curl">DB Curl</option>
                                <option value="DB Overhead Extn">DB Overhead Extn</option>
                                <option value="Upright Row">Upright Row</option>
                                <option value="Back Row">Back Row</option>
                                <option value="Lunge">Lunge</option>
                                <option value="Calf Raises">Calf Raises</option>
                                <option value="DB Fly">DB Fly</option>
                            </optgroup>
                            <optgroup label="Weight Reducing">
                                <option value="Stationary Bike">Stationary Bike</option>
                                <option value="Figure Twister">Figure Twister</option>
                                <option value="Barbell Curl">Barbell Curl</option>
                                <option value="DB Row">DB Row</option>
                                <option value="Upright Row">Upright Row</option>
                                <option value="Crunch">Crunch</option>
                                <option value="Decline Press">Decline Press</option>
                                <option value="Dumbbell Fly">Dumbbell Fly</option>
                                <option value="Dumbbell Press">Dumbbell Press</option>
                            </optgroup>
                        </select>
                    </div>
                    <button type="submit" class="submit-btn">Assign Exercise</button>
                </form>
            </div>
        </section>
        <?php if ($totalNotifications > 0): ?>
            <div class="notification-summary">
                <i class="fas fa-bell"></i> You have:
                <?php if ($notifications['exercise_requests'] > 0): ?>
                    <br>- <?php echo $notifications['exercise_requests']; ?> pending exercise request(s)
                <?php endif; ?>
                <?php if ($notifications['password_resets'] > 0): ?>
                    <br>- <?php echo $notifications['password_resets']; ?> pending password reset request(s)
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="logout-container">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

        <section id="user-management">
            <h2><i class="fas fa-users"></i> User Management</h2>
            <div class="user-management-grid">
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="showSendNotesSection()"><i class="fas fa-envelope"></i>
                        Send Notes to Users</button>
                </div>
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <form method="POST" class="edit-form" style="display:inline;">
                                    <input type="hidden" name="user_id"
                                        value="<?php echo htmlspecialchars($user['id']); ?>">
                                    <input type="text" name="new_username"
                                        value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                    <input type="email" name="new_email"
                                        value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    <button type="submit" name="edit_user"
                                        onclick="return confirm('Are you sure you want to update this user\\'s information?');">
                                        <i class="fas fa-edit"></i> Update
                                    </button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id"
                                        value="<?php echo htmlspecialchars($user['id']); ?>">
                                    <input type="password" name="new_password" placeholder="New Password" required>
                                    <button type="submit" name="change_password">
                                        <i class="fas fa-key"></i> Change Password
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </section>

        <section id="exercise-requests">
            <h2><i class="fas fa-dumbbell"></i> Exercise Requests</h2>
            <table>
                <tr>
                    <th>User</th>
                    <th>Exercise Name</th>
                    <th>Requested Date</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($exerciseRequests as $request): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($request['username']); ?></td>
                        <td><?php echo htmlspecialchars($request['exercise_name']); ?></td>
                        <td><?php echo htmlspecialchars($request['created_at']); ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="request_id"
                                    value="<?php echo htmlspecialchars($request['id']); ?>">
                                <button type="submit" name="exercise_action" value="approve">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button type="button" class="reject-btn">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                                <div class="rejection-popup">
                                    <input type="text" name="rejection_reason" placeholder="Enter reason for rejection">
                                    <button type="submit" name="exercise_action" value="reject">
                                        <i class="fas fa-times"></i> Confirm Reject
                                    </button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>

        <section id="password-requests">
            <h2><i class="fas fa-key"></i> Password Reset Requests</h2>
            <table>
                <tr>
                    <th>Email</th>
                    <th>Requested Date</th>
                    <th>Actions</th>
                </tr>
                <?php
                try {
                    $stmt = $conn->prepare("SELECT * FROM password_reset_requests WHERE status = 'pending' ORDER BY created_at DESC");
                    $stmt->execute();
                    $passwordRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    echo "<tr><td colspan='3'>Error fetching password reset requests: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
                    $passwordRequests = [];
                }

                foreach ($passwordRequests as $request):
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($request['user_email']); ?></td>
                        <td><?php echo htmlspecialchars($request['created_at']); ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="user_email"
                                    value="<?php echo htmlspecialchars($request['user_email']); ?>">
                                <input type="password" name="new_password" placeholder="New Password" required>
                                <button type="submit" name="reset_password">
                                    <i class="fas fa-key"></i> Reset Password
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>

        <section id="add-exercise">
            <h2><i class="fas fa-dumbbell"></i> Add New Exercise</h2>
            <div class="form-container">
                <form action="upload_exercise.php" method="post" enctype="multipart/form-data" class="admin-form">
                    <div class="form-group">
                        <label for="title">Exercise Title:</label>
                        <input type="text" id="title" name="title" required>
                    </div>

                    <div class="form-group">
                        <label for="category">Category:</label>
                        <select id="category" name="category" required>
                            <option value="Body Building">Body Building</option>
                            <option value="Weight Reducing">Weight Reducing</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="exercise_gif">Exercise GIF:</label>
                        <input type="file" id="exercise_gif" name="exercise_gif" accept="image/gif" required>
                    </div>

                    <div class="form-group">
                        <h4>Beginner Level</h4>
                        <div class="input-group">
                            <label for="beginner_reps">Reps:</label>
                            <input type="number" id="beginner_reps" name="beginner_reps" min="1" required>

                            <label for="beginner_sets">Sets:</label>
                            <input type="number" id="beginner_sets" name="beginner_sets" min="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <h4>Intermediate Level</h4>
                        <div class="input-group">
                            <label for="intermediate_reps">Reps:</label>
                            <input type="number" id="intermediate_reps" name="intermediate_reps" min="1" required>

                            <label for="intermediate_sets">Sets:</label>
                            <input type="number" id="intermediate_sets" name="intermediate_sets" min="1" required>
                        </div>
                    </div>

                    <button type="submit" class="submit-btn">Add Exercise</button>
                </form>
            </div>
        </section>

        <section id="exercise-history">
            <h2><i class="fas fa-history"></i> Exercise History</h2>

            <div class="filter-section">
                <form method="GET" action="">
                    <input type="date" name="start_date" value="<?php echo $_GET['start_date'] ?? ''; ?>"
                        placeholder="Start Date">
                    <input type="date" name="end_date" value="<?php echo $_GET['end_date'] ?? ''; ?>"
                        placeholder="End Date">
                    <select name="status_filter">
                        <option value="">All Status</option>
                        <option value="approved" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'approved') ? 'selected' : ''; ?>>Approved</option>
                        <option value="pending" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                    </select>
                    <button type="submit">Apply Filter</button>
                    <a href="?" class="btn">Reset</a>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>Exercise</th>
                        <th>Action</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exerciseHistory as $history): ?>
                        <tr>
                            <td><?php echo date('Y-m-d H:i', strtotime($history['action_date'])); ?></td>
                            <td><?php echo htmlspecialchars($history['username']); ?></td>
                            <td><?php echo htmlspecialchars($history['exercise_name']); ?></td>
                            <td>
                                <span class="status-badge <?php echo strtolower($history['action_type']); ?>">
                                    <?php echo ucfirst($history['action_type']); ?>
                                </span>
                            </td>
                            <td><?php echo $history['notes'] ? htmlspecialchars($history['notes']) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section id="pending-users">
            <h2><i class="fas fa-user-clock"></i> Pending User Approvals</h2>
            <table>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Registration Date</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($pendingUsers as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" name="approve_user">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button type="submit" name="reject_user" class="reject-btn">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>

        <section id="user-progress">
            <h2><i class="fas fa-users"></i> User Progress & Charts</h2>
            <!-- User Progress Filter -->
            <form method="get" style="margin-bottom: 20px;">
                <label for="level_filter">Filter by Fitness Level:</label>
                <select name="level_filter">
                    <option value="">All</option>
                    <option value="Beginner" <?= ($_GET['level_filter'] ?? '') === 'Beginner' ? 'selected' : '' ?>>Beginner
                    </option>
                    <option value="Intermediate" <?= ($_GET['level_filter'] ?? '') === 'Intermediate' ? 'selected' : '' ?>>
                        Intermediate</option>
                </select>
                <button type="submit">Apply</button>
            </form>
            <?php
            $level_condition = "";
            $params = []; // Use your existing param array if it exists
            
            if (!empty($_GET['level_filter'])) {
                $level_condition = " WHERE fitness_level = ?";
                $params[] = $_GET['level_filter'];
            }

            $sql = "SELECT * FROM users" . $level_condition;
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $userProgress = $stmt->fetchAll();
            ?>
            <div class="table-responsive">
                <table class="user-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Age</th>
                            <th>Fitness Level</th>
                            <th>Health Conditions</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($userProgress)): ?>
                            <tr>
                                <td colspan="7" class="no-data">No users found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($userProgress as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name'] ?? 'Not specified'); ?></td>
                                    <td><?php echo htmlspecialchars($user['age'] ?? 'Not specified'); ?></td>
                                    <td><?php echo htmlspecialchars($user['fitness_level'] ?? 'Not specified'); ?></td>
                                    <td><?php echo htmlspecialchars($user['health_conditions'] ?? 'None'); ?></td>

                                    <td>
                                        <button class='send-note-btn' onclick='openNoteModal(<?php echo $user['id']; ?>)'>
                                            <i class="fas fa-envelope"></i> Send Note
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="charts-grid">
            <div class="chart-container">
                <h3 class="chart-title">Member Statistics (30 Days)</h3>
                <canvas id="memberChart"></canvas>
            </div>
        </div>

        <!-- Meal Plan Management Section -->
        <section id="meal-suggestions">
            <h2><i class="fas fa-utensils"></i> Meal Suggestions Management</h2>

            <div class="form-container">
                <form action="process_meal_suggestion.php" method="POST" enctype="multipart/form-data"
                    class="meal-suggestion-form">
                    <div class="form-group">
                        <label for="user_id">Assign to User:</label>
                        <select name="user_id" id="user_id" required>
                            <?php
                            $users = $conn->query("SELECT id, username FROM users WHERE role != 'admin'");
                            while ($user = $users->fetch(PDO::FETCH_ASSOC)) {
                                echo "<option value='{$user['id']}'>{$user['username']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="meal_name">Meal Name:</label>
                        <input type="text" name="meal_name" id="meal_name" required
                            placeholder="Enter meal name (e.g., Protein Smoothie)">
                    </div>

                    <div class="form-group">
                        <label for="meal_description">Ingredients & Instructions:</label>
                        <textarea name="meal_description" id="meal_description" required
                            placeholder="List ingredients and preparation steps..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="workout_type">Workout Type:</label>
                        <select name="workout_type" id="workout_type" required>
                            <option value="Pre-Workout">Pre-Workout</option>
                            <option value="Post-Workout">Post-Workout</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="meal_image">Meal Image:</label>
                        <input type="file" name="meal_image" id="meal_image" accept="image/*" required>
                        <small>Recommended size: 800x600px, Max size: 2MB</small>
                    </div>

                    <button type="submit" class="submit-btn">
                        <i class="fas fa-plus"></i> Add Meal Suggestion
                    </button>
                </form>
            </div>

            <!-- Display Assigned Meal Suggestions -->
            <div class="assigned-meals">
                <h3>Assigned Meal Suggestions</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>User</th>
                                <th>Meal Name</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $mealSuggestions = $conn->query("
                                SELECT ms.*, u.username 
                                FROM meal_suggestions ms 
                                JOIN users u ON ms.user_id = u.id 
                                ORDER BY ms.created_at DESC
                            ");

                            while ($meal = $mealSuggestions->fetch(PDO::FETCH_ASSOC)) {
                                echo "<tr>";
                                echo "<td><img src='{$meal['image_path']}' alt='Meal' class='meal-thumb'></td>";
                                echo "<td>{$meal['username']}</td>";
                                echo "<td>{$meal['meal_name']}</td>";
                                echo "<td>{$meal['workout_type']}</td>";
                                echo "<td>" . nl2br(htmlspecialchars($meal['description'])) . "</td>";
                                echo "<td>
                                        <form method='POST' action='delete_meal.php' class='delete-meal-form'>
                                            <input type='hidden' name='meal_id' value='{$meal['id']}'>
                                            <button type='submit' class='delete-btn' onclick='return confirm(\"Are you sure you want to delete this meal suggestion?\");'>
                                                <i class='fas fa-trash'></i> Delete
                                            </button>
                                        </form>
                                      </td>";
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <!-- Note Modal -->
    <div id="noteModal" class="note-modal">
        <div class="note-modal-content">
            <h3>Send Note to User</h3>
            <div class="note-format-help">
                <strong>Format your note as a structured list:</strong>
                <pre>1. Bench Press (3 sets of 10)
2. Squats (4 sets of 12)
3. Deadlift (3 sets of 8)
4. Cool-down stretches</pre>
            </div>
            <textarea id="noteContent" placeholder="Type your structured note here...
Example:
1. Exercise One
2. Exercise Two
3. Exercise Three"></textarea>
            <div class="btn-container">
                <button onclick="formatNote()" class="btn btn-secondary">Auto-Format</button>
                <button onclick="closeNoteModal()" class="btn btn-secondary">Cancel</button>
                <button onclick="sendNote()" class="btn btn-primary">Send</button>
            </div>
        </div>
    </div>

    <script>
        let selectedUserId = null;

        function showSendNotesSection() {
            document.getElementById('user-management').scrollIntoView({ behavior: 'smooth' });
        }

        function openNoteModal(userId) {
            selectedUserId = userId;
            document.getElementById('noteModal').style.display = 'block';
        }

        function closeNoteModal() {
            document.getElementById('noteModal').style.display = 'none';
            document.getElementById('noteContent').value = '';
            selectedUserId = null;
        }

        function formatNote() {
            const textarea = document.getElementById('noteContent');
            let content = textarea.value.trim();

            // Split into lines and process each line
            let lines = content.split('\n');
            let formatted = lines.map((line, index) => {
                line = line.trim();
                // If line doesn't start with a number, add one
                if (!/^\d+\./.test(line) && line.length > 0) {
                    return `${index + 1}. ${line}`;
                }
                return line;
            }).join('\n');

            textarea.value = formatted;
        }

        function sendNote() {
            const noteContent = document.getElementById('noteContent').value.trim();
            if (!noteContent) {
                alert('Please enter a note');
                return;
            }

            // Auto-format before sending if not already formatted
            if (!noteContent.match(/^\d+\./m)) {
                formatNote();
            }

            fetch('admin_notes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    user_id: selectedUserId,
                    note_content: noteContent
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Note sent successfully!');
                        closeNoteModal();
                    } else {
                        alert('Error sending note: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error sending note: ' + error);
                });
        }

        // Handle reject button clicks
        document.querySelectorAll('.reject-btn').forEach(button => {
            button.addEventListener('click', function () {
                // Hide all other popups
                document.querySelectorAll('.rejection-popup').forEach(popup => {
                    popup.style.display = 'none';
                });

                // Show this popup
                const popup = this.nextElementSibling;
                popup.style.display = 'block';
                popup.querySelector('input').focus();
            });
        });

        // Close popups when clicking outside
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.reject-btn') && !e.target.closest('.rejection-popup')) {
                document.querySelectorAll('.rejection-popup').forEach(popup => {
                    popup.style.display = 'none';
                });
            }
        });

        // Form validation for rejection reason
        document.querySelectorAll('.reject-btn').forEach(btn => {
            btn.addEventListener('click', function (e) {
                const popup = this.nextElementSibling;
                const form = popup.querySelector('form');

                form.addEventListener('submit', function (e) {
                    const reason = this.querySelector('input[name="rejection_reason"]').value.trim();
                    if (!reason) {
                        e.preventDefault();
                        alert('Please provide a reason for rejection');
                        this.querySelector('input[name="rejection_reason"]').focus();
                    }
                });
            });
        });

        // Smooth scroll for sidebar navigation
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);
                if (targetElement) {
                    targetElement.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        // Member Statistics Chart
        const memberCtx = document.getElementById('memberChart').getContext('2d');
        new Chart(memberCtx, {
            type: 'doughnut',
            data: {
                labels: ['Active Members', 'Inactive Members', 'New Members'],
                datasets: [{
                    data: [
                        <?php echo $memberStats['active_members']; ?>,
                        <?php echo $memberStats['inactive_members']; ?>,
                        <?php echo $memberStats['new_members']; ?>
                    ],
                    backgroundColor: [
                        '#4CAF50',
                        '#ff9800',
                        '#2196F3'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: {
                                size: 12
                            },
                            usePointStyle: true,
                            boxWidth: 8
                        }
                    }
                },
                layout: {
                    padding: {
                        top: 10,
                        bottom: 10
                    }
                }
            }
        });
    </script>
    <script>
        // Auto-hide success message
        document.addEventListener('DOMContentLoaded', function () {
            const successMessage = document.querySelector('.success-message');
            if (successMessage) {
                setTimeout(function () {
                    successMessage.style.opacity = '0';
                    successMessage.style.transform = 'translateX(-50%) translateY(-100px)';
                    setTimeout(function () {
                        successMessage.remove();
                    }, 500);
                }, 3000);
            }
        });

        document.getElementById('assignExerciseForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('assign_exercise.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Exercise assigned successfully!');
                        this.reset();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error assigning exercise');
                });
        });
    </script>
</body>

</html>