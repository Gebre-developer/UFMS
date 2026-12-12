<?php

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/MaintenanceStaff.php';

class MaintenanceStaffController
{
    /**
     * Send a JSON response.
     */
    private static function respond(
        int $statusCode,
        bool $success,
        string $message,
        array $data = []
    ): void {
        http_response_code($statusCode);

        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data
        ]);

        exit;
    }

    /**
     * Connect to the database and create the model.
     */
    private static function model(): MaintenanceStaff
    {
        $pdo = require __DIR__ . '/../config/database.php';

        return new MaintenanceStaff($pdo);
    }

    /**
     * GET /api/maintenance-staff
     *
     * Only administrators can view the staff directory.
     */
    public static function index(): void
    {
        AuthMiddleware::requireRole(['admin']);

        try {
            $staff = self::model()->getAll();

            self::respond(
                200,
                true,
                'Maintenance staff retrieved successfully.',
                ['staff' => $staff]
            );

        } catch (Throwable $error) {

            error_log(
                'Maintenance staff retrieval error: ' .
                $error->getMessage()
            );

            self::respond(
                500,
                false,
                'Unable to retrieve maintenance staff.'
            );
        }
    }

    /**
     * POST /api/maintenance-staff
     *
     * Create a staff login account and profile.
     */
    public static function store(): void
    {
        AuthMiddleware::requireRole(['admin']);

        try {
            $input = json_decode(
                file_get_contents('php://input'),
                true
            );

            if (!is_array($input)) {
                self::respond(
                    400,
                    false,
                    'Invalid JSON request.'
                );
            }

            $fullName = trim($input['full_name'] ?? '');
            $email = strtolower(trim($input['email'] ?? ''));
            $password = $input['password'] ?? '';
            $phone = trim($input['phone'] ?? '');
            $department = trim($input['department'] ?? '');
            $position = trim($input['position'] ?? '');
            $skill = trim($input['skill'] ?? '');
            $availability = $input['availability'] ?? 'available';

            // Validate required fields.
            if (
                $fullName === '' ||
                $email === '' ||
                $password === '' ||
                $position === '' ||
                $skill === ''
            ) {
                self::respond(
                    422,
                    false,
                    'Please provide all required staff information.'
                );
            }

            // Validate email.
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                self::respond(
                    422,
                    false,
                    'Please enter a valid email address.'
                );
            }

            // Validate password.
            if (strlen($password) < 8) {
                self::respond(
                    422,
                    false,
                    'Password must contain at least 8 characters.'
                );
            }

            // Validate availability.
            if (!in_array(
                $availability,
                ['available', 'unavailable'],
                true
            )) {
                self::respond(
                    422,
                    false,
                    'Invalid staff availability.'
                );
            }

            // Hash the password before database storage.
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $staff = self::model()->createStaff([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'department' => $department !== '' ? $department : null,
                'position' => $position,
                'skill' => $skill,
                'availability' => $availability,
                'password_hash' => $passwordHash
            ]);

            self::respond(
                201,
                true,
                'Staff account created successfully.',
                ['staff' => $staff]
            );

        } catch (PDOException $error) {

            // PostgreSQL unique violation.
            if ($error->getCode() === '23505') {
                self::respond(
                    409,
                    false,
                    'An account with this email already exists.'
                );
            }

            error_log(
                'Staff creation database error: ' .
                $error->getMessage()
            );

            self::respond(
                500,
                false,
                'Unable to create the staff account.'
            );

        } catch (Throwable $error) {

            error_log(
                'Staff creation error: ' .
                $error->getMessage()
            );

            self::respond(
                500,
                false,
                'Unable to create the staff account.'
            );
        }
    }
}
