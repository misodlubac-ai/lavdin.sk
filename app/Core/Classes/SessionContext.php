<?php

declare(strict_types=1);

namespace App\Core\Classes;

/**
 * SessionContext
 * What it does: Encapsulates the user's session data into a structured, read-only object.
 * How it does it: Takes the raw `$_SESSION` array in the constructor and parses it into strongly-typed boolean flags (e.g., `$isSuperadmin`, `$isClient`) and immutable properties.
 */
class SessionContext
{
    /**
     * Summary of isLoggedIn
     * @var bool
     */
    public readonly bool $isLoggedIn;
    public readonly ?string $role;
    public readonly ?int $userId;
    public readonly ?int $companyId;
    public readonly ?int $impersonatorId;

    public readonly bool $isSuperadmin;
    public readonly bool $isCAdmin;
    public readonly bool $isClient;
    public readonly bool $isEmployee;

    public readonly bool $isAdmin;
    public readonly bool $isImpersonating;
    public readonly bool $isUnimpersonatedSuperadmin;

    /**
     * Constructor.
     * What it does: Parses raw session data to set up user state.
     * How it does it: Reads `user_id`, `role`, `company_id`, and `impersonator_id` from the session.
     * Computes boolean convenience flags (like `$isAdmin`, `$isImpersonating`) for quick and safe access throughout the app.
     */
    public function __construct(array $session)
    {
        $this->isLoggedIn = isset($session['user_id']);
        $this->role = $session['active_role'] ?? $session['role'] ?? null;
        $this->userId = isset($session['user_id']) ? (int) $session['user_id'] : null;
        $this->companyId = isset($session['company_id']) ? (int) $session['company_id'] : null;
        $this->impersonatorId = isset($session['impersonator_id']) ? (int) $session['impersonator_id'] : null;

        $userRole = $this->role ?? '';
        $this->isSuperadmin = $this->isLoggedIn && $userRole === 'superadmin';
        $this->isCAdmin = $this->isLoggedIn && ($userRole === 'company_admin' || $userRole === 'admin');
        $this->isClient = $this->isLoggedIn && $userRole === 'user';
        $this->isEmployee = $this->isLoggedIn && $userRole === 'employee';

        $this->isAdmin = $this->isLoggedIn && ($this->isCAdmin || $this->isSuperadmin);

        $this->isImpersonating = !empty($this->impersonatorId);
        $this->isUnimpersonatedSuperadmin = $this->isSuperadmin && !$this->isImpersonating;
    }

    /**
     * Export session flags to the global scope for legacy controllers.
     */
    public function exportGlobals(): void
    {
        $GLOBALS['is_logged_in'] = $this->isLoggedIn;
        $GLOBALS['role'] = $this->role;
        $GLOBALS['user_role'] = $this->role ?? '';
        $GLOBALS['user_id'] = $this->userId;
        $GLOBALS['is_superadmin'] = $this->isSuperadmin;
        $GLOBALS['is_c_admin'] = $this->isCAdmin;
        $GLOBALS['is_admin'] = $this->isAdmin;
        $GLOBALS['is_client'] = $this->isClient;
        $GLOBALS['is_employee'] = $this->isEmployee;
    }
}
