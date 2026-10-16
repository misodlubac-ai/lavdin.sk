<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\Forum;
use Throwable;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Controller handling community forum posts, topic creation, and search queries.
 */
class ApiForumController extends \App\Core\Classes\BaseController
{
    /**
     * Adds a new post/reply to a forum topic.
     *
     * @return void
     */
    public function addPost(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        // UPDATE 1: Community Rules require a logged-in user for forum content.
        $user_id = $this->requireAuth();
        if (!\App\Services\LegalAcceptanceService::hasAccepted((int)$user_id, 'community')) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'community_acceptance_required' => true, 'error' => 'community_acceptance_required', 'error_code' => 'COMMUNITY_RULES_REQUIRED', 'message' => 'Pred pridaním príspevku je potrebné prijať Pravidlá komunity.']);
            exit;
        }
        $topic_id = request()->hasPost('topic_id') ? (int) request()->post('topic_id') : 0;
        $content = trim(request()->post('content') ?? '');

        if (!$topic_id) {
            $this->jsonResponse(false, [], 'Topic ID is required.', 400);
        }

        if (empty($content)) {
            $this->jsonResponse(false, [], 'Content cannot be empty.', 400);
        }

        if (!Forum::topicExists($topic_id)) {
            $this->jsonResponse(false, [], 'Topic not found.', 404);
        }

        if (isset($_SESSION['last_forum_post_time']) && time() - $_SESSION['last_forum_post_time'] < 5) {
            $this->jsonResponse(false, [], 'Prosím, počkajte chvíľu pred ďalším príspevkom.', 429);
        }

        $postData = Forum::addPost($topic_id, (int)$user_id, null, $content);

        if ($postData) {
            $_SESSION['last_forum_post_time'] = time();
            $this->jsonResponse(true, ['post' => $postData]);
        } else {
            $this->jsonResponse(false, [], 'Database error.', 500);
        }
    }

    /**
     * Creates a new discussion topic within a forum category.
     *
     * @return void
     */
    public function createTopic(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        // UPDATE 1: anonymous forum topics are not allowed by the current Community Rules.
        $user_id = $this->requireAuth();
        if (!\App\Services\LegalAcceptanceService::hasAccepted((int)$user_id, 'community')) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'community_acceptance_required' => true, 'error' => 'community_acceptance_required', 'error_code' => 'COMMUNITY_RULES_REQUIRED', 'message' => 'Pred vytvorením témy je potrebné prijať Pravidlá komunity.']);
            exit;
        }
        $category_id = request()->hasPost('category_id') ? (int) request()->post('category_id') : 0;
        $title = trim(request()->post('title') ?? '');
        $content = trim(request()->post('content') ?? '');

        if (!$category_id) {
            $this->jsonResponse(false, [], 'Category ID is required.', 400);
        }

        if (empty($title) || empty($content)) {
            $this->jsonResponse(false, [], 'Title and content are required.', 400);
        }

        if (!Forum::categoryExists($category_id)) {
            $this->jsonResponse(false, [], 'Category not found.', 404);
        }

        try {
            if (isset($_SESSION['last_forum_topic_time']) && time() - $_SESSION['last_forum_topic_time'] < 10) {
                $this->jsonResponse(false, [], 'Prosím, počkajte chvíľu pred vytvorením ďalšej témy.', 429);
            }

            // UPDATE 1: the topic is authored by the authenticated user; guest_name stays null because new anonymous topics were intentionally removed.
            $topic_id = Forum::createTopic($category_id, (int)$user_id, null, $title, $content);

            $_SESSION['last_forum_topic_time'] = time();

            $this->jsonResponse(true, [
                'topic_id' => $topic_id,
                'redirect' => "/topic?id=$topic_id"
            ]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in ForumController@createTopic: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Database error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Searches forum topics and posts matching query string.
     *
     * @return void
     */
    public function search(): void
    {
        $this->requireMethod('GET');

        $q = request()->has('q') ? trim(request()->get('q')) : '';
        $results = Forum::search($q);

        $this->jsonResponse(true, ['results' => $results]);
    }
}
