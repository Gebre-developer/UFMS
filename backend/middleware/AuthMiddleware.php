<?php

class AuthMiddleware
{
    // Send a JSON response and stop execution.
    private static function respond($message, $status)
    {
        http_response_code($status);

        echo json_encode([
            'success' => false,
            'message' => $message,
            'data' => []
        ]);

        exit;
    }

    // Check whether the user is logged in.
    public static function requireAuth()
    {
        // Start the session if it has not started.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        // Check whether the session contains a user ID.
        if (empty($_SESSION['user_id'])) {
            self::respond(
                'Authentication required. Please log in.',
                401
            );
        }

        try {
            // Connect to the database.
            $pdo = require __DIR__ . '/../config/database.php';

            // Find the current active user.
            $query = $pdo->prepare(
                "SELECT
                    id,
                    full_name,
                    email,
                    phone,
                    department,
                    role,
                    status
                 FROM users
                 WHERE id = :id
                 AND status = 'active'"
            );

            $query->execute([
                'id' => $_SESSION['user_id']
            ]);

            $user = $query->fetch();

            // Reject users who no longer have active accounts.
            if (!$user) {
                $_SESSION = [];
                session_destroy();

                self::respond(
                    'Your account is not active. Please log in again.',
                    401
                );
            }

            // Return the authenticated user.
            return $user;

        } catch (Throwable $error) {

            error_log(
                'Authentication middleware error: ' .
                $error->getMessage()
            );

            self::respond(
                'Unable to verify your authentication.',
                500
            );
        }
    }

    // Check whether the logged-in user has an allowed role.
    public static function requireRole(array $allowedRoles)
    {
        // First, verify authentication.
        $user = self::requireAuth();

        // Then, check the user's role.
        if (!in_array($user['role'], $allowedRoles, true)) {
            self::respond(
                'You do not have permission to access this resource.',
                403
            );
        }

        return $user;
    }
}
