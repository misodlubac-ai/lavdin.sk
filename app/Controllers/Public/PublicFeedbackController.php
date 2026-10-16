<?php

namespace App\Controllers\Public;

use App\Core\Classes\Database;

/**
 * Controller for handling public exit-intent feedback and marketing lead capture.
 *
 * HTTP Endpoints:
 * - POST /api/feedback/exit
 * - POST /api/marketing/lead
 *
 * Authorization:
 * - Public guest access allowed.
 *
 * Dependencies:
 * - Database (PDO wrapper for writing feedback and lead records)
 */
class PublicFeedbackController
{
    /**
     * Handles exit-intent feedback submission.
     *
     * HTTP Method: POST
     * Response: JSON {"success": true} or {"error": "..."}
     *
     * @return void
     */
    public function handleExitFeedback(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            return;
        }

        $reason = request()->post('reason') ?? null;
        $currentUrl = request()->post('current_url') ?? null;

        if (!$reason) {
            http_response_code(400);
            echo json_encode(['error' => 'Reason is required']);
            return;
        }

        $db = Database::getInstance();
        $db->query(
            "INSERT INTO exit_feedback (reason, current_url) VALUES (?, ?)",
            [$reason, $currentUrl]
        );

        echo json_encode(['success' => true]);
    }

    /**
     * Handles marketing lead capture popup form submission.
     *
     * HTTP Method: POST
     * Response: JSON {"success": true} or {"error": "..."}
     *
     * @return void
     */
    public function handleLeadCapture(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            return;
        }

        $email = trim((string)(request()->post('email') ?? request()->post('contact') ?? ''));
        $source = (string)(request()->post('source') ?? 'discount_popup');
        $name = request()->post('name') ? trim((string)request()->post('name')) : null;
        $phone = request()->post('phone') ? trim((string)request()->post('phone')) : null;
        $message = request()->post('message') ? trim((string)request()->post('message')) : null;

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'Valid email is required']);
            return;
        }

        $db = Database::getInstance();
        try {
            $db->query(
                "CREATE TABLE IF NOT EXISTS marketing_leads (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(255) NOT NULL,
                    source VARCHAR(100) DEFAULT 'discount_popup',
                    name VARCHAR(255) NULL,
                    phone VARCHAR(50) NULL,
                    message TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX (email), INDEX (source)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
            );

            try {
                $db->query(
                    "INSERT INTO marketing_leads (email, source, name, phone, message) VALUES (?, ?, ?, ?, ?)",
                    [$email, $source, $name, $phone, $message]
                );
            } catch (\Throwable $e) {
                // In case table exists with only legacy columns (email, source)
                $db->query(
                    "INSERT INTO marketing_leads (email, source) VALUES (?, ?)",
                    [$email, $source]
                );
            }
        } catch (\Throwable $e) {
            error_log('Error capturing marketing lead: ' . $e->getMessage());
        }

        echo json_encode(['success' => true]);
    }
}
