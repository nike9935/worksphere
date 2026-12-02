CREATE TABLE IF NOT EXISTS recurring_work_rules (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, project_id BIGINT UNSIGNED NOT NULL,
 source_work_item_id BIGINT UNSIGNED NULL, created_by BIGINT UNSIGNED NULL,
 cadence ENUM('daily','weekly','monthly','yearly','custom') NOT NULL,
 interval_count SMALLINT UNSIGNED NOT NULL DEFAULT 1, anchor_month TINYINT UNSIGNED NOT NULL,
 anchor_day TINYINT UNSIGNED NOT NULL, start_date DATE NOT NULL, next_run DATE NOT NULL,
 end_date DATE NULL, max_occurrences INT UNSIGNED NULL, occurrences_created INT UNSIGNED NOT NULL DEFAULT 0,
 snapshot_json LONGTEXT NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, last_run_at DATETIME NULL,
 last_error VARCHAR(500) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY recurring_due(active,next_run), KEY recurring_project(project_id,active),
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
 FOREIGN KEY(source_work_item_id) REFERENCES work_items(id) ON DELETE SET NULL,
 FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
