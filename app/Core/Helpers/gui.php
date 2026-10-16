<?php

use App\Core\Http\Request;
use App\Core\Http\Response;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * UI Helpers for standardizing the GUI components.
 */

if (!function_exists('request')) {
    /**
     * Resolves the current HTTP Request singleton from the service container.
     *
     * @return Request Current request representation
     */
    function request(): Request
    {
        return $GLOBALS['app']->get(Request::class);
    }
}

if (!function_exists('json_response')) {
    /**
     * Summary of json_response
     * @param bool $success
     * @param array $data
     * @param mixed $error
     * @param int $code
     * @param array $field_errors
     * @return never
     */
    function json_response(bool $success, array $data = [], ?string $error = null, int $code = 200, array $field_errors = []): void
    {
        // Clean any previously buffered output (warnings, notices, whitespace) to ensure valid JSON
        if (ob_get_length()) {
            ob_clean();
        }
        if (!headers_sent()) {
            http_response_code($code);
            header('Content-Type: application/json');
            header('Cache-Control: no-cache, must-revalidate');
            header('Expires: 0');
            if (class_exists(Response::class)) {
                $durationMs = Response::calculateDuration();
                header("Server-Timing: total;dur={$durationMs}");
            }
        }
        if (class_exists(Response::class)) {
            $durationMs = Response::calculateDuration();
            Response::logSlowRequest($durationMs);
        }
        $response = ['success' => (bool) $success, 'data' => $data, 'timestamp' => time()];
        if ($error !== null) {
            $response['error'] = $error;
        }
        if (!empty($field_errors)) {
            $response['field_errors'] = $field_errors;
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('gui_card_start')) {
    /**
     * Summary of gui_card_start
     * @param string $title
     * @param string $icon
     * @param string $class
     * @return void
     */
    function gui_card_start(string $title = "", string $icon = "", string $class = ""): void
    {
        echo '<div class="section-card shadow-sm mb-4 border-0 ' . attr($class) . '">';
        if ($title) {
            echo '<div class="card-header  border-bottom-0 py-3 d-flex align-items-center">';
            if ($icon) {
                echo '<i class="' . attr($icon) . ' me-2 text-primary"></i>';
            }
            echo '<h5 class="d-flex m-0 font-weight-bold text-main">' . e($title) . '</h5>';
            echo '</div>';
        }
        echo '<div class="card-modern">';
    }
}

if (!function_exists('gui_card_end')) {
    /**
     * Summary of gui_card_end
     * @return void
     */
    function gui_card_end(): void
    {
        echo '</div></div>';
    }
}

if (!function_exists('gui_btn')) {
    /**
     * Summary of gui_btn
     * @param string $text
     * @param string $type
     * @param string $class
     * @param string $attrs
     * @return string
     */
    function gui_btn(string $text, string $type = "submit", string $class = "btn-primary-custom", string $attrs = ""): string
    {
        return "<button type=\"" . attr($type) . "\" class=\"btn " . attr($class) . "\" $attrs>" . e($text) . "</button>";
    }
}

if (!function_exists('gui_alert')) {
    /**
     * Summary of gui_alert
     * @param string $message
     * @param string $type
     * @param bool $dismissible
     * @return string
     */
    function gui_alert(string $message, string $type = "success", bool $dismissible = true): string
    {
        $class = "alert alert-" . attr($type) . " " . ($dismissible ? "alert-dismissible fade show" : "");
        $btn = $dismissible ? '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' : '';
        return "<div class=\"$class\" role=\"alert\">" . e($message) . "$btn</div>";
    }
}

if (!function_exists('get_settings_categories')) {
    /**
     * Summary of get_settings_categories
     * @return array{icon: string, title: string, url: string[]}
     */
    function get_settings_categories(): array
    {
        return [
            ['title' => 'Všeobecné', 'icon' => 'fas fa-sliders-h', 'url' => '/admin/settings?view=general'],
            ['title' => 'Rezervácie', 'icon' => 'far fa-calendar-check', 'url' => '/admin/settings?view=booking'],
            ['title' => 'E-maily', 'icon' => 'far fa-bell', 'url' => '/admin/settings?view=notif'],
            ['title' => 'Platby', 'icon' => 'fas fa-credit-card', 'url' => '/admin/settings?view=billing'],
            ['title' => 'SMS', 'icon' => 'fas fa-comment-dots', 'url' => '/admin/settings?view=sms'],
            ['title' => 'Dizajn', 'icon' => 'fas fa-images', 'url' => '/admin/settings?view=page-media'],
            ['title' => 'Galéria', 'icon' => 'fas fa-photo-video', 'url' => '/admin/settings?view=page-gallery'],
            ['title' => 'Môj Profil', 'icon' => 'fas fa-user-shield', 'url' => '/admin/settings?view=personal_profile'],
        ];
    }
}
