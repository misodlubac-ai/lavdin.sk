<?php

declare(strict_types=1);

/**
 * File: app/Models/LegalAcceptance.php
 * Role: Domain Model - Legal Document Acceptance and Compliance Tracking
 *
 * Description:
 * Data access and domain model managing records of user and merchant consent
 * to legal agreements, Terms of Service, Privacy Policies, GDPR notices, and Booking Conditions.
 * Delegates audit logging and status checks to LegalAcceptanceService.
 *
 * Upstream Callers:
 *   - App\Controllers\Auth\AuthController (registration terms agreement)
 *   - App\Controllers\Api\ApiReservationController (checkout booking conditions acceptance)
 *   - App\Controllers\Public\PublicBookingController (guest customer consent capture)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *   - App\Services\LegalAcceptanceService (compliance persistence and verification service)
 *
 * Database Tables:
 *   - `legal_acceptances` (audit trail of timestamped consents, IP addresses, and user agents)
 */

namespace App\Models;

use App\Core\Classes\Database;
use App\Services\LegalAcceptanceService;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class LegalAcceptance
 *
 * Represents user agreement state for platform legal agreements and GDPR requirements.
 */
class LegalAcceptance
{
    /** @var Database Database connection instance */
    private Database $db;

    /**
     * Instantiate the LegalAcceptance model with database dependency.
     *
     * @param Database $db Active database instance
     */
    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Record a legally binding document acceptance with compliance telemetry.
     *
     * Captures user ID, optional company ID, document identifier (e.g. 'terms', 'privacy', 'booking_policy'),
     * contextual action, network IP address, and client user-agent string for forensic auditability.
     *
     * @param int|null $userId User ID if authenticated, or null for anonymous/guest consent
     * @param int|null $companyId Merchant company ID if tenant-specific agreement
     * @param string $document Legal document identifier code
     * @param string $context Context where acceptance occurred (e.g. 'registration', 'checkout')
     * @param string|null $ipAddress Client IP address captured from headers
     * @param string|null $userAgent Browser user-agent header
     * @param int|null $orderId Associated order ID if accepted during checkout
     * @return bool True on successful recording, false on failure
     */
    public function recordAcceptance(
        ?int $userId,
        ?int $companyId,
        string $document,
        string $context,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?int $orderId = null
    ): bool {
        // Delegate to LegalAcceptanceService for unified hashing and audit recording
        return LegalAcceptanceService::recordAcceptance(
            $userId,
            $companyId,
            $document,
            $context,
            $orderId,
            null,
            $ipAddress,
            $userAgent
        );
    }

    /**
     * Check if a specific legal document has already been accepted by the user.
     *
     * @param int|null $userId Target user ID to verify
     * @param int|null $companyId Tenant company ID (unused for global agreements)
     * @param string $document Legal document identifier code
     * @return bool True if valid active acceptance exists, false otherwise
     */
    public function isAccepted(?int $userId, ?int $companyId, string $document): bool
    {
        // Only authenticated users with positive ID can have stored persistent acceptances
        if ($userId !== null && $userId > 0) {
            return LegalAcceptanceService::hasAccepted($userId, $document);
        }
        return false;
    }
}
