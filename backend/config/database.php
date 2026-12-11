
<?php

// =========================================
// DATABASE CONFIGURATION
// =========================================

$host = getenv('DB_HOST') ?: 'ep-cold-shape-bdmb43bj.c-8.us-east-2.aws.neon.tech';
$database = getenv('DB_NAME') ?: 'ufms_db';
$username = getenv('DB_USER') ?: 'neondb_owner';
$password = getenv('DB_PASSWORD');
$port = getenv('DB_PORT') ?: '5432';

// =========================================
// CHECK DATABASE CREDENTIALS
// =========================================

if (!$password) {
    throw new RuntimeException(
        'Database password is not configured.'
    );
}

// =========================================
// CREATE DATABASE CONNECTION
// =========================================

$dsn = "pgsql:host=$host;port=$port;dbname=$database;sslmode=require;channel_binding=require";

try {

    $pdo = new PDO(
        $dsn,
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    return $pdo;

} catch (PDOException $error) {

    error_log(
        'Database connection error: ' . $error->getMessage()
    );

    throw new RuntimeException(
        'Unable to connect to the database.'
    );
}
