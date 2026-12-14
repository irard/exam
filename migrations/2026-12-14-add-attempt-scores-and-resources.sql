-- Run once on databases created from the previous schema.sql.
ALTER TABLE attempts
    ADD COLUMN max_score INT DEFAULT NULL AFTER raw_score,
    ADD COLUMN percentage DECIMAL(5,2) DEFAULT NULL AFTER max_score;

UPDATE attempts
SET max_score = CASE
    WHEN JSON_VALID(selected_question_ids) THEN JSON_LENGTH(selected_question_ids)
    ELSE 50
END
WHERE max_score IS NULL;

UPDATE attempts
SET percentage = ROUND(raw_score / NULLIF(max_score, 0) * 100, 2)
WHERE percentage IS NULL AND raw_score IS NOT NULL;

CREATE TABLE IF NOT EXISTS exam_resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (exam_id),
    CONSTRAINT fk_exam_resources_exam
        FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
