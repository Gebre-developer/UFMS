<?php

class HealthController
{
    // Check whether the UFMS API is running
    public static function index()
    {
        // Return successful HTTP status
        http_response_code(200);

        // Prepare the response
        $response = [
            'success' => true,
            'message' => 'UFMS API is running successfully!'
        ];

        // Send the response as JSON
        echo json_encode($response, JSON_PRETTY_PRINT);
    }
}
