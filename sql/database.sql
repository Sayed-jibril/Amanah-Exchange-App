-- Multi-Currency Exchange Management System
-- Complete Database Schema - MariaDB/MySQL Compatible
-- Run this in phpMyAdmin or MySQL command line

CREATE DATABASE IF NOT EXISTS exchange_system;
USE exchange_system;

-- =====================================================
-- TABLE: users
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    status ENUM('pending', 'active', 'suspended') DEFAULT 'pending',
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_expires DATETIME,
    profile_pic VARCHAR(255) DEFAULT 'default-avatar.png',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_status_role (status, role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: exchange_rates
-- =====================================================
CREATE TABLE IF NOT EXISTS exchange_rates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    from_currency VARCHAR(10) DEFAULT 'SEK',
    to_currency VARCHAR(10) DEFAULT 'TRY',
    rate DECIMAL(10, 4) NOT NULL,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_currency_pair (from_currency, to_currency)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: transactions
-- =====================================================
CREATE TABLE IF NOT EXISTS transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    sender_name VARCHAR(100) NOT NULL,
    bank_name VARCHAR(50) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    amount_sek DECIMAL(15, 2) NOT NULL,
    exchange_rate_used DECIMAL(10, 4) NOT NULL,
    amount_try DECIMAL(15, 2) NOT NULL,
    reference_code VARCHAR(50) UNIQUE NOT NULL,
    receipt_file VARCHAR(255),
    status ENUM('pending', 'paid', 'rejected') DEFAULT 'pending',
    admin_note TEXT,
    approved_by INT,
    paid_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_reference (reference_code),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: bank_statements
-- =====================================================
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

-- =====================================================
-- TABLE: bank_transactions
-- =====================================================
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

-- =====================================================
-- TABLE: notifications
-- =====================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: audit_logs
-- =====================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_action (user_id, action),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: settings
-- =====================================================
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: rate_alerts
-- =====================================================
CREATE TABLE IF NOT EXISTS rate_alerts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    target_rate DECIMAL(10,4) NOT NULL,
    from_currency VARCHAR(10) DEFAULT 'SEK',
    to_currency VARCHAR(10) DEFAULT 'TRY',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    triggered_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_rate (target_rate),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INSERT DEFAULT DATA
-- =====================================================

-- Insert default admin user (password: admin123)
INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified) VALUES
('System Admin', 'admin@exchange.com', '+905551234567', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', TRUE);

-- Insert default exchange rate
INSERT INTO exchange_rates (from_currency, to_currency, rate, updated_by) VALUES
('SEK', 'TRY', 2.75, 1);

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, setting_type) VALUES
('site_name', 'Multi-Currency Exchange', 'text'),
('site_logo', '/assets/img/logo.png', 'text'),
('contact_email', 'support@exchange.com', 'text'),
('contact_phone', '+905551234567', 'text'),
('auto_approve_users', 'false', 'boolean'),
('transaction_prefix', 'S2T', 'text'),
('min_transaction_amount', '100', 'number'),
('max_transaction_amount', '50000', 'number'),
('maintenance_mode', 'false', 'boolean'),
('pwa_enabled', 'true', 'boolean');

-- =====================================================
-- CREATE VIEWS FOR REPORTS
-- =====================================================

CREATE OR REPLACE VIEW daily_transactions_summary AS
SELECT 
    DATE(created_at) as transaction_date,
    COUNT(*) as total_transactions,
    SUM(amount_sek) as total_sek,
    SUM(amount_try) as total_try,
    AVG(exchange_rate_used) as avg_rate,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count
FROM transactions
GROUP BY DATE(created_at)
ORDER BY transaction_date DESC;

CREATE OR REPLACE VIEW user_statistics AS
SELECT 
    DATE(created_at) as registration_date,
    COUNT(*) as new_users,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_users
FROM users
GROUP BY DATE(created_at)
ORDER BY registration_date DESC;

-- =====================================================
-- SAMPLE DATA FOR TESTING
-- =====================================================

-- Insert sample user (password: password123)
INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified) VALUES
('John Doe', 'john@example.com', '+905551234568', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'active', TRUE);

-- Insert sample transactions
INSERT INTO transactions (user_id, sender_name, bank_name, account_number, amount_sek, exchange_rate_used, amount_try, reference_code, status) VALUES
(2, 'John Doe', 'Swedbank', '1234567890', 1000, 2.75, 2750, 'S2T-20231225-000001', 'pending'),
(2, 'John Doe', 'SEB', '0987654321', 2500, 2.75, 6875, 'S2T-20231225-000002', 'paid');

-- Insert sample notification
INSERT INTO notifications (user_id, title, message, type) VALUES
(2, 'Welcome!', 'Your account has been approved. You can now create transactions.', 'success');

-- Insert sample audit log
INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address) VALUES
(1, 'LOGIN', 'user', 1, '127.0.0.1');

-- =====================================================
-- INDEXES FOR PERFORMANCE
-- =====================================================

CREATE INDEX idx_transactions_created_status ON transactions(created_at, status);
CREATE INDEX idx_transactions_user_created ON transactions(user_id, created_at);
CREATE INDEX idx_bank_transactions_date_match ON bank_transactions(transaction_date, matched_transaction_id);
CREATE INDEX idx_notifications_user_created ON notifications(user_id, created_at);
CREATE INDEX idx_audit_logs_created_user ON audit_logs(created_at, user_id);

-- =====================================================
-- COMPLETED: Database is ready!
-- =====================================================

SELECT 'Database setup complete!' as 'Status';