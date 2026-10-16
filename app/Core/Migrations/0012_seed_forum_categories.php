<?php

/**
 * Migration 0012: Seed Forum Categories
 *
 * Sequence: 0012
 * Target Tables: `forum_categories`
 *
 * Architectural Role:
 * Seeds baseline default forum categories ('Všeobecná diskusia', 'Otázky a Odpovede', 'Recenzie a Skúsenosti', 'Novinky a Zľavy')
 * into `forum_categories` if the table is unpopulated.
 *
 * Schema Modifications:
 * - Checks `SELECT COUNT(*) FROM forum_categories`; if 0, inserts 4 standard platform categories with FontAwesome icons.
 *
 * Upstream Runner:
 * \App\Core\Classes\MigrationRunner::checkAndRun()
 *
 * Rollback / Idempotency:
 * Guarded by count check (`$res == 0`) ensuring idempotency. Rollback requires `DELETE FROM forum_categories;`.
 *
 * @param \Database $db   Active database instance
 * @param callable  $exec SQL execution callback for schema alterations
 * @return void
 */

// Migration 0012: Seed Forum Categories
return function (\Database $db, callable $exec): void {
    $res = $db->fetchValue("SELECT COUNT(*) FROM forum_categories");
    if ($res == 0) {
        $exec("INSERT INTO forum_categories (name, description, icon_class, color, order_num) VALUES 
                ('Všeobecná diskusia', 'Miesto pre všeobecné rozhovory.', 'fas fa-comments', '#3b82f6', 1),
                ('Otázky a Odpovede', 'Máte otázku pred rezerváciou?', 'fas fa-question-circle', '#3b82f6', 2),
                ('Recenzie a Skúsenosti', 'Podeľte sa o svoje skúsenosti.', 'fas fa-star', '#3b82f6', 3),
                ('Novinky a Zľavy', 'Informácie o najnovších akciách.', 'fas fa-bullhorn', '#3b82f6', 4)");
    }

};
