<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Classes\Database;
use App\Core\Classes\JsLoader;
use App\Core\Classes\View;
use App\Services\ForumService;
use Exception;

/**
 * Public community forum controller.
 *
 * Manages discussion categories, topic listings, thread viewing, and topic/reply submissions.
 *
 * HTTP Endpoints:
 * - GET|POST /category
 * - GET|POST /create_topic
 * - GET|POST /forum
 * - GET|POST /topic
 *
 * Authorization:
 * - Forum browsing is publicly accessible.
 * - Creating topics and posting replies requires an authenticated user session and community terms acceptance.
 *
 * Dependencies:
 * - Database (PDO wrapper)
 * - ForumService (category and thread management)
 * - LegalAcceptanceService (compliance check for community guidelines)
 * - JsLoader
 * - View::renderPage()
 */
class PublicForumController
{
    /**
     * Renders topics in a specific forum category.
     *
     * @return void
     */
    public function categoryView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $category_id = request()->has('id') ? (int) request()->get('id') : 0;
        if (!$category_id) {
            header("Location: /");
            exit;
        }
        $is_logged_in = isset($_SESSION['user_id']);

        $forumService = new ForumService(Database::getInstance());
        $category = $forumService->getCategory($category_id);

        if (!$category) {
            header("Location: /");
            exit;
        }

        $page_title = htmlspecialchars(string: $category['name']) . ' - Fórum - Lavdin';
        $is_landing_page = true;

        $topics = $forumService->getTopicsByCategory(categoryId: $category_id);
        $cat_color = $category['color'] ?? '#6366f1';
        $sscan = sscanf(string: $cat_color, format: "#%02x%02x%02x");
        $cr = $sscan[0] ?? 99;
        $cg = $sscan[1] ?? 102;
        $cb = $sscan[2] ?? 241;
        $cat_rgb = "{$cr}, {$cg}, {$cb}";
        $cat_style = "--cat-color:{$cat_color};--cat-color-rgb:{$cat_rgb};";

        JsLoader::addScript('lavdin_forum.js');
        View::renderPage('Public/Forum/category', [
            'page_title' => $page_title,
            'is_landing_page' => $is_landing_page,
            'is_logged_in' => $is_logged_in,
            'category' => $category,
            'topics' => $topics,
            'category_id' => $category_id,
            'cat_color' => $cat_color,
            'cat_rgb' => $cat_rgb,
            'cat_style' => $cat_style,
            'is_forum_page' => true
        ]);
    }

    /**
     * Handles displaying the new topic creation form and creating a new topic with initial post.
     *
     * @return void
     */
    public function createTopicView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $category_id = request()->has('category_id') ? (int) request()->get('category_id') : (request()->hasPost('category_id') ? (int) request()->post('category_id') : 0);
        if (!$category_id) {
            header("Location: /");
            exit;
        }
        $is_logged_in = isset($_SESSION['user_id']);
        // UPDATE 1: creating community content requires an authenticated Lavdin user.
        // This protects the non-JS/fallback route as well as the API endpoint.
        if (!$is_logged_in) {
            header('Location: /login');
            exit;
        }

        $user_id = (int) $_SESSION['user_id'];
        $community_acceptance_required = false;

        $forumService = new ForumService(Database::getInstance());
        $category = $forumService->getCategory($category_id);

        if (!$category) {
            header("Location: /");
            exit;
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!\App\Services\LegalAcceptanceService::hasAccepted($user_id, 'community')) {
                $community_acceptance_required = true;
                $error = 'Pred pridaním obsahu musíte prijať Pravidlá komunity (zobrazí sa okno).';
            } else {
                try {
                    // Fallback logic kept for non-JS users
                    $title = trim(request()->post('title') ?? '');
                    $content = trim(request()->post('content') ?? '');
                    // UPDATE 1: guest_name is intentionally no longer accepted for new community content.

                    if (empty($title) || empty($content)) {
                        $error = 'Vyplňte, prosím, všetky polia.';
                    } else {
                        $db = Database::getInstance();
                        $pdo = $db->getPDO();
                        $pdo->beginTransaction();
                        try {
                            $db->execute("INSERT INTO forum_topics (category_id, user_id, guest_name, title) VALUES (?, ?, ?, ?)", [$category_id, $user_id, null, $title]);
                            $topic_id = (int) $pdo->lastInsertId();

                            $db->execute("INSERT INTO forum_posts (topic_id, user_id, guest_name, content) VALUES (?, ?, ?, ?)", [$topic_id, $user_id, null, $content]);

                            $pdo->commit();
                            header("Location: topic?id=$topic_id");
                            exit;
                        } catch (\App\Core\Exceptions\HttpResponseException $e) {
                            throw $e;
                        } catch (Exception $e) {
                            $pdo->rollBack();
                            $error = 'Vyskytla sa chyba pri ukladaní témy. Skúste to prosím znova.';
                            error_log($e->getMessage());
                        }
                    }
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (\Throwable $e) {
                    error_log("create_topic POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                    error_log($e->getTraceAsString());
                    $error = 'Vyskytla sa neočakávaná chyba pri vytváraní témy.';
                }
            }
        }

        $page_title = 'Nová Téma - Fórum - Lavdin';
        $is_landing_page = true;


        $cat_color = $category['color'] ?? '#6366f1';
        $sscan = sscanf($cat_color, "#%02x%02x%02x");
        $cr = $sscan[0] ?? 99;
        $cg = $sscan[1] ?? 102;
        $cb = $sscan[2] ?? 241;
        $cat_rgb = "{$cr}, {$cg}, {$cb}";
        $cat_style = "--cat-color:{$cat_color};--cat-color-rgb:{$cat_rgb};";

        JsLoader::addScript('lavdin_forum.js');
        View::renderPage('Public/Forum/create_topic', get_defined_vars());
    }

    /**
     * Renders main forum overview listing all discussion categories and stats.
     *
     * @return void
     */
    public function forumView()
    {
        extract($GLOBALS, EXTR_SKIP);
        require_once dirname(__DIR__, 2) . '/Core/init.php';

        $page_title = 'Komunitné Fórum - Lavdin';
        $is_landing_page = false;


        $is_forum_page = true;

        $forumService = new ForumService(Database::getInstance());
        $categories = $forumService->getCategories();

        $total_topics = array_sum(array_column($categories, 'topics_count'));
        $total_posts = array_sum(array_column($categories, 'posts_count'));

        JsLoader::addScript('lavdin_forum.js');
        View::renderPage('Public/Forum/forum', [
            'page_title' => $page_title,
            'is_landing_page' => $is_landing_page,
            'is_logged_in' => $is_logged_in,
            'categories' => $categories,
            'total_topics' => $total_topics,
            'total_posts' => $total_posts,
            'is_forum_page' => $is_forum_page
        ]);
    }

    /**
     * Renders a specific discussion topic and its replies, and handles new reply submission.
     *
     * @return void
     */
    public function topicView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $topic_id = request()->has('id') ? (int) request()->get('id') : 0;
        if (!$topic_id) {
            header("Location: /");
            exit;
        }
        $is_logged_in = isset($_SESSION['user_id']);

        $forumService = new ForumService(Database::getInstance());
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $forumService->incrementTopicViews($topic_id);
        }

        $topic = $forumService->getTopic($topic_id);

        if (!$topic) {
            header("Location: /");
            exit;
        }

        $error = '';
        $community_acceptance_required = false;
        $user_id = $is_logged_in ? (int) $_SESSION['user_id'] : 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                // UPDATE 1: protect the legacy/non-JS POST path too; anonymous community replies are not allowed.
                if (!$is_logged_in) {
                    header('Location: /login');
                    exit;
                }

                if (!\App\Services\LegalAcceptanceService::hasAccepted($user_id, 'community')) {
                    $community_acceptance_required = true;
                    $error = 'Pred pridaním obsahu musíte prijať Pravidlá komunity (zobrazí sa okno).';
                } else {
                    $content = trim(request()->post('content') ?? '');

                    if (empty($content)) {
                        $error = 'Odpoveď nemôže byť prázdna.';
                    } else {
                        $uid_bind = (int) $_SESSION['user_id'];
                        try {
                            Database::getInstance()->execute("INSERT INTO forum_posts (topic_id, user_id, guest_name, content) VALUES (?, ?, ?, ?)", [$topic_id, $uid_bind, null, $content]);
                            Database::getInstance()->execute("UPDATE forum_topics SET updated_at = NOW() WHERE id = ?", [$topic_id]);
                            header("Location: topic?id=$topic_id#reply-form");
                            exit;
                        } catch (\App\Core\Exceptions\HttpResponseException $e) {
                            throw $e;
                        } catch (Exception $e) {
                            $error = 'Chyba pri pridaní odpovede: ' . $e->getMessage();
                        }
                    }
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (\Throwable $e) {
                error_log("topic POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                error_log($e->getTraceAsString());
                $error = 'Vyskytla sa neočakávaná chyba pri pridaní odpovede.';
            }
        }

        $posts = $forumService->getTopicPosts($topic_id);

        $page_title = htmlspecialchars($topic['title']) . ' - Fórum - Lavdin';
        $is_landing_page = true;


        $topic_author = trim($topic['username'] ?: (($topic['firstname'] ?? '') . ' ' . ($topic['lastname'] ?? '')));
        if (!$topic_author) {
            $topic_author = 'Anonym';
        }
        $topic_author = htmlspecialchars($topic_author);

        $cat_color = $topic['category_color'] ?? '#6366f1';
        $sscan = sscanf($cat_color, "#%02x%02x%02x");
        $cr = $sscan[0] ?? 99;
        $cg = $sscan[1] ?? 102;
        $cb = $sscan[2] ?? 241;
        $cat_rgb = "{$cr}, {$cg}, {$cb}";
        $cat_style = "--cat-color:{$cat_color};--cat-color-rgb:{$cat_rgb};";
        JsLoader::addScript('lavdin_forum.js');
        View::renderPage('Public/Forum/topic', get_defined_vars());
    }
}
