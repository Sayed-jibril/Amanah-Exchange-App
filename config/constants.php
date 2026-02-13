<?php
/**
 * System Constants and Lookup Tables
 */

// User roles
define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'user');

// User statuses
define('STATUS_ACTIVE', 'active');
define('STATUS_PENDING', 'pending');
define('STATUS_SUSPENDED', 'suspended');

// Transaction statuses
define('TXN_PENDING', 'pending');
define('TXN_PAID', 'paid');
define('TXN_REJECTED', 'rejected');

// Notification types
define('NOTIF_INFO', 'info');
define('NOTIF_SUCCESS', 'success');
define('NOTIF_WARNING', 'warning');
define('NOTIF_DANGER', 'danger');

// File types
define('FILE_RECEIPT', 'receipt');
define('FILE_STATEMENT', 'statement');
define('FILE_AVATAR', 'avatar');

// Match confidence
define('MATCH_AUTO', 'auto');
define('MATCH_MANUAL', 'manual');
define('MATCH_PENDING', 'pending');

// Audit actions
define('ACTION_LOGIN', 'LOGIN');
define('ACTION_LOGOUT', 'LOGOUT');
define('ACTION_CREATE', 'CREATE');
define('ACTION_UPDATE', 'UPDATE');
define('ACTION_DELETE', 'DELETE');
define('ACTION_APPROVE', 'APPROVE');
define('ACTION_REJECT', 'REJECT');
define('ACTION_UPLOAD', 'UPLOAD');
define('ACTION_DOWNLOAD', 'DOWNLOAD');
define('ACTION_MATCH', 'MATCH');

// Exchange rate constants
define('RATE_MIN', 0.0001);
define('RATE_MAX', 9999.9999);
define('RATE_DECIMALS', 4);

// Bank list
define('BANKS_SEK', [
    'Swedbank',
    'SEB',
    'Handelsbanken',
    'Nordea',
    'Danske Bank',
    'Länsförsäkringar',
    'Skandia',
    'Ica Banken',
    'SBAB',
    'Avanza'
]);

// Report types
define('REPORT_TRANSACTIONS', 'transactions');
define('REPORT_REVENUE', 'revenue');
define('REPORT_USERS', 'users');
define('REPORT_RECONCILIATION', 'reconciliation');

// Date formats
define('DATE_FORMAT', 'd/m/Y');
define('DATETIME_FORMAT', 'd/m/Y H:i');
define('SQL_DATE_FORMAT', 'Y-m-d');
define('SQL_DATETIME_FORMAT', 'Y-m-d H:i:s');

// Cache keys
define('CACHE_RATE', 'exchange_rate');
define('CACHE_STATS', 'dashboard_stats');
define('CACHE_SETTINGS', 'system_settings');

// Error codes
define('ERR_NONE', 0);
define('ERR_NOT_FOUND', 404);
define('ERR_UNAUTHORIZED', 401);
define('ERR_FORBIDDEN', 403);
define('ERR_VALIDATION', 422);
define('ERR_SERVER', 500);

// Success messages
define('MSG_LOGIN_SUCCESS', 'Login successful');
define('MSG_LOGOUT_SUCCESS', 'Logged out successfully');
define('MSG_REGISTER_SUCCESS', 'Registration successful. Please check your email.');
define('MSG_PASSWORD_RESET', 'Password reset successfully');
define('MSG_PROFILE_UPDATED', 'Profile updated successfully');
define('MSG_TRANSACTION_CREATED', 'Transaction created successfully');
define('MSG_UPLOAD_SUCCESS', 'File uploaded successfully');
define('MSG_MATCH_SUCCESS', 'Transaction matched successfully');

// Error messages
define('ERR_LOGIN_FAILED', 'Invalid credentials');
define('ERR_ACCOUNT_INACTIVE', 'Your account is not active');
define('ERR_ACCOUNT_PENDING', 'Your account is pending approval');
define('ERR_ACCOUNT_SUSPENDED', 'Your account has been suspended');
define('ERR_EMAIL_EXISTS', 'Email already registered');
define('ERR_INVALID_TOKEN', 'Invalid or expired token');
define('ERR_PASSWORD_MISMATCH', 'Passwords do not match');
define('ERR_FILE_TOO_LARGE', 'File size exceeds limit');
define('ERR_INVALID_FILE_TYPE', 'File type not allowed');
define('ERR_TRANSACTION_NOT_FOUND', 'Transaction not found');
define('ERR_RATE_INVALID', 'Invalid exchange rate');

// PWA constants
define('PWA_CACHE_NAME', 'exchange-cache-v1');
define('PWA_OFFLINE_PAGE', '/offline.html');
define('PWA_START_URL', '/');
define('PWA_DISPLAY', 'standalone');
define('PWA_ORIENTATION', 'portrait');

// API endpoints
define('API_BASE', '/api/' . API_VERSION);
define('API_AUTH', API_BASE . '/auth');
define('API_USERS', API_BASE . '/users');
define('API_TRANSACTIONS', API_BASE . '/transactions');
define('API_RATES', API_BASE . '/rates');
define('API_RECONCILE', API_BASE . '/reconcile');
define('API_NOTIFICATIONS', API_BASE . '/notifications');
define('API_REPORTS', API_BASE . '/reports');

// Feature flags
define('FEATURE_2FA', false);
define('FEATURE_WEBHOOKS', false);
define('FEATURE_API', true);
define('FEATURE_PWA', true);
define('FEATURE_RATE_ALERTS', true);

// Default values
define('DEFAULT_RATE', 2.75);
define('DEFAULT_MIN_TRANSACTION', 100);
define('DEFAULT_MAX_TRANSACTION', 50000);
define('DEFAULT_TRANSACTION_PREFIX', 'S2T');
define('DEFAULT_PROFILE_PIC', 'default-avatar.png');

// Return constants array for use in config
return [
    'roles' => [ROLE_ADMIN, ROLE_USER],
    'statuses' => [STATUS_ACTIVE, STATUS_PENDING, STATUS_SUSPENDED],
    'transaction_statuses' => [TXN_PENDING, TXN_PAID, TXN_REJECTED],
    'notification_types' => [NOTIF_INFO, NOTIF_SUCCESS, NOTIF_WARNING, NOTIF_DANGER],
    'file_types' => [FILE_RECEIPT, FILE_STATEMENT, FILE_AVATAR],
    'match_confidence' => [MATCH_AUTO, MATCH_MANUAL, MATCH_PENDING],
    'audit_actions' => [
        ACTION_LOGIN, ACTION_LOGOUT, ACTION_CREATE, ACTION_UPDATE,
        ACTION_DELETE, ACTION_APPROVE, ACTION_REJECT, ACTION_UPLOAD,
        ACTION_DOWNLOAD, ACTION_MATCH
    ],
    'banks' => BANKS_SEK,
    'report_types' => [
        REPORT_TRANSACTIONS => 'Transaction Report',
        REPORT_REVENUE => 'Revenue Report',
        REPORT_USERS => 'User Activity Report',
        REPORT_RECONCILIATION => 'Reconciliation Report'
    ],
    'date_formats' => [
        'display' => DATE_FORMAT,
        'display_full' => DATETIME_FORMAT,
        'sql' => SQL_DATE_FORMAT,
        'sql_full' => SQL_DATETIME_FORMAT
    ]
];