-- Additive migration. Back up the live database before applying. Never import schema.sql.
CREATE TABLE IF NOT EXISTS avatar_requests (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  private_name VARCHAR(80) DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME DEFAULT NULL,
  reviewer_id INT UNSIGNED DEFAULT NULL,
  rejection_reason VARCHAR(255) DEFAULT NULL,
  CONSTRAINT fk_avatar_request_user FOREIGN KEY (user_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE,
  CONSTRAINT fk_avatar_request_reviewer FOREIGN KEY (reviewer_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL,
  KEY idx_avatar_request_status (status, submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS avatar_upload_limits (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  window_started DATETIME NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_avatar_limit_user FOREIGN KEY (user_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
