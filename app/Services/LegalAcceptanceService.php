<?php

declare(strict_types=1);

/**
 * Lavdin Platform - Legal Document Acceptance Audit Service
 *
 * @package   App\Services
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\Auth\RegisterController (GDPR and Terms of Service consent logging)
 *   - App\Controllers\Booking\BookingController (reservation terms acceptance during checkout)
 *   - App\Models\LegalAcceptance (domain entity helper)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: PDO wrapper for transactional legal audit recording
 *   - Legal resource catalogue (app/Resources/Legal/documents.php): Version numbers & SHA-256 hashes
 * - Database Tables:
 *   - user_legal_acceptances: Primary GDPR/compliance audit log (user_id, company_id, order_id, document, version_hash, ip, ua)
 *   - legal_acceptances: Legacy table fallback
 */

namespace App\Services;

use App\Core\Classes\Database;
use Throwable;

/**
 * Service managing immutable audit logs of legal document acceptances (Terms of Service, Privacy, Cookies).
 *
 * Resolves current SHA-256 document content hashes, captures client IP/User-Agent,
 * records compliance acceptance events with schema fallbacks, and verifies user/order consent status.
 */
class LegalAcceptanceService
{
    /**
     * In-memory cache of legal document definitions from Resources/Legal/documents.php.
     *
     * @var array<string, array<string, mixed>>|null
     */
    private static ?array $docsCache = null;

    /**
     * Loads and caches legal document definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function getDocuments(): array
    {
        if (self::$docsCache === null) {
            self::$docsCache = require dirname(__DIR__) . '/Resources/Legal/documents.php';
        }
        return self::$docsCache;
    }

    /**
     * Resolves the current source SHA-256 hash or version string for a document.
     *
     * @param string $document Document key (e.g. 'terms', 'privacy', 'reservations')
     * @return string SHA-256 hash string or version identifier
     */
    public static function getCurrentHash(string $document): string
    {
        $docs = self::getDocuments();
        if (!isset($docs[$document])) {
            return '';
        }
        return !empty($docs[$document]['source_sha256'])
            ? (string)$docs[$document]['source_sha256']
            : (string)($docs[$document]['version'] ?? '');
    }

    /**
     * Resolves the human-readable version string for a legal document.
     *
     * @param string $document Document key
     * @return string Version string (e.g. '1.0', '2026-01')
     */
    public static function getCurrentVersion(string $document): string
    {
        $docs = self::getDocuments();
        if (!isset($docs[$document])) {
            return '';
        }
        return (string)($docs[$document]['version'] ?? '');
    }

    /**
     * Record a legal acceptance event for an authenticated user, company, or booking order.
     *
     * Retrieves current document hash, extracts request IP and User-Agent, and attempts
     * full insertion into user_legal_acceptances with graceful schema fallback.
     *
     * @param int|null    $userId           User ID accepting terms or null for guest
     * @param int|null    $companyId        Company context or null
     * @param string      $document         Document key ('terms', 'privacy', 'reservations')
     * @param string      $context          Acceptance context ('registration', 'booking_checkout', 'portal')
     * @param int|null    $orderId          Optional booking order ID
     * @param string|null $confirmationMode Mode of consent ('checkbox', 'clickthrough', 'sms')
     * @param string|null $ipAddress        Client IP override
     * @param string|null $userAgent        Client User-Agent override
     * @return bool True if acceptance was successfully recorded
     */
    public static function recordAcceptance(
        ?int $userId,
        ?int $companyId,
        string $document,
        string $context,
        ?int $orderId = null,
        ?string $confirmationMode = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $hash = self::getCurrentHash($document);
        if ($hash === '') {
            return false;
        }

        $ip = $ipAddress ?? ($_SERVER['REMOTE_ADDR'] ?? null);
        $ua = $userAgent ?? ($_SERVER['HTTP_USER_AGENT'] ?? null);
        if ($ua !== null && mb_strlen($ua) > 255) {
            $ua = mb_substr($ua, 0, 255);
        }

        $db = Database::getInstance();
        $pdo = $db->getPDO();

        // 1. Try full insert including order_id & confirmation_mode
        try {
            $stmt = $pdo->prepare("
                INSERT INTO user_legal_acceptances (
                    user_id, company_id, order_id, document, version_hash, context, confirmation_mode, accepted_at, ip_address, user_agent
                ) VALUES (
                    :user_id, :company_id, :order_id, :document, :version_hash, :context, :confirmation_mode, NOW(), :ip_address, :user_agent
                )
            ");
            $success = $stmt->execute([
                ':user_id' => $userId,
                ':company_id' => $companyId,
                ':order_id' => $orderId,
                ':document' => $document,
                ':version_hash' => $hash,
                ':context' => $context,
                ':confirmation_mode' => $confirmationMode,
                ':ip_address' => $ip,
                ':user_agent' => $ua
            ]);
            if ($success) {
                return true;
            }
        } catch (Throwable $e) {
            // Fallback for schemas where order_id or confirmation_mode columns do not exist yet
            try {
                $fallbackContext = ($orderId !== null && !str_contains($context, (string)$orderId))
                    ? "{$context}:order_{$orderId}"
                    : $context;

                $stmt = $pdo->prepare("
                    INSERT INTO user_legal_acceptances (
                        user_id, company_id, document, version_hash, context, accepted_at, ip_address, user_agent
                    ) VALUES (
                        :user_id, :company_id, :document, :version_hash, :context, NOW(), :ip_address, :user_agent
                    )
                ");
                return $stmt->execute([
                    ':user_id' => $userId,
                    ':company_id' => $companyId,
                    ':document' => $document,
                    ':version_hash' => $hash,
                    ':context' => $fallbackContext,
                    ':ip_address' => $ip,
                    ':user_agent' => $ua
                ]);
            } catch (Throwable $e2) {
                error_log("Failed to record legal acceptance: " . $e2->getMessage());
                return false;
            }
        }

        return false;
    }

    /**
     * Check if a specific user has accepted the current version/hash of a document.
     *
     * Validates against current SHA-256 hash or version string in user_legal_acceptances,
     * falling back to legacy legal_acceptances table if needed.
     *
     * @param int|null $userId   User ID to check
     * @param string   $document Document key
     * @return bool True if current version was accepted
     */
    public static function hasAccepted(?int $userId, string $document): bool
    {
        if ($userId === null || $userId <= 0) {
            return false;
        }

        $hash = self::getCurrentHash($document);
        $version = self::getCurrentVersion($document);
        if ($hash === '' && $version === '') {
            return false;
        }

        try {
            $db = Database::getInstance();
            $pdo = $db->getPDO();

            $stmt = $pdo->prepare("
                SELECT id FROM user_legal_acceptances 
                WHERE user_id = :user_id 
                  AND document = :document 
                  AND (version_hash = :version_hash OR version_hash = :version)
                LIMIT 1
            ");
            $stmt->execute([
                ':user_id' => $userId,
                ':document' => $document,
                ':version_hash' => $hash,
                ':version' => $version !== '' ? $version : $hash
            ]);

            if ($stmt->fetchColumn() !== false) {
                return true;
            }

            // Fallback check to legacy legal_acceptances table if present
            try {
                $stmtLegacy = $pdo->prepare("
                    SELECT id FROM legal_acceptances
                    WHERE user_id = :user_id AND document = :document
                    LIMIT 1
                ");
                $stmtLegacy->execute([
                    ':user_id' => $userId,
                    ':document' => $document
                ]);
                return $stmtLegacy->fetchColumn() !== false;
            } catch (Throwable $eLegacy) {
                return false;
            }
        } catch (Throwable $e) {
            error_log("Error in LegalAcceptanceService::hasAccepted: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify if a booking order has audit-logged terms acceptance.
     *
     * @param int    $orderId  Order ID
     * @param string $document Legal document key (default: 'reservations')
     * @return bool True if logged
     */
    public static function hasAcceptedOrder(int $orderId, string $document = 'reservations'): bool
    {
        if ($orderId <= 0) {
            return false;
        }

        $db = Database::getInstance();
        $pdo = $db->getPDO();

        try {
            $stmt = $pdo->prepare("
                SELECT id FROM user_legal_acceptances 
                WHERE (order_id = :order_id OR context = :context_direct OR context LIKE :context_like)
                  AND document = :document
                LIMIT 1
            ");
            $stmt->execute([
                ':order_id' => $orderId,
                ':context_direct' => "booking_order_{$orderId}",
                ':context_like' => "%order_{$orderId}%",
                ':document' => $document
            ]);
            return $stmt->fetchColumn() !== false;
        } catch (Throwable $e) {
            // If order_id column query fails, fallback to context only
            try {
                $stmt = $pdo->prepare("
                    SELECT id FROM user_legal_acceptances 
                    WHERE (context = :context_direct OR context LIKE :context_like)
                      AND document = :document
                    LIMIT 1
                ");
                $stmt->execute([
                    ':context_direct' => "booking_order_{$orderId}",
                    ':context_like' => "%order_{$orderId}%",
                    ':document' => $document
                ]);
                return $stmt->fetchColumn() !== false;
            } catch (Throwable $e2) {
                return false;
            }
        }
    }
}
