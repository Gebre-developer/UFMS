<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class BuildingController
{
    // GET /api/buildings
    public static function index()
    {
        // Only logged-in, active users can retrieve buildings.
        AuthMiddleware::requireAuth();

        try {
            // Connect to Neon PostgreSQL.
            $pdo = require __DIR__ . '/../config/database.php';

            // Retrieve all buildings.
            $query = $pdo->query(
                "SELECT
                    id,
                    name,
                    code,
                    campus,
                    status,
                    created_at,
                    updated_at
                 FROM buildings
                 ORDER BY name ASC"
            );

            $buildings = $query->fetchAll();

            http_response_code(200);

            echo json_encode([
                'success' => true,
                'message' => 'Buildings retrieved successfully.',
                'data' => [
                    'buildings' => $buildings
                ]
            ], JSON_PRETTY_PRINT);

            exit;

        } catch (Throwable $error) {

            error_log(
                'Building retrieval error: ' . $error->getMessage()
            );

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' => 'Unable to retrieve buildings.',
                'data' => []
            ]);

            exit;
        }
    }
}
