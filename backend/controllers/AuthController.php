
<?php

class AuthController
{
    private static function db()
    {
        return require __DIR__ . '/../config/database.php';
    }

    private static function respond($success, $message, $data = [], $status = 200)
    {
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
        $data = json_decode(file_get_contents('php://input'), true);

        return is_array($data) ? $data : [];
    }

    private static function safeUser($user)
    {
        return [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'department' => $user['department'],
            'role' => $user['role'],
            'status' => $user['status']
        ];
    }

    // =========================================
    // REGISTER STUDENT OR FACULTY
    // =========================================

    public static function register()
    {
        $data = self::getRequestData();

        $fullName = trim($data['full_name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $phone = trim($data['phone'] ?? '');
        $department = trim($data['department'] ?? '');
        $role = $data['role'] ?? '';
        $password = $data['password'] ?? '';

        // Only students and faculty can register publicly.
        if (
            $fullName === '' ||
            $email === '' ||
            $password === '' ||
            !in_array($role, ['student', 'faculty'], true)
        ) {
            self::respond(
                false,
                'Please provide valid registration information.',
                [],
                422
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::respond(false, 'Please enter a valid email address.', [], 422);
        }

        if (strlen($password) < 8 || strlen($password) > 4096) {
            self::respond(
                false,
                'Password must contain at least 8 characters.',
                [],
                422
            );
        }

        try {
            $pdo = self::db();

            // Check whether the email already exists.
            $check = $pdo->prepare(
                'SELECT id FROM users WHERE email = :email'
            );

            $check->execute([
                'email' => $email
            ]);

            if ($check->fetch()) {
                self::respond(
                    false,
                    'This email address is already registered.',
                    [],
                    409
                );
            }

            // Securely hash the password.
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Automatically activate students and faculty.
            $insert = $pdo->prepare(
                "INSERT INTO users
                (
                    full_name,
                    email,
                    phone,
                    department,
                    password_hash,
                    role,
                    status
                )
                VALUES
                (
                    :full_name,
                    :email,
                    :phone,
                    :department,
                    :password_hash,
                    :role,
                    'active'
                )
                RETURNING id, full_name, email, phone, department, role, status"
            );

            $insert->execute([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'department' => $department !== '' ? $department : null,
                'password_hash' => $passwordHash,
                'role' => $role
            ]);

            $user = $insert->fetch();

            self::respond(
                true,
                'Registration successful. You can now log in.',
                [
                    'user' => self::safeUser($user)
                ],
                201
            );

        } catch (PDOException $error) {

            // PostgreSQL unique constraint violation.
            if ($error->getCode() === '23505') {
                self::respond(
                    false,
                    'This email address is already registered.',
                    [],
                    409
                );
            }

            error_log('Registration error: ' . $error->getMessage());

            self::respond(
                false,
                'Registration could not be completed.',
                [],
                500
            );

        } catch (Throwable $error) {

            error_log('Registration error: ' . $error->getMessage());

            self::respond(
                false,
                'An unexpected error occurred during registration.',
                [],
                500
            );
        }
    }

    // =========================================
    // LOGIN
    // =========================================

    public static function login()
    {
        $data = self::getRequestData();

        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        if ($email === '' || $password === '') {
            self::respond(
                false,
                'Email and password are required.',
                [],
                422
            );
        }

        try {
            $pdo = self::db();

            $query = $pdo->prepare(
                'SELECT * FROM users WHERE email = :email'
            );

            $query->execute([
                'email' => $email
            ]);

            $user = $query->fetch();

            if (
                !$user ||
                !password_verify($password, $user['password_hash'])
            ) {
                self::respond(
                    false,
                    'Incorrect email or password.',
                    [],
                    401
                );
            }

            // Pending and suspended accounts cannot log in.
            if ($user['status'] !== 'active') {
                self::respond(
                    false,
                    'Your account is not active. Please contact the administrator.',
                    [],
                    403
                );
            }

            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];

            self::respond(
                true,
                'Login successful.',
                [
                    'user' => self::safeUser($user)
                ]
            );

        } catch (Throwable $error) {

            error_log('Login error: ' . $error->getMessage());

            self::respond(
                false,
                'Login could not be completed.',
                [],
                500
            );
        }
    }

    // =========================================
    // CHECK CURRENT LOGIN SESSION
    // =========================================

    public static function me()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            self::respond(
                false,
                'You are not logged in.',
                [],
                401
            );
        }

        try {
            $pdo = self::db();

            $query = $pdo->prepare(
                "SELECT *
                 FROM users
                 WHERE id = :id
                 AND status = 'active'"
            );

            $query->execute([
                'id' => $_SESSION['user_id']
            ]);

            $user = $query->fetch();

            if (!$user) {
                $_SESSION = [];
                session_destroy();

                self::respond(
                    false,
                    'Your account is not active.',
                    [],
                    401
                );
            }

            self::respond(
                true,
                'Authenticated user.',
                [
                    'user' => self::safeUser($user)
                ]
            );

        } catch (Throwable $error) {

            error_log('Session check error: ' . $error->getMessage());

            self::respond(
                false,
                'Unable to check your session.',
                [],
                500
            );
        }
    }

    // =========================================
    // LOGOUT
    // =========================================

    public static function logout()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {

            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]);
        }

        session_destroy();

        self::respond(
            true,
            'You have logged out successfully.'
        );
    }
}
