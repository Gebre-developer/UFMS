<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/MaintenanceRequest.php';

class MaintenanceRequestController
{
    private static function respond(
        bool $success,
        string $message,
        array $data = [],
        int $status = 200
    ) {
        http_response_code($status);

        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data
        ], JSON_PRETTY_PRINT);

        exit;
    }

    private static function getRequestData()
    {
        $data = json_decode(
            file_get_contents('php://input'),
            true
        );

        return is_array($data) ? $data : [];
    }

    // =========================================
    // CREATE A MAINTENANCE REQUEST
    // POST /api/maintenance-requests
    // =========================================

    public static function store()
    {
        // Verify the logged-in user.
        $user = AuthMiddleware::requireAuth();

        $data = self::getRequestData();

        $buildingId = $data['building_id'] ?? '';
        $location = trim($data['location'] ?? '');
        $category = trim($data['category'] ?? '');
        $priority = strtolower(trim($data['priority'] ?? 'medium'));
        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');

        // Validate required information.
        if (
            !filter_var($buildingId, FILTER_VALIDATE_INT) ||
            (int) $buildingId <= 0 ||
            $location === '' ||
            $category === '' ||
            $title === '' ||
            $description === ''
        ) {
            self::respond(
                false,
                'Please provide all required report information.',
                [],
                422
            );
        }

        // Validate field lengths.
        if (
            strlen($location) > 150 ||
            strlen($category) > 60 ||
            strlen($title) > 180 ||
            strlen($description) > 5000
        ) {
            self::respond(
                false,
                'One or more fields exceed the allowed length.',
                [],
                422
            );
        }

        // Only allow the defined priority values.
        if (!in_array(
            $priority,
            ['low', 'medium', 'high', 'urgent'],
            true
        )) {
            self::respond(
                false,
                'Please select a valid priority.',
                [],
                422
            );
        }

        try {
            $pdo = require __DIR__ . '/../config/database.php';

            $model = new MaintenanceRequest($pdo);

            $request = $model->create(
                [
                    'building_id' => (int) $buildingId,
                    'location' => $location,
                    'category' => $category,
                    'priority' => $priority,
                    'title' => $title,
                    'description' => $description
                ],
                (int) $user['id']
            );

            self::respond(
                true,
                'Maintenance request submitted successfully.',
                [
                    'request' => $request
                ],
                201
            );

        } catch (PDOException $error) {

            error_log(
                'Maintenance request database error: ' .
                $error->getMessage()
            );

            self::respond(
                false,
                'The request could not be saved.',
                [],
                500
            );

        } catch (Throwable $error) {

            error_log(
                'Maintenance request error: ' .
                $error->getMessage()
            );

            self::respond(
                false,
                'An unexpected error occurred.',
                [],
                500
            );
        }
    }

    // =========================================
    // GET MAINTENANCE REQUESTS
    // GET /api/maintenance-requests
    // =========================================

    public static function index()
    {
        $user = AuthMiddleware::requireAuth();

        try {
            $pdo = require __DIR__ . '/../config/database.php';

            $model = new MaintenanceRequest($pdo);

            $requests = $model->getVisibleTo($user);

            self::respond(
                true,
                'Maintenance requests retrieved successfully.',
                [
                    'requests' => $requests
                ]
            );

        } catch (Throwable $error) {

            error_log(
                'Maintenance request retrieval error: ' .
                $error->getMessage()
            );

            self::respond(
                false,
                'Unable to retrieve maintenance requests.',
                [],
                500
            );
        }
    }
}
