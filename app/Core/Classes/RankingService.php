<?php

declare(strict_types=1);

namespace App\Core\Classes;

use App\Core\Classes\Database;

use function in_array;

/**
 * Service responsible for calculating and updating entity ranking scores.
 *
 * Scoring model components:
 * - Subscription status (Max 20 points)
 * - Average review ratings (Max 40 points)
 * - Profile and routine questions completeness (Max 40 points)
 */
class RankingService
{
    /**
     * Initializes the ranking service with database dependency.
     *
     * @param Database $db Active database instance
     */
    public function __construct(private Database $db)
    {
    }

    /**
     * Calculates and updates the ranking score for a specific entity.
     *
     * @param string $type Entity table name (currently supports 'companies')
     * @param int $id Entity primary key identifier
     * @return void
     */
    public function calculateEntityScore(string $type, int $id): void
    {
        if (!in_array($type, ['companies'], true)) {
            return;
        }

        // 1. Get entity details
        $entity = $this->db->fetchRow("SELECT category " . ($type === 'companies' ? ", subscription_status" : "") . " FROM {$type} WHERE id = ?", [$id]);

        if (!$entity) {
            return;
        }

        $category = $entity['category'] ?? '';

        // 2. Subscription Score (Max 20)
        $subscriptionScore = 0;
        if ($type === 'companies') {
            $subscriptionStatus = $entity['subscription_status'] ?? 'none';
            if ($subscriptionStatus === 'active') {
                $subscriptionScore = 20;
            } elseif ($subscriptionStatus === 'trial') {
                $subscriptionScore = 10;
            }
        }

        // 3. Rating Score (Max 40)
        $ratingScore = 0;
        if ($type === 'companies') {
            $avg_rating = $this->db->fetchValue("SELECT AVG(rating) FROM company_reviews WHERE company_id = ?", [$id]);

            if ($avg_rating !== null) {
                $ratingScore = ((float)$avg_rating / 5) * 40;
            }
        }

        // 4. Profile Completeness Score (Max 40)
        $completenessScore = 0;
        $totalQuestions = (int) $this->db->fetchValue("SELECT COUNT(*) FROM routine_questions WHERE category = ? OR category IS NULL", [$category]);

        if ($totalQuestions > 0) {
            $table = 'company_answers';
            $column = 'company_id';

            $answeredQuestions = (int) $this->db->fetchValue("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?", [$id]);
            $completenessScore = min(40.0, ($answeredQuestions / $totalQuestions) * 40);
        } else {
            $completenessScore = 40;
        }

        // 5. Total Score
        $totalScore = $subscriptionScore + $ratingScore + $completenessScore;
        $totalScore = round($totalScore, 2);

        // 6. Update Database
        $this->db->execute("UPDATE {$type} SET ranking_score = ? WHERE id = ?", [$totalScore, $id]);
    }

    /**
     * Recalculates the ranking score for all entities (Cron friendly)
     */
    public function calculateForAll(): void
    {
        // 1. Bulk Update for Companies
        $cSql = "UPDATE companies c
        LEFT JOIN (
            SELECT company_id, AVG(rating) as avg_rating
            FROM company_reviews
            GROUP BY company_id
        ) cr ON cr.company_id = c.id
        LEFT JOIN (
            SELECT company_id, COUNT(*) as answered
            FROM company_answers
            GROUP BY company_id
        ) ca ON ca.company_id = c.id
        LEFT JOIN (
            SELECT category, COUNT(*) as total
            FROM routine_questions
            WHERE category IS NOT NULL
            GROUP BY category
        ) rq ON rq.category = c.category
        CROSS JOIN (
            SELECT COUNT(*) as total_global 
            FROM routine_questions 
            WHERE category IS NULL
        ) global_rq
        SET c.ranking_score = ROUND(
            (CASE 
                WHEN c.subscription_status = 'active' THEN 20 
                WHEN c.subscription_status = 'trial' THEN 10 
                ELSE 0 
            END) +
            (IFNULL(cr.avg_rating, 0) / 5 * 40) +
            (
                CASE 
                    WHEN (IFNULL(rq.total, 0) + global_rq.total_global) > 0 
                    THEN LEAST(40, (IFNULL(ca.answered, 0) / (IFNULL(rq.total, 0) + global_rq.total_global) * 40))
                    ELSE 40 
                END
            )
        , 2)";
        $this->db->execute($cSql);
    }
}
