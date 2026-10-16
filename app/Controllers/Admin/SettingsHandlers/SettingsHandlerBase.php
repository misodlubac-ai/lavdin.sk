<?php

namespace App\Controllers\Admin\SettingsHandlers;

/**
 * Abstract Base Class for Merchant Settings Handlers
 *
 * Defines the contract and shared runtime context for modular settings section
 * processors. Encapsulates company ID, user permissions, billing tiers, and execution flags
 * passed from AdminSettingsPostHandlerController.
 *
 * Architectural Role: Base class for modular settings mutation handlers
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Instantiates and executes handler pipeline
 *
 * Authorization & Security:
 * - Handlers inherit permission checks validated by AdminSettingsPostHandlerController
 * - Tier gates, custom branding rights, and CSRF validations are injected in context array
 *
 * Downstream Dependencies:
 * - Concrete implementations in App\Controllers\Admin\SettingsHandlers\*
 */
abstract class SettingsHandlerBase
{
    /** @var array<string, mixed> Runtime context containing company_id, user_id, permissions, and flags */
    protected array $context;

    /** @var int|null Captured new category ID created during processing */
    public ?int $new_category_id = null;

    /** @var int|null Captured service ID created or modified during processing */
    public ?int $service_id = null;

    /**
     * Initializes the settings handler with execution context.
     *
     * @param array<string, mixed> $context Pipeline context containing company_id, user_id, permissions, plan
     */
    public function __construct(array $context)
    {
        $this->context = $context;
    }

    /**
     * Executes settings mutation logic for the specific section.
     *
     * Inspects $_POST / request() parameters, validates section-specific constraints,
     * updates database records, and appends output status messages.
     *
     * @param string|null $success_msg Pass-by-reference output message on successful update
     * @param string|null $error_msg Pass-by-reference error message on validation or persistence failure
     * @return bool True if a UI reload is required after changes, false otherwise
     */
    abstract public function handle(?string &$success_msg, ?string &$error_msg): bool;
}
