-- ImpactOne feature update: run once in phpMyAdmin after selecting impactone_db.
-- All statements are safe to run on the existing project schema.

CREATE TABLE IF NOT EXISTS volunteer_badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    volunteer_id INT NOT NULL,
    badge_key VARCHAR(50) NOT NULL,
    awarded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_volunteer_badge (volunteer_id, badge_key),
    CONSTRAINT fk_volunteer_badges_user FOREIGN KEY (volunteer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The original DECIMAL(3,2) field cannot store a score such as 86.00.
ALTER TABLE ngos MODIFY impact_score DECIMAL(5,2) NOT NULL DEFAULT 0.00;

-- Reviews are protected against duplicates in application code so this migration
-- remains safe on both MySQL and MariaDB versions shipped with XAMPP.
