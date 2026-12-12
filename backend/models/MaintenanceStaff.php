<?php

class MaintenanceStaff
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Get all staff members with their assigned task counts.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                u.id,
                u.full_name,
                u.email,
                u.phone,
                u.department,
                u.status AS account_status,
                u.created_at,

                p.position,
                p.skill,
                p.availability,

                COALESCE(t.assigned_tasks, 0) AS assigned_tasks

            FROM users u

            INNER JOIN maintenance_staff_profiles p
                ON p.user_id = u.id

            LEFT JOIN (
                SELECT
                    assigned_to,
                    COUNT(*) AS assigned_tasks
                FROM maintenance_requests
                WHERE status NOT IN ('completed', 'rejected')
                GROUP BY assigned_to
            ) t ON t.assigned_to = u.id

            WHERE u.role = 'staff'

            ORDER BY u.created_at DESC
        ";

        $query = $this->pdo->query($sql);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a staff account and its professional profile.
     */
    public function createStaff(array $data): array
    {
        try {
            $this->pdo->beginTransaction();

            // Create the staff login account.
            $userSql = "
                INSERT INTO users (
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
                    'staff',
                    'active'
                )
                RETURNING id
            ";

            $userQuery = $this->pdo->prepare($userSql);

            $userQuery->execute([
                ':full_name' => $data['full_name'],
                ':email' => $data['email'],
                ':phone' => $data['phone'],
                ':department' => $data['department'],
                ':password_hash' => $data['password_hash']
            ]);

            $userId = $userQuery->fetchColumn();

            // Create the professional staff profile.
            $profileSql = "
                INSERT INTO maintenance_staff_profiles (
                    user_id,
                    position,
                    skill,
                    availability
                )
                VALUES (
                    :user_id,
                    :position,
                    :skill,
                    :availability
                )
            ";

            $profileQuery = $this->pdo->prepare($profileSql);

            $profileQuery->execute([
                ':user_id' => $userId,
                ':position' => $data['position'],
                ':skill' => $data['skill'],
                ':availability' => $data['availability']
            ]);

            // Save both records together.
            $this->pdo->commit();

            return $this->getById($userId);

        } catch (Throwable $error) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    /**
     * Find one staff member.
     */
    public function getById(int $userId): array
    {
        $sql = "
            SELECT
                u.id,
                u.full_name,
                u.email,
                u.phone,
                u.department,
                u.status AS account_status,
                u.created_at,

                p.position,
                p.skill,
                p.availability,

                (
                    SELECT COUNT(*)
                    FROM maintenance_requests mr
                    WHERE mr.assigned_to = u.id
                    AND mr.status NOT IN ('completed', 'rejected')
                ) AS assigned_tasks

            FROM users u

            INNER JOIN maintenance_staff_profiles p
                ON p.user_id = u.id

            WHERE u.id = :user_id
            AND u.role = 'staff'
        ";

        $query = $this->pdo->prepare($sql);

        $query->execute([
            ':user_id' => $userId
        ]);

        $staff = $query->fetch(PDO::FETCH_ASSOC);

        if (!$staff) {
            throw new RuntimeException('Staff member not found.');
        }

        return $staff;
    }
}
