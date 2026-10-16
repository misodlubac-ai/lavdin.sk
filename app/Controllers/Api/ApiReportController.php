<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\BaseController;
use App\Core\Classes\Database;
use Throwable;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * API Controller for receiving EU Digital Services Act (DSA) illegal/inappropriate content reports.
 *
 * Depends on:
 * - `App\Core\Classes\BaseController`, `App\Core\Classes\Database`
 * - Table: `dsa_reports`
 */
class ApiReportController extends BaseController
{
    /**
     * Validates and stores a DSA content report (`dsa_reports`) from an authenticated or guest reporter.
     *
     * @return void
     */
    public function createReport(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $content_type = $_SERVER['CONTENT_TYPE'] ?? '';
        $input = (strpos($content_type, 'application/json') !== false)
            ? ($GLOBALS['JSON_INPUT'] ?? ($GLOBALS['JSON_INPUT'] ?? json_decode($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"), true)) ?? [])
            : request()->getPostArray();

        $target_type = trim($input['target_type'] ?? '');
        $target_id = (int) ($input['target_id'] ?? 0);
        $reason_category = trim($input['reason_category'] ?? '');
        $details = trim($input['details'] ?? '');
        $reporter_email = trim($input['reporter_email'] ?? '');

        $target_url = trim((string)($input['target_url'] ?? $input['content_url'] ?? $input['url'] ?? ''));

        if (empty($target_type) || empty($reason_category) || empty($details)) {
            $this->jsonResponse(false, [], 'Missing required fields', 400);
        }
        if ($target_id <= 0 && empty($target_url) && $target_type !== 'general') {
            $this->jsonResponse(false, [], 'Missing target id or content URL', 400);
        }

        $reporter_user_id = $_SESSION['user_id'] ?? null;
        $reporter_name = trim((string)($input['reporter_name'] ?? '')) ?: null;

        if ($reporter_user_id && !$reporter_name) {
            $reporter_name = $_SESSION['name'] ?? ($_SESSION['meno'] ?? '') . ' ' . ($_SESSION['priezvisko'] ?? '');
            $reporter_name = trim((string)$reporter_name) ?: null;
        }

        try {
            $db = Database::getInstance();
            $pdo = $db->getPDO();

            try {
                $stmt = $pdo->prepare("
                    INSERT INTO dsa_reports (
                        target_type, target_id, target_url, reporter_user_id, reporter_name, reporter_email, reason_category, details, status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'received', NOW())
                ");
                $stmt->execute([
                    $target_type,
                    $target_id,
                    $target_url !== '' ? $target_url : null,
                    $reporter_user_id,
                    $reporter_name,
                    $reporter_email,
                    $reason_category,
                    $details
                ]);
            } catch (\Throwable $e) {
                $fullDetails = ($target_url !== '') ? "URL: {$target_url}\n\n{$details}" : $details;
                $db->execute("
                    INSERT INTO dsa_reports (
                        target_type, target_id, reporter_user_id, reporter_name, reporter_email, reason_category, details, status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'received', NOW())
                ", [
                    $target_type,
                    $target_id,
                    $reporter_user_id,
                    $reporter_name,
                    $reporter_email,
                    $reason_category,
                    $fullDetails
                ]);
            }

            $reportId = (int)$pdo->lastInsertId();
            $this->jsonResponse(true, ['report_id' => $reportId], 'Report submitted successfully');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ApiReportController@createReport: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Internal server error', 500);
        }
    }
}
