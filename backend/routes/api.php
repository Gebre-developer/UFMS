
<?php

// Load the Health Controller
require_once __DIR__ . '/../controllers/HealthController.php';

// Define the available API routes
return [

    // Health check route
    'GET /api/health' => function () {

        HealthController::index();

    }

];
