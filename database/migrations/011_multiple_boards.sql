CREATE TABLE IF NOT EXISTS boards (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, project_id BIGINT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL,
 board_type ENUM('kanban','scrum') NOT NULL DEFAULT 'kanban', is_default TINYINT(1) NOT NULL DEFAULT 0,
 created_by BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY board_name_project(project_id,name), KEY board_project_default(project_id,is_default),
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE, FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS board_columns (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, board_id BIGINT UNSIGNED NOT NULL, status_id BIGINT UNSIGNED NOT NULL,
 column_name VARCHAR(80) NOT NULL, sort_order INT NOT NULL DEFAULT 0, wip_limit INT UNSIGNED NOT NULL DEFAULT 0,
 UNIQUE KEY board_column_status(board_id,status_id), KEY board_column_order(board_id,sort_order),
 FOREIGN KEY(board_id) REFERENCES boards(id) ON DELETE CASCADE, FOREIGN KEY(status_id) REFERENCES statuses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO boards(project_id,name,board_type,is_default,created_by)
SELECT p.id,'Project board','kanban',1,p.created_by FROM projects p
WHERE NOT EXISTS(SELECT 1 FROM boards b WHERE b.project_id=p.id);
INSERT IGNORE INTO board_columns(board_id,status_id,column_name,sort_order,wip_limit)
SELECT b.id,s.id,s.name,s.sort_order,0 FROM boards b JOIN statuses s
WHERE s.active=1 OR EXISTS(SELECT 1 FROM work_items wi WHERE wi.project_id=b.project_id AND wi.status_id=s.id);