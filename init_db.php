<?php
// Script to initialize the database
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';

try {
    // Connect without database
    $conn = new mysqli($db_host, $db_user, $db_pass);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Create database if not exists
    $sql = "CREATE DATABASE IF NOT EXISTS drupal_support";
    if ($conn->query($sql) === TRUE) {
        echo "Database created successfully\n";
    } else {
        echo "Error creating database: " . $conn->error . "\n";
    }

    // Select database
    $conn->select_db('drupal_support');

    // Read and execute SQL file
    $sql_content = file_get_contents('db.sql');
    // Remove the CREATE DATABASE and USE statements
    $sql_content = preg_replace('/CREATE DATABASE.*;/i', '', $sql_content);
    $sql_content = preg_replace('/USE.*;/i', '', $sql_content);

    // Split into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql_content)));

    foreach ($statements as $statement) {
        if (!empty($statement)) {
            if ($conn->query($statement) === TRUE) {
                echo "Executed: " . substr($statement, 0, 50) . "...\n";
            } else {
                echo "Error: " . $conn->error . "\n";
            }
        }
    }

    $conn->close();
    echo "Database initialization completed.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>