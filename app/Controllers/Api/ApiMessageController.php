<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\LegalAcceptanceService;
use App\Services\MessageService;
use Throwable;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Controller handling user-to-user and business chat messaging, polling, and read receipts.
 */
class ApiMessageController extends \App\Core\Classes\BaseController
{
    /**
     * Sends a new chat message with optional file attachments.
     *
     * @return void
     */
    public function send(): void
    {
        $this->requireMethod('POST');
        $user_id = $this->requireAuth();
        $this->requireCsrf();
        // UPDATE 1 VERIFIED: user chat sending is already login-only.
        if (!LegalAcceptanceService::hasAccepted((int)$user_id, 'community')) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'community_acceptance_required' => true, 'error' => 'community_acceptance_required', 'error_code' => 'COMMUNITY_RULES_REQUIRED', 'message' => 'Pred odoslaním správy je potrebné prijať Pravidlá komunity.']);
            exit;
        }
        // PROGRAMMER TODO (chat data model): classify business_customer vs user_to_user vs user_to_lavdin/moderation context before implementing retention/export deletion rules.

        $current_user = $_SESSION['username'];
        $sender_role = $_SESSION['role'] ?? 'user';
        // Release the session lock (DatabaseSessionHandler GET_LOCK) before slow I/O
        // (uploads, Pusher, push notifications) so concurrent same-session polls are not serialized.
        // Nothing below writes to $_SESSION; reads remain available after close.
        session_write_close();
        $msg_content = trim(request()->post('msg_content') ?? '');
        $receiver_uname = trim(request()->post('receiver_username') ?? '');

        if (!empty($_FILES['attachments']['name'][0])) {
            $upload_dir = dirname(__DIR__, 3) . '/assets/uploads/chat/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $validFiles = [];
            foreach ($_FILES['attachments']['name'] as $idx => $name) {
                if ($_FILES['attachments']['error'][$idx] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if (!\in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'txt', 'csv'])) {
                        throw new \Exception("Súbor {$name} má nepovolený formát.");
                    }
                    if ($_FILES['attachments']['size'][$idx] > 10 * 1024 * 1024) { // 10MB limit
                        throw new \Exception("Súbor {$name} prekročil limit 10MB.");
                    }
                    $validFiles[] = [
                        'tmp_name' => $_FILES['attachments']['tmp_name'][$idx],
                        'name' => $name,
                        'ext' => $ext
                    ];
                }
            }
            // Move only after all validations passed
            foreach ($validFiles as $file) {
                $new_name = uniqid('chat_', true) . '.' . $file['ext'];
                if (move_uploaded_file($file['tmp_name'], "$upload_dir$new_name")) {
                    $url = "/assets/uploads/chat/$new_name";
                    $safe_name = str_replace(['[', ']', ':'], '_', $file['name']);
                    $msg_content .= "\n[FILE:{$url}:{$safe_name}]";
                } else {
                    throw new \Exception("Nepodarilo sa nahrať súbor {$file['name']}.");
                }
            }
        }
        $msg_content = trim($msg_content);

        try {
            /** @var MessageService $messageService */
            $messageService = $this->container->get(MessageService::class);
            $message_data = $messageService->handleSendMessage($user_id, $current_user, $sender_role, $receiver_uname, $msg_content);
            $this->jsonResponse(true, ['message' => $message_data]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), (int)$e->getCode() ?: 400);
        }
    }

    /**
     * Fetches conversation messages between the authenticated user and recipient.
     *
     * @return void
     */
    public function fetch(): void
    {
        $this->requireMethod('GET');
        $my_id = $this->requireAuth();
        session_write_close();

        $current_user = $_SESSION['username'];
        $other_user = trim(request()->get('user_name') ?? '');
        $since_ts = (int) (request()->get('since_ts') ?? 0);
        // Security: mark_read removed from GET — use POST /api/messages/mark-read instead
        $mark_read = false;

        try {
            /** @var MessageService $messageService */
            $messageService = $this->container->get(MessageService::class);
            $result = $messageService->handleFetch($my_id, $current_user, $other_user, $since_ts, $mark_read, $this->container);

            $result['status'] = 'success';
            echo json_encode($result);
            exit;
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), (int)$e->getCode() ?: 400);
        }
    }

    /**
     * Retrieves chat inbox summaries, recent dialogues, and unread counts.
     *
     * @return void
     */
    public function summary(): void
    {
        $this->requireMethod('GET');
        $this->requireAuth();
        session_write_close();

        $current_user = $_SESSION['username'];

        try {
            /** @var MessageService $messageService */
            $messageService = $this->container->get(MessageService::class);
            $result = $messageService->handleSummary($current_user);
            $this->jsonResponse(true, $result);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in MessageController@summary: " . $e->getMessage());
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Mark messages as read (POST only — state-changing action)
     */
    public function markAsRead(): void
    {
        $this->requireMethod('POST');
        $my_id = $this->requireAuth();
        $this->requireCsrf();

        $current_user = $_SESSION['username'];
        $other_user = trim(request()->post('user_name') ?? '');

        try {
            /** @var MessageService $messageService */
            $messageService = $this->container->get(MessageService::class);
            $result = $messageService->handleFetch($my_id, $current_user, $other_user, 0, true, $this->container);
            $this->jsonResponse(true, ['marked_read' => true]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), (int)$e->getCode() ?: 400);
        }
    }
}
