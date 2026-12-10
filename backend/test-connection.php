<?php

header('Content-Type: application/json');

try {

    // Connect to the database
    $pdo = require __DIR__ . '/config/database.php';

    // Test the database connection
    $statement = $pdo->query(
        "SELECT current_database() AS database_name,
                current_user AS username"
    );

    $result = $statement->fetch();

    // Return successful result
    echo json_encode([
        'success' => true,
        'message' => 'UFMS connected to Neon successfully!',
        'database' => $result['database_name'],
        'username' => $result['username']
    ], JSON_PRETTY_PRINT);

} catch (Throwable $error) {

    // Record the actual error
    error_log($error->getMessage());

    // Return a safe error message
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Database connection test failed.'
    ], JSON_PRETTY_PRINT);

}


//npg_K6sw1OBXpCnH