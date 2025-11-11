<?php
define('ALLOW_ACCESS', true);
require_once 'db_connection.php';

try {
    $queries = [
        "ALTER TABLE users
        ADD COLUMN IF NOT EXISTS full_name VARCHAR(100)",

        "ALTER TABLE users
        ADD COLUMN IF NOT EXISTS age INT",

        "ALTER TABLE users
        ADD COLUMN IF NOT EXISTS fitness_level VARCHAR(50)",

        "ALTER TABLE users
        ADD COLUMN IF NOT EXISTS health_conditions TEXT",

        "ALTER TABLE users
        ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP 
        DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    ];

    foreach ($queries as $sql) {
        if (!$conn->query($sql)) {
            throw new Exception("Error executing query: " . $conn->error);
        }
        echo "Successfully executed: " . $sql . "<br>";
    }

    echo "Table updated successfully!";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
} finally {
    $conn->close();
}
?>