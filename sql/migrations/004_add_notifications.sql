-- Migration 004: Add Rate Alerts and PWA Support
-- Created: 2024-02-15

USE exchange_system;

-- Rate alerts table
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

-- PWA subscriptions table (for push notifications)
CREATE TABLE IF NOT EXISTS pwa_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    endpoint VARCHAR(500) NOT NULL,
    auth_key VARCHAR(100),
    p256dh_key VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_endpoint (endpoint(255)),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Daily transaction summary view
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

-- User statistics view
CREATE OR REPLACE VIEW user_statistics AS
SELECT 
    DATE(created_at) as registration_date,
    COUNT(*) as new_users,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_users
FROM users
GROUP BY DATE(created_at)
ORDER BY registration_date DESC;

-- Trigger to check rate alerts
DELIMITER //
CREATE TRIGGER check_rate_alerts
AFTER INSERT ON exchange_rates
FOR EACH ROW
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE alert_user_id INT;
    DECLARE alert_id INT;
    DECLARE alert_target DECIMAL(10,4);
    DECLARE cur CURSOR FOR 
        SELECT id, user_id, target_rate 
        FROM rate_alerts 
        WHERE is_active = TRUE 
        AND target_rate <= NEW.rate
        AND from_currency = NEW.from_currency
        AND to_currency = NEW.to_currency;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN cur;
    
    read_loop: LOOP
        FETCH cur INTO alert_id, alert_user_id, alert_target;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        -- Mark alert as triggered
        UPDATE rate_alerts SET 
            is_active = FALSE, 
            triggered_at = NOW() 
        WHERE id = alert_id;
        
        -- Create notification
        INSERT INTO notifications (user_id, title, message, type, link)
        VALUES (
            alert_user_id,
            'Rate Alert Triggered',
            CONCAT('Your target rate of 1 ', NEW.from_currency, ' = ', alert_target, ' ', NEW.to_currency, ' has been reached. Current rate: ', NEW.rate),
            'success',
            '/user/rate-alerts.php'
        );
    END LOOP;
    
    CLOSE cur;
END//
DELIMITER ;