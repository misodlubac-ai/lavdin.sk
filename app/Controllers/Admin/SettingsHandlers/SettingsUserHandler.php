<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;

use function strlen;

/**
 * Administrator Profile & Password Settings Handler
 *
 * Handles administrator password update requests from within the merchant
 * settings panel, validating minimum length, confirmation match, and hashing credentials.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Scoped strictly to current user_id in context
 * - Uses secure standard password_hash() with PASSWORD_DEFAULT
 * - Enforces minimum 6-character length and confirmation match
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Updates hashed password in users table
 */
class SettingsUserHandler extends SettingsHandlerBase
{
    /**
     * Handles administrator password modification.
     *
     * Processes 'update_password' POST request.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('update_password')) {
            $new_password = request()->post('new_password') ?? '';
            $confirm_password = request()->post('confirm_password') ?? '';

            if (empty($new_password)) {
                http_response_code(400);
                $error_msg = 'Zadajte nové heslo.';
            } elseif ($new_password !== $confirm_password) {
                http_response_code(400);
                $error_msg = 'Nové heslá sa nezhodujú.';
            } elseif (strlen($new_password) < 6) {
                http_response_code(400);
                $error_msg = 'Heslo musí mať aspoň 6 znakov.';
            } else {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                if (Database::getInstance()->execute("UPDATE users SET password=? WHERE id=?", [$new_hash, $user_id])) {
                    $success_msg = 'Heslo bolo úspešne zmenené.';
                } else {
                    $error_msg = 'Chyba pri zmene hesla.';
                }
            }
        }

        return $reload_needed;
    }
}
