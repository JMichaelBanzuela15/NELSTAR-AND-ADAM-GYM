<?php
session_start();
require 'db.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['forgot_password'])) {
        $email = $_POST['email'];

        try {
            // Check if email exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->rowCount() > 0) {
                // Create password reset request
                $stmt = $conn->prepare("INSERT INTO password_reset_requests (user_email, status) VALUES (?, 'pending')");
                $stmt->execute([$email]);
                $message = "Password reset request has been approved. Please contact admin for your new password.";
            } else {
                $error = "Email not found in our system.";
            }
        } catch (PDOException $e) {
            $error = "Error processing request: " . $e->getMessage();
        }
    } else {
        // Regular login logic
        $email = $_POST['email'];
        $password = $_POST['password'];

        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['status'] = $user['status'];

                if ($user['role'] === 'admin') {
                    header('Location: dashboard.php');
                } else {
                    header('Location: index.php');
                }
                exit();
            } else {
                $error = "Invalid email or password";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background-image: url('starnel.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            margin: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            margin-bottom: 20px;
        }

        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            color: #2c3e50;
        }

        input[type="text"],
        input[type="password"],
        input[type="email"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 10px;
        }

        .register-btn {
            background-color: #2196F3;
        }

        .register-btn:hover {
            background-color: #1976D2;
        }

        button:hover {
            background-color: #388E3C;
        }

        .message,
        .error {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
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

        .forgot-password {
            text-align: center;
            margin-top: 20px;
        }

        .forgot-password a {
            color: #4CAF50;
            text-decoration: none;
        }

        .forgot-password a:hover {
            text-decoration: underline;
        }

        #forgotPasswordForm {
            display: none;
        }

        .about-container {
            max-width: 600px;
            width: 100%;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .about-container h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .about-container p {
            color: #333;
            line-height: 1.6;
        }

        @media (max-width: 480px) {

            .login-container,
            .about-container {
                padding: 20px;
            }

            button {
                font-size: 14px;
                padding: 10px;
            }
        }
    </style>
</head>

<body></body>
<div class="login-container">
    <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form id="loginForm" method="POST">
        <h2><i class="fas fa-user"></i> Login</h2>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit">Login</button>
        <button type="button" onclick="window.location.href='register.php'" class="register-btn">
            <i class="fas fa-user-plus"></i> Register
        </button>
        <div class="forgot-password">
            <a href="#" onclick="toggleForms(); return false;">Forgot Password?</a>
        </div>
    </form>

    <form id="forgotPasswordForm" method="POST">
        <h2><i class="fas fa-key"></i> Reset Password</h2>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
        </div>
        <button type="submit" name="forgot_password">Reset Password</button>
        <div class="forgot-password">
            <a href="#" onclick="toggleForms(); return false;">Back to Login</a>
        </div>
    </form>
</div>

<script>
    function toggleForms() {
        const loginForm = document.getElementById('loginForm');
        const forgotPasswordForm = document.getElementById('forgotPasswordForm');

        if (loginForm.style.display === 'none') {
            loginForm.style.display = 'block';
            forgotPasswordForm.style.display = 'none';
        } else {
            loginForm.style.display = 'none';
            forgotPasswordForm.style.display = 'block';
        }
    }
</script>
</body>

</html>