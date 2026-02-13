-- Migration 002: Add Bank Statement Tables
-- Created: 2024-01-15

USE exchange_system;

-- Bank statements table
CREATE TABLE IF NOT EXISTS bank_statements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type ENUM('PDF', 'CSV') NOT NULL,
    file_size INT,
    uploaded_by INT NOT NULL,
    processed BOOLEAN DEFAULT FALSE,
    matched_count INT DEFAULT 0,
    unmatched_count INT DEFAULT 0,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_uploaded_by (uploaded_by),
    INDEX idx_processed (processed)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bank transactions table
CREATE TABLE IF NOT EXISTS bank_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    statement_id INT NOT NULL,
    transaction_date DATE NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'SEK',
    description TEXT,
    extracted_reference VARCHAR(100),
    matched_transaction_id INT,
    match_confidence ENUM('auto', 'manual', 'pending') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (statement_id) REFERENCES bank_statements(id) ON DELETE CASCADE,
    FOREIGN KEY (matched_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
    INDEX idx_statement (statement_id),
    INDEX idx_match_status (matched_transaction_id),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_reference (extracted_reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Trigger to log bank statement uploads
DELIMITER //
CREATE TRIGGER log_bank_statement_upload
AFTER INSERT ON bank_statements
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_values)
    VALUES (NEW.uploaded_by, 'UPLOAD_STATEMENT', 'bank_statement', NEW.id,
            JSON_OBJECT('file_name', NEW.file_name, 'file_type', NEW.file_type, 'file_size', NEW.file_size));
END//
DELIMITER ;