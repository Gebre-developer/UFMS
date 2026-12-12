<?php

class User
{
    private PDO $pdo;

    // Receive the database connection.
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Find a user using their ID.
    public function findById($id)
    {
        $query = $this->pdo->prepare(
            "SELECT
                id,
                full_name,
                email,
                phone,
                department,
                role,
                status,
                created_at
             FROM users
             WHERE id = :id"
        );

        $query->execute([
            'id' => $id
        ]);

        return $query->fetch();
    }

    // Find a user using their email.
    public function findByEmail($email)
    {
        $query = $this->pdo->prepare(
            "SELECT *
             FROM users
             WHERE email = :email"
        );

        $query->execute([
            'email' => strtolower(trim($email))
        ]);

        return $query->fetch();
    }

    // Create a new user account.
    public function create(array $userData)
    {
        $query = $this->pdo->prepare(
            "INSERT INTO users (
                full_name,
                email,
                phone,
                department,
                password_hash,
                role,
                status
            )
            VALUES (
                :full_name,
                :email,
                :phone,
                :department,
                :password_hash,
                :role,
                :status
            )
            RETURNING
                id,
                full_name,
                email,
                phone,
                department,
                role,
                status"
        );

        $query->execute([
            'full_name' => trim($userData['full_name']),
            'email' => strtolower(trim($userData['email'])),
            'phone' => $userData['phone'] ?? null,
            'department' => $userData['department'] ?? null,
            'password_hash' => $userData['password_hash'],
            'role' => $userData['role'],
            'status' => $userData['status']
        ]);

        return $query->fetch();
    }

    // Get all users.
    public function getAll()
    {
        $query = $this->pdo->query(
            "SELECT
                id,
                full_name,
                email,
                phone,
                department,
                role,
                status,
                created_at
             FROM users
             ORDER BY created_at DESC"
        );

        return $query->fetchAll();
    }
}
