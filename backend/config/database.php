<?php

// Database connection settings
$host = getenv('DB_HOST') ?: 'ep-cold-shape-bdmb43bj.c-8.us-east-2.aws.neon.tech';
$database = getenv('DB_NAME') ?: 'ufms_db';
$username = getenv('DB_USER') ?: 'neondb_owner';
$password = getenv('DB_PASSWORD');
$port = getenv('DB_PORT') ?: '5432';

// Check database password
if (empty($password)) {
    throw new RuntimeException('Database password is not configured.');
}

// PostgreSQL connection string
$dsn = "pgsql:host=$host;port=$port;dbname=$database;sslmode=require;channel_binding=require";

try {
    $pdo = new PDO($dsn, $username, $password);

    // Configure PDO
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    return $pdo;

} catch (PDOException $error) {
    error_log('Database connection error: ' . $error->getMessage());

    throw new RuntimeException('Unable to connect to the database.');
}
