
<?php

// Load controllers
require_once __DIR__ . '/../controllers/HealthController.php';
require_once __DIR__ . '/../controllers/AuthController.php';

// Define available API routes
return [

    // Health check
    'GET /api/health' => function () {
        HealthController::index();
    },

    // User registration
    'POST /api/auth/register' => function () {
        AuthController::register();
    },

    // User login
    'POST /api/auth/login' => function () {
        AuthController::login();
    },

    // Check current user session
    'GET /api/auth/me' => function () {
        AuthController::me();
    },

    // User logout
    'POST /api/auth/logout' => function () {
        AuthController::logout();
    }

];
