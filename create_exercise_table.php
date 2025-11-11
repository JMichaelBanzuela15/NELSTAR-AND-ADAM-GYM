<?php
require 'db.php';

try {
    // Create exercises table
    $sql = "CREATE TABLE IF NOT EXISTS exercises (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        gif_path VARCHAR(255) NOT NULL,
        category ENUM('Body Building', 'Weight Reducing') NOT NULL,
        beginner_reps INT NOT NULL,
        beginner_sets INT NOT NULL,
        intermediate_reps INT NOT NULL,
        intermediate_sets INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $conn->exec($sql);
    echo "Exercises table created successfully";
} catch(PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}
?>
