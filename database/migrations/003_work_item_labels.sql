CREATE TABLE IF NOT EXISTS work_item_labels (
 work_item_id BIGINT UNSIGNED NOT NULL, label VARCHAR(50) NOT NULL,
 PRIMARY KEY(work_item_id,label), KEY work_label_name(label),
 FOREIGN KEY(work_item_id) REFERENCES work_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
