<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;

use function defined;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * @method array getJsonInput()
 */
class ApiKnowledgeController extends \App\Core\Classes\BaseController
{
    /**
     * Lists active educational courses and associated lessons for a company.
     *
     * @return void
     */
    public function list(): void
    {
        $this->requireMethod('GET');

        $companyId = (int) (request()->get('company_id') ?? 0);
        if ($companyId <= 0) {
            $this->jsonResponse(false, [], 'Invalid company ID', 400);
        }

        $db = Database::getInstance();
        $knowledges = $db->fetchAll("SELECT * FROM knowledges WHERE company_id = ? AND is_active = 1", [$companyId]);

        // Also fetch practice lections for these knowledges
        foreach ($knowledges as &$k) {
            $k['lections'] = $db->fetchAll("SELECT id, title, order_num, duration_minutes FROM practice_lections WHERE knowledge_id = ? ORDER BY order_num ASC", [$k['id']]);
        }

        $this->jsonResponse(true, $knowledges);
    }

    /**
     * Creates a new educational course/knowledge item.
     *
     * @return void
     */
    public function create(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $data = $this->getJsonInput();
        $companyId = (int) ($data['company_id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');
        $price = (float) ($data['price'] ?? 0.0);

        if (empty($name) || $companyId <= 0) {
            $this->jsonResponse(false, [], 'Missing required fields', 400);
        }
        // UPDATE 2 [COURSE-VALID-001]: HTML constraints are not authoritative; reject negative prices server-side.
        if ($price < 0) {
            $this->jsonResponse(false, [], 'Cena nemôže byť záporná.', 422);
        }

        $db = Database::getInstance();
        $db->execute(
            "INSERT INTO knowledges (company_id, name, description, price) VALUES (?, ?, ?, ?)",
            [$companyId, $name, $description, $price]
        );

        $this->jsonResponse(true, ['id' => $db->lastInsertId()], 'Knowledge created successfully');
    }

    /**
     * Updates an existing educational course/knowledge item.
     *
     * @return void
     */
    public function update(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $data = $this->getJsonInput();
        $id = (int) ($data['id'] ?? 0);
        $companyId = (int) ($data['company_id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');
        $price = (float) ($data['price'] ?? 0.0);

        if ($id <= 0 || $companyId <= 0 || empty($name)) {
            $this->jsonResponse(false, [], 'Missing required fields', 400);
        }
        // UPDATE 2 [COURSE-VALID-001]: apply identical validation on edit.
        if ($price < 0) {
            $this->jsonResponse(false, [], 'Cena nemôže byť záporná.', 422);
        }

        $db = Database::getInstance();
        $db->execute(
            "UPDATE knowledges SET name = ?, description = ?, price = ? WHERE id = ? AND company_id = ?",
            [$name, $description, $price, $id, $companyId]
        );

        $this->jsonResponse(true, [], 'Knowledge updated successfully');
    }

    /**
     * Deletes an educational course and its associated data.
     *
     * @return void
     */
    public function delete(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $data = $this->getJsonInput();
        $id = (int) ($data['id'] ?? 0);
        $companyId = (int) ($data['company_id'] ?? 0);

        if ($id <= 0 || $companyId <= 0) {
            $this->jsonResponse(false, [], 'Missing required fields', 400);
        }

        $db = Database::getInstance();
        $db->execute("DELETE FROM knowledges WHERE id = ? AND company_id = ?", [$id, $companyId]);
        $this->jsonResponse(true, [], 'Knowledge deleted successfully');
    }

    /**
     * Creates a new lesson/lecture in an educational course.
     *
     * @return void
     */
    public function createLection(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $data = $this->getJsonInput();
        $knowledgeId = (int) ($data['knowledge_id'] ?? 0);
        $title = trim($data['title'] ?? '');
        $contentHtml = trim($data['content_html'] ?? '');
        $videoUrl = trim($data['video_url'] ?? '');
        $durationMinutes = (int) ($data['duration_minutes'] ?? 0);

        if (empty($title) || $knowledgeId <= 0) {
            $this->jsonResponse(false, [], 'Missing required fields', 400);
        }

        // Add to DB
        $db = Database::getInstance();
        $maxOrder = $db->fetchValue("SELECT MAX(order_num) FROM practice_lections WHERE knowledge_id = ?", [$knowledgeId]);
        $nextOrder = $maxOrder ? $maxOrder + 1 : 1;

        $db->execute(
            "INSERT INTO practice_lections (knowledge_id, title, content_html, video_url, order_num, duration_minutes) VALUES (?, ?, ?, ?, ?, ?)",
            [$knowledgeId, $title, $contentHtml, $videoUrl, $nextOrder, $durationMinutes]
        );

        $this->jsonResponse(true, ['id' => $db->lastInsertId()], 'Lection added successfully');
    }

    /**
     * Deletes a lesson/lecture by identifier.
     *
     * @return void
     */
    public function deleteLection(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $data = $this->getJsonInput();
        $lectionId = (int) ($data['lection_id'] ?? 0);

        if ($lectionId <= 0) {
            $this->jsonResponse(false, [], 'Invalid ID', 400);
        }

        Database::getInstance()->execute("DELETE FROM practice_lections WHERE id = ?", [$lectionId]);
        $this->jsonResponse(true, [], 'Lection deleted');
    }
}
