<?php

declare(strict_types=1);

namespace App\Controllers\Integrations;

use App\Core\Classes\Database;
use App\Services\Calendar\GoogleCalendarService;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Google Calendar Integration Controller
 *
 * Manages OAuth 2.0 lifecycle operations connecting external Google Calendar accounts
 * to company admins, staff employees, or registered end users.
 *
 * HTTP Routing Paths:
 * - GET  /integrations/google-calendar/connect     Initiate OAuth redirection
 * - GET  /integrations/google-calendar/callback    Handle OAuth return & token exchange
 * - POST /integrations/google-calendar/disconnect  Revoke Google Calendar sync
 *
 * Upstream Callers:
 * - App\Core\Routing\Router: Invoked via route declarations in app/Core/routes.php
 *
 * Authorization & Security:
 * - Requires active authenticated session (BaseController::requireAuth)
 * - Restricts execution to authorized roles: 'employee', 'company_admin', or 'user'
 * - Auto-creates or links unlinked employee record for company administrators
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Query employee/user records and persist linkage
 * - App\Services\Calendar\GoogleCalendarService: OAuth URL generation, code exchange, token revocation
 * - Session storage: State parameters, flash error/success notices, user identifiers
 */
class IntegrationsGoogleCalendarController extends \App\Core\Classes\BaseController
{
    /**
     * Initiates the Google Calendar OAuth 2.0 authentication flow.
     *
     * Validates user authentication and role permissions, determines target entity
     * (employee vs user) and post-auth redirect target, verifies Google Calendar
     * API credentials configuration, and redirects client to Google OAuth consent screen.
     *
     * HTTP Method: GET
     * Upstream Route: /integrations/google-calendar/connect
     *
     * @return void Redirects to Google OAuth consent URL or back with flash error
     * @throws \App\Core\Exceptions\HttpResponseException On HTTP redirect or response termination
     */
    public function connect(): void
    {
        try {
            $this->requireAuth();
            $this->requireRole(['employee', 'company_admin', 'user']);

            $db = Database::getInstance();
            $userId = $_SESSION['user_id'];
            $role = $_SESSION['role'] ?? 'user';

            $entityId = null;
            $entityType = null;

            if ($role === 'company_admin') {
                $redirectUrl = '/admin/settings?view=personal#v-pills-personal';
            } elseif ($role === 'employee') {
                $redirectUrl = '/employee/profile';
            } else {
                $redirectUrl = '/profile';
            }

            if (in_array($role, ['employee', 'company_admin'])) {
                $employee = $db->fetchRow("SELECT id FROM employees WHERE user_id = ?", [$userId]);

                // Auto-resolve for company admins
                if (!$employee && $role === 'company_admin') {
                    $companyId = $_SESSION['company_id'] ?? null;
                    if ($companyId) {
                        $userEmail = $db->fetchValue("SELECT email FROM users WHERE id = ?", [$userId]);
                        $unlinked = $db->fetchRow("SELECT id FROM employees WHERE company_id = ? AND email = ? AND user_id IS NULL ORDER BY id ASC LIMIT 1", [$companyId, $userEmail]);

                        if ($unlinked) {
                            $db->execute("UPDATE employees SET user_id = ? WHERE id = ?", [$userId, $unlinked['id']]);
                            $employee = ['id' => $unlinked['id']];
                        } else {
                            $userData = $db->fetchRow("SELECT firstname, lastname, email, phone FROM users WHERE id = ?", [$userId]);
                            if ($userData) {
                                $name = trim($userData['firstname'] . ' ' . $userData['lastname']);
                                if (empty($name)) {
                                    $name = 'Administrátor';
                                }
                                $db->execute("INSERT INTO employees (company_id, user_id, firstname, lastname, email, phone) VALUES (?, ?, ?, ?, ?, ?)", [
                                    $companyId,
                                    $userId,
                                    $userData['firstname'],
                                    $userData['lastname'],
                                    $userData['email'],
                                    $userData['phone']
                                ]);
                                $employee = ['id' => $db->lastInsertId()];
                            }
                        }
                    }
                }

                if (!$employee) {
                    $_SESSION['flash_error'] = "Na prepojenie Google Kalendára musíte mať vytvorený a priradený profil pracovníka.";
                    header("Location: " . $redirectUrl);
                    exit;
                }
                $entityId = (int) $employee['id'];
                $entityType = 'employee';
            } else {
                $entityId = (int) $userId;
                $entityType = 'user';
            }

            $service = new GoogleCalendarService();

            if (!$service->isConfigured()) {
                $_SESSION['flash_error'] = "Google Kalendár nie je nakonfigurovaný (chýbajú API kľúče). Kontaktujte administrátora.";
                header("Location: " . $redirectUrl);
                exit;
            }

            $url = $service->getAuthUrl($entityId, $entityType);

            header("Location: $url");
            exit;
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log("Google Calendar connect error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            $_SESSION['flash_error'] = "Nastala chyba pri pripájaní Google Kalendára. Skúste to prosím znova.";
            $redirectUrl = $redirectUrl ?? '/';
            header("Location: " . $redirectUrl);
            exit;
        }
    }

    /**
     * Handles the OAuth 2.0 callback from Google.
     *
     * Validates authentication state, verifies presence of authorization code and state token,
     * checks that the authenticated user matches the entity referenced in state,
     * exchanges the authorization code for access/refresh tokens via GoogleCalendarService,
     * and redirects the user with success or error notifications.
     *
     * HTTP Method: GET
     * Upstream Route: /integrations/google-calendar/callback
     *
     * @return void Redirects to role-appropriate profile or settings view with flash message
     */
    public function callback(): void
    {
        $this->requireAuth();
        $this->requireRole(['employee', 'company_admin', 'user']);

        $role = $_SESSION['role'] ?? 'user';
        $defaultRedirect = ($role === 'company_admin')
            ? '/admin/settings?view=personal#v-pills-personal'
            : (($role === 'employee') ? '/employee/profile' : '/profile');

        if (request()->has('error')) {
            $_SESSION['flash_error'] = "Chyba pri overovaní Google: " . htmlspecialchars(request()->get('error'));
            header("Location: " . $defaultRedirect);
            exit;
        }

        if (!request()->has('code') || !request()->has('state')) {
            $_SESSION['flash_error'] = "Neplatná požiadavka na spätné volanie.";
            header("Location: " . $defaultRedirect);
            exit;
        }

        $code = request()->get('code');
        $stateParts = explode('_', request()->get('state'));

        // Ensure state is valid format (e.g. employee_123 or user_456)
        if (count($stateParts) !== 2) {
            $_SESSION['flash_error'] = "Neplatný formát parametra stavu.";
            header("Location: " . $defaultRedirect);
            exit;
        }

        $entityType = $stateParts[0];
        $entityId = (int) $stateParts[1];

        $db = Database::getInstance();
        $userId = $_SESSION['user_id'];
        $redirectUrl = $defaultRedirect;

        if ($entityType === 'employee') {
            $employee = $db->fetchRow("SELECT id FROM employees WHERE user_id = ?", [$userId]);
            if (!$employee || $employee['id'] != $entityId) {
                $_SESSION['flash_error'] = "Neautorizovaný pokus o synchronizáciu.";
                header("Location: " . $defaultRedirect);
                exit;
            }
            $redirectUrl = ($role === 'company_admin') ? '/admin/settings?view=personal#v-pills-personal' : '/employee/profile';
        } elseif ($entityType === 'user') {
            if ($entityId != $userId) {
                $_SESSION['flash_error'] = "Neautorizovaný pokus o synchronizáciu.";
                header("Location: " . $defaultRedirect);
                exit;
            }
            // UPDATE 2 [ACC-002]: /profile is the canonical customer profile route.
            $redirectUrl = '/profile'; // Or wherever the user profile settings are
        } else {
            $_SESSION['flash_error'] = "Neplatný typ entity v parametri stavu.";
            header("Location: " . $defaultRedirect);
            exit;
        }

        $service = new GoogleCalendarService();
        $result = $service->authenticate($code, $entityId, $entityType);

        if ($result['success']) {
            $_SESSION['flash_message'] = "Úspešne ste prepojili Google Kalendár!";
        } else {
            $_SESSION['flash_error'] = "Nepodarilo sa prepojiť Google Kalendár: " . $result['error'];
        }

        header("Location: " . $redirectUrl);
        exit;
    }

    /**
     * Disconnects and revokes Google Calendar integration.
     *
     * Validates user authentication, identifies linked employee or user record,
     * revokes stored tokens via GoogleCalendarService::disconnect(), and returns
     * user to their configuration page.
     *
     * HTTP Method: POST
     * Upstream Route: /integrations/google-calendar/disconnect
     *
     * @return void Redirects to role-appropriate profile or settings view with flash message
     */
    public function disconnect(): void
    {
        $this->requireAuth();
        $this->requireRole(['employee', 'company_admin', 'user']);

        $db = Database::getInstance();
        $userId = $_SESSION['user_id'];
        $role = $_SESSION['role'] ?? 'user';

        $entityId = null;
        $entityType = 'employee';
        $redirectUrl = '/';

        if (in_array($role, ['employee', 'company_admin'])) {
            $employee = $db->fetchRow("SELECT id FROM employees WHERE user_id = ?", [$userId]);
            if (!$employee) {
                $_SESSION['flash_error'] = "Profil zamestnanca nebol nájdený.";
                $fallback = ($role === 'company_admin') ? '/admin/settings?view=personal#v-pills-personal' : '/employee/profile';
                header("Location: " . $fallback);
                exit;
            }
            $entityId = (int) $employee['id'];
            $entityType = 'employee';
            $redirectUrl = ($role === 'company_admin') ? '/admin/settings?view=personal#v-pills-personal' : '/employee/profile';
        } else {
            $entityId = (int) $userId;
            $entityType = 'user';
            // UPDATE 2 [ACC-002]: keep Google Calendar disconnect return on the same canonical /profile route used by sync.
            $redirectUrl = '/profile';
        }

        $service = new GoogleCalendarService();
        $service->disconnect($entityId, $entityType);

        $_SESSION['flash_message'] = "Google Kalendár bol odpojený.";

        header("Location: " . $redirectUrl);
        exit;
    }
}
