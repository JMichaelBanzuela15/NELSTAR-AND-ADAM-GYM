<?php
require 'db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS exercise_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        exercise_id INT NOT NULL,
        action_type ENUM('assigned', 'completed', 'requested', 'approved', 'rejected') NOT NULL,
        action_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        notes TEXT,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (exercise_id) REFERENCES exercises(id)
    )";
    
    $conn->exec($sql);
    echo "Exercise history table created successfully";
} catch(PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}
