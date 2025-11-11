<?php
define('ALLOW_ACCESS', true);
require_once 'db_connection.php';

$queries = [
    "ALTER TABLE users
    ADD COLUMN IF NOT EXISTS full_name VARCHAR(100) NOT NULL DEFAULT ''",

    "ALTER TABLE users
    ADD COLUMN IF NOT EXISTS age INT",

    "ALTER TABLE users
    ADD COLUMN IF NOT EXISTS fitness_level VARCHAR(50)",

    "ALTER TABLE users
    ADD COLUMN IF NOT EXISTS health_conditions TEXT",

    "ALTER TABLE users
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",

    "ALTER TABLE users
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
];

foreach ($queries as $query) {
    if (!$conn->query($query)) {
        echo "Error executing query: " . $conn->error . "\n";
    } else {
        echo "Query executed successfully\n";
    }
}

$conn->close();
echo "Database setup completed!";
?>