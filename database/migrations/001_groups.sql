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
