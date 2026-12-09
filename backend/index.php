<?php

// Set the response format
header('Content-Type: application/json; charset=utf-8');

// Get the HTTP method
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Get the URL path
$path = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

// Load all API routes
$routes = require __DIR__ . '/routes/api.php';

// Combine method and path
$routeKey = $method . ' ' . $path;

// Check whether the requested route exists
if (isset($routes[$routeKey])) {

    // Execute the matching route
    $handler = $routes[$routeKey];
    $handler();

    exit;
}

// Route not found
http_response_code(404);

echo json_encode([
    'success' => false,
    'message' => 'API route not found.'
], JSON_PRETTY_PRINT);
