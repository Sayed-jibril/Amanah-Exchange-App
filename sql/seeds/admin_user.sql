-- Seed: Default Admin User
-- Password: admin123

USE exchange_system;

INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified, created_at) VALUES
('System Admin', 'admin@exchange.com', '+905551234567', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', TRUE, NOW())
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    phone = VALUES(phone),
    role = VALUES(role),
    status = VALUES(status);

-- Ensure settings exist
INSERT INTO settings (setting_key, setting_value, setting_type) VALUES
('site_name', 'Multi-Currency Exchange', 'text'),
('contact_email', 'support@exchange.com', 'text'),
('contact_phone', '+905551234567', 'text'),
('transaction_prefix', 'S2T', 'text'),
('min_transaction_amount', '100', 'number'),
('max_transaction_amount', '50000', 'number')
ON DUPLICATE KEY UPDATE
    setting_value = VALUES(setting_value);

-- Initial exchange rate
INSERT INTO exchange_rates (from_currency, to_currency, rate, updated_by) VALUES
('SEK', 'TRY', 2.75, 1)
ON DUPLICATE KEY UPDATE
    rate = VALUES(rate),
    updated_by = VALUES(updated_by);