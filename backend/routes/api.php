<?php

require_once __DIR__ . '/../controllers/HealthController.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/BuildingController.php';
require_once __DIR__ . '/../controllers/MaintenanceRequestController.php';
require_once __DIR__ . '/../controllers/MaintenanceStaffController.php';

return [

    // Health
    'GET /api/health' => function () {
        HealthController::index();
    },

    // Authentication
    'POST /api/auth/register' => function () {
        AuthController::register();
    },

    'POST /api/auth/login' => function () {
        AuthController::login();
    },

    'GET /api/auth/me' => function () {
        AuthController::me();
    },

    'POST /api/auth/logout' => function () {
        AuthController::logout();
    },

    // Buildings
    'GET /api/buildings' => function () {
        BuildingController::index();
    },

    // Maintenance requests
    'POST /api/maintenance-requests' => function () {
        MaintenanceRequestController::store();
    },

    'GET /api/maintenance-requests' => function () {
        MaintenanceRequestController::index();
    },

    // Maintenance staff
    'GET /api/maintenance-staff' => function () {
        MaintenanceStaffController::index();
    },

    'POST /api/maintenance-staff' => function () {
        MaintenanceStaffController::store();
    }

];
