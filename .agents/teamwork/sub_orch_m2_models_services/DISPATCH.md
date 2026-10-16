# Task Assignment: Sub-Orchestrator for Milestone 2 (Models & Services Annotation)

## Objective
Orchestrate the comprehensive English PHPDoc and inline comment annotation of all 21 files in `app/Models/` and 40 files in `app/Services/` (total: 61 files) with ZERO functional code changes and full verification.

## Authoritative Inputs
- User Request: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/ORIGINAL_REQUEST.md`
- Project Architecture: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/orchestrator_1/PROJECT.md`
- Survey Analysis: `/home/juzer/Documents/lavdin.sk/.agents/teamwork/explorer_survey_1/analysis.md`

## Scope & File Ownership
You exclusively own and orchestrate annotations for:
1. `app/Models/` (21 files):
   - `BaseModel.php` (ORM base class)
   - Domain models: `Order.php`, `Product.php`, `User.php`, `Company.php`, `Booking.php`, `Employee.php`, `Client.php`, `Analytics.php`, `Chat.php`, `CRM.php`, `Forum.php`, `LegalAcceptance.php`, `Marketing.php`, `Media.php`, `Review.php`, `Support.php`
   - Booking traits: `BookingAvailabilityTrait.php`, `BookingNotificationTrait.php`, `BookingOrderTrait.php`, `BookingQueryTrait.php`
2. `app/Services/` (40 files):
   - Root services (15 files): `BillingGatekeeper.php`, `CalendarSyncService.php`, `ForumService.php`, `HealthCheckService.php`, `LegalAcceptanceService.php`, `LoyaltyService.php`, `MarketingService.php`, `MessageService.php`, `NotificationService.php`, `QueueService.php`, `QueueWorker.php`, `SearchIndexService.php`, `SeoSchemaService.php`, `WebhookService.php`, `WebSupportApi.php`
   - `Auth/` (6 files): `EmailVerificationService.php`, `ImpersonationService.php`, `LoginService.php`, `OAuthService.php`, `PasswordResetService.php`, `UserRegistrationService.php`
   - `Calendar/` (2 files): `GoogleCalendarService.php`, `CalendarSyncService.php` (if in subfolder)
   - `GoogleAds/` (5 files): Google Ads API client, campaign sync, keyword trackers, converters
   - `Payment/` (2 files): `StripeService.php`, `GiftCardService.php`
   - `Reservation/` (3 files): `ReservationService.php`, `AvailabilityService.php`, `PricingService.php`
   - `SuperAdmin/` (7 files): `SuperAdmin.php`, `SuperAdminCompanies.php`, `SuperAdminUsers.php`, `SuperAdminCategories.php`, `SuperAdminStats.php`, `SuperAdminDebug.php`, `SuperAdminMail.php`

## Strict Constraints
1. **Zero Functional Code Changes**:
   - Do NOT alter any queries, logic, expressions, method signatures, return values, or database interactions.
   - Preserve all existing comments.
2. **Documentation Standard**:
   - File/class header docblocks: Detail domain responsibility, database tables touched, upstream callers (Controllers, Cron, other Services), downstream dependencies (Core classes, PDO, external APIs like Stripe/Google/WebSupport).
   - Method docblocks: `@param`, `@return`, `@throws`, side-effects, transaction boundaries, SQL logic explanation.
   - Inline comments on complex reservation availability algorithms, pricing calculations, OAuth token exchanges, and Stripe webhook handling.

## Execution Procedure
- Decompose into parallel batches (e.g., Batch 1: `app/Models/` [21 files]; Batch 2: Core Domain Services [`Reservation/`, `Payment/`, `Auth/`, `Calendar/`]; Batch 3: Platform Services [`SuperAdmin/`, `GoogleAds/`, Root services]).
- Dispatch `teamwork_preview_worker` agents with the integrity warning.
- Verify each batch with `php -l` and tokenizer comparison.
- Write `SCOPE.md`, `progress.md`, and `handoff.md` in `/home/juzer/Documents/lavdin.sk/.agents/teamwork/sub_orch_m2_models_services/`.
- Send completion message to parent orchestrator (`9cd9715b-1907-4355-b76c-12bb146d8fa8`).

