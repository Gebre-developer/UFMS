
<?php

// ============================================
// 1. BASIC RESPONSE SETTINGS
// ============================================

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');


// ============================================
// 2. CORS CONFIGURATION
// ============================================

// Set this environment variable on Render:
// FRONTEND_URL=https://ufms-frontend.vercel.app

$frontendUrl = rtrim(getenv('FRONTEND_URL') ?: '', '/');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin !== '') {

    // Only allow requests from our deployed frontend.
    if ($frontendUrl === '' || $origin !== $frontendUrl) {

        http_response_code(403);

        echo json_encode([
            'success' => false,
            'message' => 'Access from this origin is not allowed.'
        ]);

        exit;
    }

    header('Access-Control-Allow-Origin: ' . $frontendUrl);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

// Allow the methods and headers used by our frontend.
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');


// ============================================
// 3. HANDLE PREFLIGHT REQUESTS
// ============================================

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}


// ============================================
// 4. SESSION COOKIE CONFIGURATION
// ============================================

$isProduction = getenv('APP_ENV') === 'production';

if (session_status() === PHP_SESSION_NONE) {

    session_name('UFMSSESSID');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isProduction,
        'httponly' => true,
        'samesite' => $isProduction ? 'None' : 'Lax'
    ]);
}


// ============================================
// 5. GET REQUEST INFORMATION
// ============================================

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$path = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

if (!is_string($path) || $path === '') {
    $path = '/';
}


// ============================================
// 6. LOAD API ROUTES
// ============================================

try {

    $routes = require __DIR__ . '/routes/api.php';

    $routeKey = $method . ' ' . $path;


    // ========================================
    // 7. FIND AND EXECUTE THE ROUTE
    // ========================================

    if (isset($routes[$routeKey])) {

        $handler = $routes[$routeKey];

        $handler();

        exit;
    }


    // ========================================
    // 8. ROUTE NOT FOUND
    // ========================================

    http_response_code(404);

    echo json_encode([
        'success' => false,
        'message' => 'API route not found.'
    ], JSON_PRETTY_PRINT);

} catch (Throwable $error) {

    // Keep technical details in the server logs.
    error_log('UFMS API error: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'An internal server error occurred.'
    ]);
}
