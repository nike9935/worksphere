ALTER TABLE users ADD COLUMN theme_preference ENUM('system','light','dark') NOT NULL DEFAULT 'system';
