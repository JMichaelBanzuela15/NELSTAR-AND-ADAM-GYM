ALTER TABLE users ADD COLUMN fitness_level ENUM('beginner', 'intermediate') DEFAULT 'beginner';

CREATE TABLE IF NOT EXISTS workout_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    exercise_name VARCHAR(255) NOT NULL,
    sets_completed INT NOT NULL,
    reps_completed INT NOT NULL,
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
