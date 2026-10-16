<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Classes\View;

/**
 * Public legal and compliance controller.
 *
 * Renders statutory legal documents, GDPR/privacy policies, cookie policy,
 * billing terms, and Digital Services Act (DSA) illegal content reporting.
 *
 * HTTP Endpoints:
 * - GET /legal
 * - GET /legal/platform
 * - GET /legal/business
 * - GET /legal/reservations
 * - GET /legal/community
 * - GET /legal/dpa
 * - GET /privacy
 * - GET /cookies
 * - GET /terms
 * - GET /billing
 * - GET /nahlasit-obsah
 * - POST /nahlasit-obsah
 *
 * Authorization:
 * - Public guest access allowed.
 *
 * Dependencies:
 * - Legal documents repository (app/Resources/Legal/documents.php)
 * - Database (PDO wrapper for DSA reports)
 * - Security::verifyCsrfToken()
 * - View::renderPage()
 */
class PublicLegalController
{
    /**
     * UPDATE 1 – LEGAL DOCUMENT INTEGRATION
     * Legal wording is NOT stored in this controller/view. The approved DOCX files live in
     * app/Resources/Legal/source and the web-only 1:1 conversion lives in /rendered.
     *
     * PROGRAMMER TODO (DB / do not implement as a partial patch here):
     * - add versioned acceptance persistence (user/company, document, version/hash, accepted_at, context),
     * - keep historical versions/acceptances instead of overwriting them,
     * - wire re-acceptance only when a new document version actually requires it.
     */
    private function legalDocuments(): array
    {
        /** @var array<string,array<string,mixed>> $documents */
        $documents = require dirname(__DIR__, 2) . '/Resources/Legal/documents.php';
        return $documents;
    }

    /**
     * Renders index overview of all available legal documents.
     *
     * @return void
     */
    public function indexView(): void
    {
        extract($GLOBALS, EXTR_SKIP);
        $documents = $this->legalDocuments();
        $page_title = 'Právne dokumenty | Lavdin';
        $display_footer = true;
        $is_gdpr_page = true;
        View::renderPage('Public/Legal/index', get_defined_vars());
    }

    /**
     * Renders a specific rendered legal document by key.
     *
     * @param string $key Document identifier key from documents.php
     * @return void
     */
    public function documentView(string $key): void
    {
        extract($GLOBALS, EXTR_SKIP);
        $documents = $this->legalDocuments();
        $document = $documents[$key] ?? null;

        if (!$document || empty($document['rendered']) || !is_file($document['rendered'])) {
            http_response_code(404);
            echo 'Právny dokument sa nenašiel.';
            return;
        }

        $legal_html = file_get_contents($document['rendered']);
        if ($legal_html === false) {
            http_response_code(500);
            echo 'Právny dokument sa nepodarilo načítať.';
            return;
        }

        // Transform the first <h1> to be removed entirely (as we added h2 in document.php)
        $legal_html = preg_replace('/<h1[^>]*>.*?<\/h1>/is', '', $legal_html, 1);
        // Transform remaining <h1> tags to <h3 class="lnd-doc-heading">
        $legal_html = preg_replace('/<h1[^>]*>(.*?)<\/h1>/is', '<h3 class="lnd-doc-heading">$1</h3>', $legal_html);

        $page_title = ($document['title'] ?? 'Právny dokument') . ' | Lavdin';
        $display_footer = true;
        $is_gdpr_page = true;
        View::renderPage('Public/Legal/document', get_defined_vars());
    }

    /**
     * Renders platform terms of service.
     *
     * @return void
     */
    public function platformView(): void
    {
        $this->documentView('platform');
    }

    /**
     * Renders business terms and conditions.
     *
     * @return void
     */
    public function businessView(): void
    {
        $this->documentView('business');
    }

    /**
     * Renders reservation rules and cancellation policy.
     *
     * @return void
     */
    public function reservationsView(): void
    {
        $this->documentView('reservations');
    }

    /**
     * Renders community guidelines and discussion rules.
     *
     * @return void
     */
    public function communityView(): void
    {
        $this->documentView('community');
    }

    /**
     * Renders privacy policy.
     *
     * @return void
     */
    public function privacyView(): void
    {
        $this->documentView('privacy');
    }

    /**
     * Renders cookie policy.
     *
     * @return void
     */
    public function cookiesView(): void
    {
        $this->documentView('cookies');
    }

    /**
     * Renders data processing agreement (DPA).
     *
     * @return void
     */
    public function dpaView(): void
    {
        $this->documentView('dpa');
    }

    /**
     * Legacy alias for platform terms of service.
     *
     * @return void
     */
    public function termsView(): void
    {
        $this->platformView();
    }

    /**
     * Renders billing policy and payment processing terms.
     *
     * @return void
     */
    public function billingView()
    {
        extract($GLOBALS, EXTR_SKIP);
        $page_title = "Fakturačná politika | Lavdin";
        $display_footer = true;
        View::renderPage('Public/Legal/billing', get_defined_vars());
    }

    /**
     * Renders Digital Services Act (DSA) illegal content reporting form.
     *
     * @return void
     */
    public function reportContentView(): void
    {
        extract($GLOBALS, EXTR_SKIP);
        $target_type = trim((string)($_GET['target_type'] ?? $_GET['type'] ?? 'general'));
        $target_id = (int)($_GET['target_id'] ?? $_GET['id'] ?? 0);
        $target_url = trim((string)($_GET['url'] ?? $_GET['content_url'] ?? ''));
        $reason_category = trim((string)($_GET['reason'] ?? $_GET['reason_category'] ?? ''));

        $reporter_name = '';
        $reporter_email = '';
        if (!empty($_SESSION['user_id'])) {
            $reporter_name = trim((string)($_SESSION['name'] ?? (($_SESSION['firstname'] ?? '') . ' ' . ($_SESSION['lastname'] ?? ''))));
            $reporter_email = trim((string)($_SESSION['email'] ?? ''));
        }

        $page_title = 'Nahlásiť nezákonný obsah (DSA) | Lavdin';
        $display_footer = true;
        $is_gdpr_page = true;
        View::renderPage('Public/Legal/report_content', get_defined_vars());
    }

    /**
     * Handles submission of DSA illegal content report.
     *
     * HTTP Method: POST
     * Response: HTML page or JSON {"success": true, "message": "...", "report_id": 123}
     *
     * @return void
     */
    public function submitReportContent(): void
    {
        extract($GLOBALS, EXTR_SKIP);

        $isJsonBody = isset($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/json');
        $wantsJson = $isJsonBody || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        $input = $isJsonBody
            ? ($GLOBALS['JSON_INPUT'] ?? json_decode(file_get_contents('php://input'), true) ?? [])
            : $_POST;
        if (!is_array($input)) {
            $input = [];
        }

        $csrfToken = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!\App\Core\Classes\Security::verifyCsrfToken($csrfToken)) {
            if ($wantsJson) {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Neplatný bezpečnostný CSRF token.']);
                exit;
            }
            $error = 'Neplatný bezpečnostný CSRF token. Prosím, obnovte stránku a skúste to znova.';
            $page_title = 'Nahlásiť nezákonný obsah (DSA) | Lavdin';
            $display_footer = true;
            $is_gdpr_page = true;
            View::renderPage('Public/Legal/report_content', array_merge(get_defined_vars(), $input));
            return;
        }

        $target_type = trim((string)($input['target_type'] ?? 'general'));
        $target_id = (int)($input['target_id'] ?? 0);
        $target_url = trim((string)($input['target_url'] ?? $input['content_url'] ?? $input['url'] ?? ''));
        $reason_category = trim((string)($input['reason_category'] ?? ''));
        $details = trim((string)($input['details'] ?? ''));
        $reporter_name = trim((string)($input['reporter_name'] ?? ''));
        $reporter_email = trim((string)($input['reporter_email'] ?? ''));
        $good_faith = !empty($input['good_faith']);
        $input['good_faith'] = $good_faith ? 1 : 0;

        $error = null;
        if (empty($target_type)) {
            $error = 'Prosím, vyberte typ oznamovaného obsahu.';
        } elseif (empty($reason_category)) {
            $error = 'Prosím, vyberte dôvod nezákonnosti obsahu.';
        } elseif (empty($details)) {
            $error = 'Prosím, uveďte podrobné vysvetlenie dôvodov nezákonnosti.';
        } elseif (empty($reporter_name)) {
            $error = 'Prosím, uveďte vaše meno a priezvisko alebo názov subjektu.';
        } elseif (empty($reporter_email) || !filter_var($reporter_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Prosím, zadajte platnú e-mailovú adresu na doručenie rozhodnutia.';
        } elseif (!$good_faith) {
            $error = 'Pre odoslanie je potrebné potvrdiť prehlásenie dobrej viery.';
        }

        if ($error !== null) {
            if ($wantsJson) {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $error]);
                exit;
            }
            $page_title = 'Nahlásiť nezákonný obsah (DSA) | Lavdin';
            $display_footer = true;
            $is_gdpr_page = true;
            View::renderPage('Public/Legal/report_content', array_merge(get_defined_vars(), $input));
            return;
        }

        $reporter_user_id = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

        try {
            $db = \App\Core\Classes\Database::getInstance();
            $pdo = $db->getPDO();

            $fullDetails = $details;
            if ($target_url !== '') {
                $fullDetails = "URL obsahu: {$target_url}\n\nOdôvodnenie:\n{$details}";
            }

            $reportId = null;
            // 1. Try insert with target_url column
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO dsa_reports (
                        target_type, target_id, target_url, reporter_user_id, reporter_name, reporter_email, reason_category, details, status, created_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, 'received', NOW()
                    )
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
                $reportId = (int)$pdo->lastInsertId();
            } catch (\Throwable $e) {
                // Fallback insert without target_url column
                $stmt = $pdo->prepare("
                    INSERT INTO dsa_reports (
                        target_type, target_id, reporter_user_id, reporter_name, reporter_email, reason_category, details, status, created_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, 'received', NOW()
                    )
                ");
                $stmt->execute([
                    $target_type,
                    $target_id,
                    $reporter_user_id,
                    $reporter_name,
                    $reporter_email,
                    $reason_category,
                    $fullDetails
                ]);
                $reportId = (int)$pdo->lastInsertId();
            }

            if ($wantsJson) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Oznámenie bolo úspešne prijaté.',
                    'report_id' => $reportId
                ]);
                exit;
            }

            $success = true;
            $report_id = $reportId;
            $page_title = 'Oznámenie prijaté | Lavdin';
            $display_footer = true;
            $is_gdpr_page = true;
            View::renderPage('Public/Legal/report_content', get_defined_vars());
        } catch (\Throwable $e) {
            error_log("Error saving DSA report: " . $e->getMessage());
            if ($wantsJson) {
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Chyba servera pri ukladaní oznámenia.']);
                exit;
            }
            $error = 'Nastala neočakávaná chyba pri ukladaní oznámenia. Prosím, skúste to znova.';
            $page_title = 'Nahlásiť nezákonný obsah (DSA) | Lavdin';
            $display_footer = true;
            $is_gdpr_page = true;
            View::renderPage('Public/Legal/report_content', array_merge(get_defined_vars(), $input));
        }
    }
}
