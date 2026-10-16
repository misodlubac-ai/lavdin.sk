<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use App\Core\Classes\SimpleContainer;
use Throwable;

/**
 * Controller handling user and company notification retrieval, read marking, and deletion.
 */
class ApiNotificationController extends \App\Core\Classes\BaseController
{
    private Database $db;

    /**
     * Initializes controller and database instance.
     *
     * @param SimpleContainer $container
     */
    public function __construct(SimpleContainer $container)
    {
        parent::__construct($container);
        $this->db = Database::getInstance();
    }

    /**
     * Fetches recent notifications and unread count for user or company.
     *
     * @return void
     */
    public function fetchAll(): void
    {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $companyId = isset($_SESSION['company_id']) ? (int)$_SESSION['company_id'] : null;
        $role = $_SESSION['role'] ?? 'user';

        $params = [];
        if (in_array($role, ['company_admin', 'employee', 'admin'])) {
            if (!$companyId) {
                echo json_encode(['status' => 'success', 'data' => [], 'unread_count' => 0]);
                exit;
            }
            $sql = "SELECT * FROM notifications WHERE company_id = ? ORDER BY created_at DESC LIMIT 50";
            $params[] = $companyId;
        } else {
            if (!$userId) {
                echo json_encode(['status' => 'success', 'data' => [], 'unread_count' => 0]);
                exit;
            }
            $sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50";
            $params[] = $userId;
        }

        try {
            $notifications = $this->db->fetchAll($sql, $params);
            $unreadCount = 0;

            // fetchAll returns [] on false/error in our Database class, but ensure it's iterable
            if (!is_array($notifications)) {
                $notifications = [];
            }

            foreach ($notifications as $n) {
                if (isset($n['is_read']) && (int)$n['is_read'] === 0) {
                    $unreadCount++;
                }
            }

            $json = json_encode([
                'status' => 'success',
                'data' => $notifications,
                'unread_count' => $unreadCount
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

            if ($json === false) {
                echo json_encode(['status' => 'error', 'message' => json_last_error_msg()]);
                exit;
            }

            echo $json;
            exit;
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit;
        }
    }

    /**
     * Marks a specific notification or all notifications as read for the active user or company.
     *
     * Depends on: `Database::execute()` against `notifications`, `$_SESSION['user_id']`, `$_SESSION['company_id']`, `$_SESSION['role']`.
     *
     * @return void
     */
    public function markAsRead(): void
    {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit;
        }

        $data = $this->getJsonInput();
        $id = isset($data['id']) ? (int)$data['id'] : 0;

        $userId = (int)$_SESSION['user_id'];
        $companyId = isset($_SESSION['company_id']) ? (int)$_SESSION['company_id'] : null;
        $role = $_SESSION['role'] ?? 'user';

        if ($id > 0) {
            if (in_array($role, ['company_admin', 'employee', 'admin'])) {
                $this->db->execute("UPDATE notifications SET is_read = 1 WHERE id = ? AND company_id = ?", [$id, $companyId]);
            } else {
                $this->db->execute("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [$id, $userId]);
            }
        } else {
            // mark all as read
            if (in_array($role, ['company_admin', 'employee', 'admin'])) {
                $this->db->execute("UPDATE notifications SET is_read = 1 WHERE company_id = ?", [$companyId]);
            } else {
                $this->db->execute("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$userId]);
            }
        }

        echo json_encode(['status' => 'success']);
        exit;
    }

    /**
     * Deletes a specific notification or clears all notifications for the active user or company.
     *
     * Depends on: `Database::execute()` against `notifications`, `BaseController::jsonResponse()`.
     *
     * @return void
     */
    public function delete(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonResponse(false, [], 'Unauthorized', 401);
            return;
        }

        $data = $this->getJsonInput();
        $id = isset($data['id']) ? (int)$data['id'] : 0;

        $userId = (int)$_SESSION['user_id'];
        $companyId = isset($_SESSION['company_id']) ? (int)$_SESSION['company_id'] : null;
        $role = $_SESSION['role'] ?? 'user';

        if ($id > 0) {
            if (in_array($role, ['company_admin', 'employee', 'admin'])) {
                $this->db->execute("DELETE FROM notifications WHERE id = ? AND company_id = ?", [$id, $companyId]);
            } else {
                $this->db->execute("DELETE FROM notifications WHERE id = ? AND user_id = ?", [$id, $userId]);
            }
        } else {
            // mark all as read
            if (in_array($role, ['company_admin', 'employee', 'admin'])) {
                $this->db->execute("DELETE FROM notifications WHERE company_id = ?", [$companyId]);
            } else {
                $this->db->execute("DELETE FROM notifications WHERE user_id = ?", [$userId]);
            }
        }

        echo json_encode(['status' => 'success']);
        exit;
    }
}
