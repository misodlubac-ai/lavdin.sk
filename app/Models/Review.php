<?php

declare(strict_types=1);

/**
 * File: app/Models/Review.php
 * Role: Domain Model - Customer Reviews, Ratings, and Reputation Management
 *
 * Description:
 * Manages customer testimonials, star ratings, and review feedback for tenant companies.
 * Handles paginated review retrieval, anti-spam daily submission limits, review persistence,
 * and automatic synchronization of aggregated rating metrics across company profiles
 * and the catalog search index.
 *
 * Upstream Callers:
 *   - App\Controllers\Public\PublicSocialProofController (public testimonials display)
 *   - App\Controllers\User\UserReviewsController (customer review submission portal)
 *   - App\Controllers\Admin\AdminReviewsController (merchant review moderation)
 *   - App\Cron\cron_post_visit_followup.php (review invitation followups)
 *
 * Downstream Dependencies:
 *   - App\Core\Classes\Database (PDO database abstraction layer)
 *
 * Database Tables:
 *   - `company_reviews` (customer rating entries and comments)
 *   - `company_profile` (aggregates: hero_rating, hero_reviews_count)
 *   - `company_search_index` (search ranking rating sync)
 *   - `users` (reviewer profile correlation)
 */

namespace App\Models;

use App\Core\Classes\Database;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Class Review
 *
 * Provides static data access operations for tenant customer reviews,
 * aggregate star-rating recalculation, and duplicate review prevention.
 */
class Review
{
    /**
     * Retrieve paginated reviews for a specific company, joined with reviewer user profiles.
     *
     * @param int $company_id Target merchant company ID
     * @param int $limit Maximum number of review records to return (default: 20)
     * @param int $offset Starting offset for pagination (default: 0)
     * @return array<int, array<string, mixed>> List of matching review records
     */
    public static function getCompanyReviews(int $company_id, int $limit = 20, int $offset = 0): array
    {
        // Execute parameterized query joining reviews with user table to extract reviewer IDs
        return Database::getInstance()->fetchAll(
            "SELECT r.user_name, r.rating, r.comment, r.created_at, u.id as reviewer_user_id 
             FROM company_reviews r 
             LEFT JOIN users u ON r.user_name = CONCAT(u.firstname, ' ', u.lastname)
             WHERE r.company_id = ? 
             ORDER BY r.created_at DESC 
             LIMIT ? OFFSET ?",
            [$company_id, $limit, $offset]
        );
    }

    /**
     * Get the total count of submitted reviews for a company.
     *
     * @param int $company_id Target company ID
     * @return int Total number of reviews recorded
     */
    public static function getTotalReviews(int $company_id): int
    {
        // Query the aggregate COUNT of company reviews
        return (int) Database::getInstance()->fetchValue(
            "SELECT COUNT(*) FROM company_reviews WHERE company_id = ?",
            [$company_id]
        );
    }

    /**
     * Check if a specific user has already submitted a review for the company today.
     *
     * Prevents duplicate spam ratings by constraining submissions to one review per user per day.
     *
     * @param int $company_id Target company ID
     * @param int $user_id Authenticated customer user ID
     * @return bool True if a review exists with today's date, false otherwise
     */
    public static function hasReviewedToday(int $company_id, int $user_id): bool
    {
        // Check for existence of a review record matching today's calendar date
        return (bool) Database::getInstance()->fetchValue(
            "SELECT 1 FROM company_reviews WHERE company_id = ? AND user_id = ? AND DATE(created_at) = CURDATE()",
            [$company_id, $user_id]
        );
    }

    /**
     * Recalculate average star rating and review counts, synchronizing across profiles and search index.
     *
     * Computes the mathematical mean of all ratings for the tenant company, rounding to 1 decimal place,
     * then propagates the new metric to `company_profile` and `company_search_index`.
     *
     * @param int $company_id Target company ID to sync
     * @return void
     */
    public static function syncRating(int $company_id): void
    {
        $db = Database::getInstance();
        // Compute count and average rating across all existing company reviews
        $summary = $db->fetchRow("SELECT COUNT(id) as total, AVG(rating) as average FROM company_reviews WHERE company_id = ?", [$company_id]);
        $total = $summary['total'] ?? 0;
        $avg = isset($summary['average']) ? round((float)$summary['average'], 1) : 0;

        // Update company_profile display fields
        $db->execute("UPDATE company_profile SET hero_rating = ?, hero_reviews_count = ? WHERE company_id = ?", [$avg, $total, $company_id]);
        // Update catalog search index to reflect the latest rating in marketplace sorting
        $db->execute("UPDATE company_search_index SET rating = ? WHERE company_id = ?", [$avg, $company_id]);
    }

    /**
     * Add a new customer review and immediately trigger rating synchronization.
     *
     * Inserts the review row into `company_reviews` with current timestamp, and upon
     * successful execution invokes self::syncRating() to refresh aggregate statistics.
     *
     * @param int $company_id Target merchant company ID
     * @param int $user_id Submitting customer user ID
     * @param string $user_name Display name of the reviewer
     * @param int $rating Numerical star rating (typically 1 to 5)
     * @param string $comment Written feedback or review text
     * @return bool True on successful insertion, false on query failure
     */
    public static function addReview(int $company_id, int $user_id, string $user_name, int $rating, string $comment): bool
    {
        // Insert review record with parameterized values
        $success = Database::getInstance()->execute(
            "INSERT INTO company_reviews (company_id, user_id, user_name, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, NOW())",
            [$company_id, $user_id, $user_name, $rating, $comment]
        ) !== false;

        // On successful write, recompute and synchronize the company's average rating
        if ($success) {
            self::syncRating($company_id);
        }

        return $success;
    }
}
