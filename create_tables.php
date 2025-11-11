<?php
require 'db.php';

try {
    // Create exercise_requests table
    $conn->exec("CREATE TABLE IF NOT EXISTS exercise_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        exercise_name VARCHAR(255) NOT NULL,
        status VARCHAR(20) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");

    // Create user_progress table
    $conn->exec("CREATE TABLE IF NOT EXISTS user_progress (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        total_exercises_completed INT DEFAULT 0,
        current_level VARCHAR(20) DEFAULT 'Beginner',
        progress_points INT DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");

    echo "Tables created successfully!";
} catch(PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}
?>
