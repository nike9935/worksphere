CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(80) NOT NULL UNIQUE,
 display_name VARCHAR(160) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','member','viewer') NOT NULL DEFAULT 'member', active TINYINT(1) NOT NULL DEFAULT 1,
 force_password_change TINYINT(1) NOT NULL DEFAULT 0, theme_preference ENUM('system','light','dark') NOT NULL DEFAULT 'system', failed_attempts INT NOT NULL DEFAULT 0,
 locked_until DATETIME NULL, last_login DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS projects (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NOT NULL, project_key VARCHAR(12) NOT NULL UNIQUE,
 description TEXT NULL, color CHAR(7) NOT NULL DEFAULT '#2563eb', visibility ENUM('private','internal','public') NOT NULL DEFAULT 'internal',
 lead_id BIGINT UNSIGNED NULL, created_by BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (lead_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS project_members (
 project_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, role ENUM('manager','member','viewer') NOT NULL DEFAULT 'member',
 PRIMARY KEY(project_id,user_id), FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_groups (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, description VARCHAR(255) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS group_members (
 group_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(group_id,user_id), KEY group_member_user(user_id),
 FOREIGN KEY(group_id) REFERENCES work_groups(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS group_project_access (
 group_id BIGINT UNSIGNED NOT NULL, project_id BIGINT UNSIGNED NOT NULL, role ENUM('manager','member','viewer') NOT NULL DEFAULT 'member',
 PRIMARY KEY(group_id,project_id), KEY group_project_project(project_id),
 FOREIGN KEY(group_id) REFERENCES work_groups(id) ON DELETE CASCADE, FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS statuses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, category ENUM('To Do','In Progress','Done') NOT NULL,
 color CHAR(7) NOT NULL DEFAULT '#64748b', sort_order INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS workflow_transitions (
 from_status_id BIGINT UNSIGNED NOT NULL, to_status_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(from_status_id,to_status_id), FOREIGN KEY(from_status_id) REFERENCES statuses(id) ON DELETE CASCADE,
 FOREIGN KEY(to_status_id) REFERENCES statuses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
CREATE TABLE IF NOT EXISTS priorities (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(40) NOT NULL UNIQUE, sort_order INT NOT NULL DEFAULT 0, color CHAR(7) NOT NULL DEFAULT '#64748b', active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_types (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL UNIQUE, description VARCHAR(255) NULL, color CHAR(7) NOT NULL DEFAULT '#6366f1', hierarchy_level INT NOT NULL DEFAULT 3, active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, project_id BIGINT UNSIGNED NOT NULL, project_number INT UNSIGNED NOT NULL,
 summary VARCHAR(240) NOT NULL, description TEXT NULL, work_type_id BIGINT UNSIGNED NOT NULL, status_id BIGINT UNSIGNED NOT NULL,
 priority_id BIGINT UNSIGNED NOT NULL, assignee_id BIGINT UNSIGNED NULL, reporter_id BIGINT UNSIGNED NOT NULL,
 parent_id BIGINT UNSIGNED NULL, due_date DATE NULL, estimate_minutes INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY project_number_unique(project_id,project_number), KEY work_item_status(project_id,status_id), KEY work_item_assignee(assignee_id),
 FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE, FOREIGN KEY(work_type_id) REFERENCES work_types(id),
 FOREIGN KEY(status_id) REFERENCES statuses(id), FOREIGN KEY(priority_id) REFERENCES priorities(id),
 FOREIGN KEY(assignee_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY(reporter_id) REFERENCES users(id),
 FOREIGN KEY(parent_id) REFERENCES work_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_item_comments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, work_item_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 body TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_item_watchers (
 work_item_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(work_item_id,user_id), KEY watcher_user(user_id),
 FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_item_labels (
 work_item_id BIGINT UNSIGNED NOT NULL, label VARCHAR(50) NOT NULL,
 PRIMARY KEY(work_item_id,label), KEY work_label_name(label),
 FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_item_attachments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, work_item_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 original_name VARCHAR(255) NOT NULL, stored_name CHAR(64) NOT NULL UNIQUE, mime_type VARCHAR(120) NOT NULL, size_bytes INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id),
 KEY attachment_item(work_item_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_item_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, work_item_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 field_name VARCHAR(80) NOT NULL, old_value TEXT NULL, new_value TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY history_item(work_item_id,created_at), FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_item_links (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, source_item_id BIGINT UNSIGNED NOT NULL, target_item_id BIGINT UNSIGNED NOT NULL,
 link_type ENUM('blocks','is_blocked_by','relates_to','duplicates','is_duplicated_by') NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_item_link(source_item_id,target_item_id,link_type),
 FOREIGN KEY(source_item_id) REFERENCES work_items(id) ON DELETE CASCADE, FOREIGN KEY(target_item_id) REFERENCES work_items(id) ON DELETE CASCADE,
 FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, work_item_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 duration_minutes INT UNSIGNED NOT NULL, description TEXT NULL, logged_for DATE NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS timers (
 user_id BIGINT UNSIGNED PRIMARY KEY, work_item_id BIGINT UNSIGNED NOT NULL, started_at DATETIME NOT NULL,
 description VARCHAR(1000) NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, actor_id BIGINT UNSIGNED NULL,
 work_item_id BIGINT UNSIGNED NULL, event_key VARCHAR(80) NOT NULL, body VARCHAR(500) NOT NULL,
 read_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY notification_inbox(user_id,read_at,created_at), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS notification_preferences (
 user_id BIGINT UNSIGNED NOT NULL, event_key VARCHAR(80) NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 1,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,event_key), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS dashboards (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, owner_id BIGINT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL,
 is_default TINYINT(1) NOT NULL DEFAULT 0, shared TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY dashboard_owner(owner_id), FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS dashboard_gadgets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, dashboard_id BIGINT UNSIGNED NOT NULL, gadget_type ENUM('assigned','status','overdue','deadlines','activity') NOT NULL,
 title VARCHAR(120) NOT NULL, position INT NOT NULL DEFAULT 0, config_json TEXT NULL,
 FOREIGN KEY(dashboard_id) REFERENCES dashboards(id) ON DELETE CASCADE, KEY gadget_position(dashboard_id,position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS app_settings (
 setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS custom_fields (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, description VARCHAR(255) NULL,
 field_type ENUM('text','textarea','number','decimal','date','datetime','checkbox','single_select','multi_select','radio','user_picker','multi_user_picker','url','email','phone','labels') NOT NULL,
 required TINYINT(1) NOT NULL DEFAULT 0, default_value TEXT NULL, placeholder VARCHAR(160) NULL, options_json TEXT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS custom_field_values (
 work_item_id BIGINT UNSIGNED NOT NULL, field_id BIGINT UNSIGNED NOT NULL, value_text LONGTEXT NULL,
 updated_by BIGINT UNSIGNED NOT NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(work_item_id,field_id), FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE,
 FOREIGN KEY(field_id) REFERENCES custom_fields(id) ON DELETE CASCADE, FOREIGN KEY(updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NULL, action_name VARCHAR(100) NOT NULL,
 entity_type VARCHAR(80) NOT NULL, entity_id BIGINT UNSIGNED NULL, old_value LONGTEXT NULL, new_value LONGTEXT NULL,
 ip_address VARCHAR(45) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY audit_time(created_at), KEY audit_entity(entity_type,entity_id), FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS schema_migrations (
 version VARCHAR(120) PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS saved_filters (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, owner_id BIGINT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL,
 description VARCHAR(255) NULL, query_json TEXT NOT NULL, shared TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY saved_filter_visibility(owner_id,shared), FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS search_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, query_json TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY search_history_user(user_id,created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS project_templates (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, description VARCHAR(255) NULL,
 source_project_id BIGINT UNSIGNED NULL, snapshot_json LONGTEXT NOT NULL, created_by BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY project_template_source(source_project_id),
 FOREIGN KEY(source_project_id) REFERENCES projects(id) ON DELETE SET NULL,
 FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
