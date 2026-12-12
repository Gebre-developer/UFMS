<?php

class MaintenanceRequest
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Create a new maintenance request.
    public function create(array $data, int $reporterId)
    {
        // Generate a reference code for the request.
        $requestCode = 'REQ-' .
            date('Ymd') . '-' .
            strtoupper(bin2hex(random_bytes(3)));

        $query = $this->pdo->prepare(
            "INSERT INTO maintenance_requests
            (
                request_code,
                reporter_id,
                building_id,
                location,
                category,
                priority,
                title,
                description,
                status
            )
            VALUES
            (
                :request_code,
                :reporter_id,
                :building_id,
                :location,
                :category,
                :priority,
                :title,
                :description,
                'pending'
            )
            RETURNING *"
        );

        $query->execute([
            'request_code' => $requestCode,
            'reporter_id' => $reporterId,
            'building_id' => $data['building_id'],
            'location' => $data['location'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'title' => $data['title'],
            'description' => $data['description']
        ]);

        return $query->fetch();
    }

    // Retrieve requests visible to the current user.
    public function getVisibleTo(array $user)
    {
        $sql = "
            SELECT
                mr.id,
                mr.request_code,
                mr.reporter_id,
                mr.building_id,
                mr.location,
                mr.category,
                mr.priority,
                mr.title,
                mr.description,
                mr.status,
                mr.assigned_to,
                mr.image_url,
                mr.created_at,
                mr.updated_at,
                b.name AS building_name,
                b.code AS building_code,
                reporter.full_name AS reporter_name,
                assigned.full_name AS assigned_staff_name
            FROM maintenance_requests mr
            INNER JOIN buildings b
                ON mr.building_id = b.id
            INNER JOIN users reporter
                ON mr.reporter_id = reporter.id
            LEFT JOIN users assigned
                ON mr.assigned_to = assigned.id
        ";

        // Administrators can view all requests.
        if ($user['role'] === 'admin') {
            $query = $this->pdo->query(
                $sql . " ORDER BY mr.created_at DESC"
            );

            return $query->fetchAll();
        }

        // Staff can view requests assigned to them.
        if ($user['role'] === 'staff') {
            $query = $this->pdo->prepare(
                $sql . "
                WHERE mr.assigned_to = :user_id
                ORDER BY mr.created_at DESC"
            );
        } else {
            // Students and faculty can view their own requests.
            $query = $this->pdo->prepare(
                $sql . "
                WHERE mr.reporter_id = :user_id
                ORDER BY mr.created_at DESC"
            );
        }

        $query->execute([
            'user_id' => $user['id']
        ]);

        return $query->fetchAll();
    }
}
