<?php
// includes/functions.php - COMPLETE FIXED VERSION
// All functions are PHP 8.2+ compatible, no duplicates, fully optimized

// ============================================
// INPUT SANITIZATION
// ============================================

/**
 * Clean and sanitize user input
 * @param string $data Raw input data
 * @return string Cleaned data
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (basic)
 * @param string $phone Phone to validate
 * @return bool
 */
function isValidPhone($phone) {
    return preg_match('/^[\+]?[0-9\s\-\(\)]{10,20}$/', $phone);
}

// ============================================
// REFERENCE CODE GENERATION
// ============================================

/**
 * Generate unique transaction reference code
 * Format: PREFIX-YYYYMMDD-000001
 * @return string Unique reference code
 */
function generateReferenceCode() {
    $db = (new Database())->getConnection();
    
    try {
        // Get prefix from settings
        $query = "SELECT setting_value FROM settings WHERE setting_key = 'transaction_prefix'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $prefix = $stmt->fetchColumn();
        if (!$prefix) $prefix = 'S2T';
        
        // Get next ID
        $query = "SHOW TABLE STATUS LIKE 'transactions'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $next_id = $result['Auto_increment'] ?? 1;
        
        // Format: PREFIX-YYYYMMDD-000001
        $date = date('Ymd');
        $reference = $prefix . '-' . $date . '-' . str_pad($next_id, 6, '0', STR_PAD_LEFT);
        
        return $reference;
    } catch (PDOException $e) {
        // Fallback with timestamp and random number
        return 'S2T-' . date('Ymd') . '-' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
    }
}

// ============================================
// EXCHANGE RATE FUNCTIONS
// ============================================

/**
 * Get current exchange rate
 * @return float Current exchange rate
 */
function getCurrentExchangeRate() {
    $db = (new Database())->getConnection();
    
    try {
        $query = "SELECT rate FROM exchange_rates ORDER BY id DESC LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $rate = $stmt->fetchColumn();
        return $rate ? floatval($rate) : 2.75;
    } catch (PDOException $e) {
        error_log("Error fetching exchange rate: " . $e->getMessage());
        return 2.75; // Default fallback rate
    }
}

/**
 * Get exchange rate history
 * @param int $days Number of days to get history for
 * @return array Rate history
 */
function getExchangeRateHistory($days = 30) {
    $db = (new Database())->getConnection();
    
    try {
        $query = "SELECT DATE(updated_at) as date, 
                         AVG(rate) as avg_rate,
                         MIN(rate) as min_rate,
                         MAX(rate) as max_rate
                  FROM exchange_rates 
                  WHERE updated_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                  GROUP BY DATE(updated_at)
                  ORDER BY date ASC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching rate history: " . $e->getMessage());
        return [];
    }
}

// ============================================
// FORMATTING FUNCTIONS
// ============================================

/**
 * Format money amount
 * @param float $amount Amount to format
 * @param string $currency Currency code (SEK, TRY, etc.)
 * @return string Formatted money string
 */
function formatMoney($amount, $currency = 'TRY') {
    if (!is_numeric($amount)) $amount = 0;
    return number_format(floatval($amount), 2, ',', '.') . ' ' . $currency;
}

/**
 * Format date for display
 * @param string|DateTime $date Date to format
 * @param string $format Date format
 * @return string Formatted date
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    if (!$date) return 'N/A';
    try {
        $dt = $date instanceof DateTime ? $date : new DateTime($date);
        return $dt->format($format);
    } catch (Exception $e) {
        return 'Invalid date';
    }
}

/**
 * Get status badge HTML
 * @param string $status Status key
 * @return string HTML badge
 */
function getStatusBadge($status) {
    $classes = [
        'pending' => 'badge-pending',
        'paid' => 'badge-paid',
        'rejected' => 'badge-rejected',
        'active' => 'badge-active',
        'suspended' => 'badge-suspended',
        'completed' => 'badge-paid',
        'approved' => 'badge-paid',
        'processing' => 'badge-pending'
    ];
    
    $icons = [
        'pending' => '⏳',
        'paid' => '✅',
        'rejected' => '❌',
        'active' => '✓',
        'suspended' => '⚠️',
        'completed' => '✓',
        'approved' => '✓',
        'processing' => '🔄'
    ];
    
    $class = $classes[$status] ?? 'badge-pending';
    $icon = $icons[$status] ?? '•';
    $display_status = ucfirst(str_replace('_', ' ', $status));
    
    return '<span class="badge ' . $class . '"><span class="badge-icon">' . $icon . '</span> ' . $display_status . '</span>';
}

// ============================================
// FILE UPLOAD FUNCTIONS
// ============================================

/**
 * Upload file to server
 * @param array $file $_FILES array element
 * @param string $folder Subfolder in uploads directory
 * @return array Success/failure with filename or message
 */
function uploadFile($file, $folder = 'receipts') {
    // Validate file array
    if (!isset($file['name']) || !isset($file['tmp_name']) || !isset($file['size'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }
    
    $target_dir = __DIR__ . "/../assets/uploads/{$folder}/";
    
    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        if (!mkdir($target_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Failed to create upload directory'];
        }
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $target_file = $target_dir . $filename;
    
    $allowed_types = ['jpg', 'jpeg', 'png', 'pdf', 'csv'];
    $allowed_mimes = ['image/jpeg', 'image/png', 'application/pdf', 'text/csv', 'text/plain'];
    
    // Check extension
    if (!in_array($extension, $allowed_types)) {
        return ['success' => false, 'message' => 'File type not allowed. Allowed: ' . implode(', ', $allowed_types)];
    }
    
    // Check MIME type if possible
    if (function_exists('mime_content_type')) {
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, $allowed_mimes)) {
            return ['success' => false, 'message' => 'Invalid file content type'];
        }
    }
    
    // Check file size (5MB max)
    $max_size = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $max_size) {
        $size_mb = round($file['size'] / 1024 / 1024, 2);
        return ['success' => false, 'message' => "File too large ({$size_mb}MB). Max size: 5MB"];
    }
    
    // Security check - verify it's an uploaded file
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }
    
    // Move the file
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        // Set proper permissions
        chmod($target_file, 0644);
        return ['success' => true, 'filename' => $filename, 'path' => "assets/uploads/{$folder}/" . $filename];
    }
    
    return ['success' => false, 'message' => 'Upload failed. Check directory permissions.'];
}

/**
 * Delete uploaded file
 * @param string $filename Filename to delete
 * @param string $folder Subfolder in uploads directory
 * @return bool Success
 */
function deleteUploadedFile($filename, $folder = 'receipts') {
    if (empty($filename)) return true;
    
    $filepath = __DIR__ . "/../assets/uploads/{$folder}/" . $filename;
    if (file_exists($filepath) && is_file($filepath)) {
        return unlink($filepath);
    }
    return true;
}

// ============================================
// NOTIFICATION FUNCTIONS
// ============================================

/**
 * Add a notification for a user
 * @param int $user_id User ID
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (info, success, warning, danger)
 * @param string|null $link Optional link
 * @return bool Success
 */
function addNotification($user_id, $title, $message, $type = 'info', $link = null) {
    if (!$user_id) return false;
    
    $db = (new Database())->getConnection();
    
    try {
        $query = "INSERT INTO notifications (user_id, title, message, type, link) 
                  VALUES (:user_id, :title, :message, :type, :link)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':link', $link);
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error adding notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notifications for a user
 * @param int $user_id User ID
 * @param int $limit Maximum number to return
 * @return array Notifications
 */
function getUnreadNotifications($user_id, $limit = 10) {
    if (!$user_id) return [];
    
    $db = (new Database())->getConnection();
    
    try {
        $query = "SELECT * FROM notifications 
                  WHERE user_id = :user_id AND is_read = FALSE 
                  ORDER BY created_at DESC 
                  LIMIT :limit";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Mark notification as read
 * @param int $notification_id Notification ID
 * @param int $user_id User ID (for verification)
 * @return bool Success
 */
function markNotificationRead($notification_id, $user_id = null) {
    $db = (new Database())->getConnection();
    
    try {
        $query = "UPDATE notifications SET is_read = TRUE WHERE id = :id";
        if ($user_id) {
            $query .= " AND user_id = :user_id";
        }
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $notification_id, PDO::PARAM_INT);
        if ($user_id) {
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        }
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error marking notification read: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark all notifications as read for a user
 * @param int $user_id User ID
 * @return bool Success
 */
function markAllNotificationsRead($user_id) {
    if (!$user_id) return false;
    
    $db = (new Database())->getConnection();
    
    try {
        $query = "UPDATE notifications SET is_read = TRUE WHERE user_id = :user_id AND is_read = FALSE";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error marking all notifications read: " . $e->getMessage());
        return false;
    }
}

// ============================================
// AUDIT LOGGING FUNCTIONS
// ============================================

/**
 * Log user activity to audit log
 * @param int $user_id User ID
 * @param string $action Action performed
 * @param string $entity_type Entity type (user, transaction, rate, etc.)
 * @param int $entity_id Entity ID
 * @param string|null $old_values JSON string of old values
 * @param string|null $new_values JSON string of new values
 * @return bool Success
 */
function logActivity($user_id, $action, $entity_type, $entity_id, $old_values = null, $new_values = null) {
    $db = (new Database())->getConnection();
    
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        // Limit length of user_agent
        if ($user_agent && strlen($user_agent) > 500) {
            $user_agent = substr($user_agent, 0, 500) . '...';
        }
        
        $query = "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent) 
                  VALUES (:user_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip, :ua)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':entity_type', $entity_type);
        $stmt->bindParam(':entity_id', $entity_id, PDO::PARAM_INT);
        $stmt->bindParam(':old_values', $old_values);
        $stmt->bindParam(':new_values', $new_values);
        $stmt->bindParam(':ip', $ip);
        $stmt->bindParam(':ua', $user_agent);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error logging activity: " . $e->getMessage());
        return false;
    }
}

// ============================================
// SETTINGS FUNCTIONS
// ============================================

/**
 * Get system setting value
 * @param string $key Setting key
 * @param mixed $default Default value if not found
 * @return mixed Setting value or default
 */
function getSetting($key, $default = null) {
    $db = (new Database())->getConnection();
    
    try {
        static $settings_cache = [];
        
        // Check cache first
        if (isset($settings_cache[$key])) {
            return $settings_cache[$key];
        }
        
        $query = "SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':key', $key);
        $stmt->execute();
        
        $value = $stmt->fetchColumn();
        
        // Cache the result
        $settings_cache[$key] = $value !== false ? $value : $default;
        
        return $settings_cache[$key];
    } catch (PDOException $e) {
        error_log("Error getting setting: " . $e->getMessage());
        return $default;
    }
}

/**
 * Update system setting
 * @param string $key Setting key
 * @param mixed $value Setting value
 * @param int $user_id User ID performing update
 * @return bool Success
 */
function updateSetting($key, $value, $user_id = null) {
    $db = (new Database())->getConnection();
    
    try {
        // Check if setting exists
        $check = "SELECT COUNT(*) FROM settings WHERE setting_key = :key";
        $stmt = $db->prepare($check);
        $stmt->bindParam(':key', $key);
        $stmt->execute();
        $exists = $stmt->fetchColumn();
        
        if ($exists) {
            $query = "UPDATE settings SET setting_value = :value, updated_by = :user_id, updated_at = NOW() WHERE setting_key = :key";
        } else {
            $query = "INSERT INTO settings (setting_key, setting_value, updated_by) VALUES (:key, :value, :user_id)";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':key', $key);
        $stmt->bindParam(':value', $value);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error updating setting: " . $e->getMessage());
        return false;
    }
}

// ============================================
// URL HELPER FUNCTIONS
// ============================================

/**
 * Generate proper URLs with base path
 * @param string $path The path (e.g., 'admin/dashboard.php')
 * @return string Full URL with base path
 */
function site_url($path = '') {
    static $base = null;
    
    if ($base === null) {
        // Auto-detect base path
        $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = rtrim(str_replace('\\', '/', dirname($script_name)), '/');
        
        // Handle different script locations
        if (strpos($base, '/admin') !== false) {
            $base = dirname($base);
        }
        if (strpos($base, '/user') !== false) {
            $base = dirname($base);
        }
        if (strpos($base, '/api') !== false) {
            $base = dirname($base);
        }
    }
    
    // Clean the path
    $path = ltrim($path, '/');
    
    // Return full URL
    if (empty($base) || $base == '/') {
        return '/' . $path;
    }
    return $base . '/' . $path;
}

/**
 * Generate proper asset URLs
 * @param string $path Asset path relative to assets folder
 * @return string Full asset URL
 */
function asset_url($path = '') {
    return site_url('assets/' . ltrim($path, '/'));
}

/**
 * Redirect to proper URL
 * @param string $path URL path to redirect to
 */
function redirect($path = '') {
    header('Location: ' . site_url($path));
    exit();
}

/**
 * Get current URL
 * @return string Current full URL
 */
function current_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $uri = $_SERVER['REQUEST_URI'];
    return $protocol . $host . $uri;
}

// ============================================
// TIME AND DATE FUNCTIONS - PHP 8.2+ COMPATIBLE
// ============================================

/**
 * Convert timestamp to human-readable time elapsed string
 * @param string|DateTime $datetime Timestamp or DateTime object
 * @param bool $full Whether to show full details
 * @return string Time elapsed (e.g., "2 hours ago", "3 days ago")
 */
function time_elapsed_string($datetime, $full = false) {
    try {
        $now = new DateTime();
        $ago = $datetime instanceof DateTime ? $datetime : new DateTime($datetime);
        $diff = $now->diff($ago);
        
        $parts = [];
        
        // Years
        if ($diff->y > 0) {
            $parts[] = $diff->y . ' year' . ($diff->y > 1 ? 's' : '');
        }
        
        // Months
        if ($diff->m > 0) {
            $parts[] = $diff->m . ' month' . ($diff->m > 1 ? 's' : '');
        }
        
        // Days - Convert to weeks if 7 or more days
        if ($diff->d > 0) {
            if ($diff->d >= 7) {
                $weeks = floor($diff->d / 7);
                $parts[] = $weeks . ' week' . ($weeks > 1 ? 's' : '');
                $remaining_days = $diff->d % 7;
                if ($remaining_days > 0 && $full) {
                    $parts[] = $remaining_days . ' day' . ($remaining_days > 1 ? 's' : '');
                }
            } else {
                $parts[] = $diff->d . ' day' . ($diff->d > 1 ? 's' : '');
            }
        }
        
        // Hours
        if ($diff->h > 0 && ($full || count($parts) === 0)) {
            $parts[] = $diff->h . ' hour' . ($diff->h > 1 ? 's' : '');
        }
        
        // Minutes
        if ($diff->i > 0 && ($full || count($parts) === 0)) {
            $parts[] = $diff->i . ' minute' . ($diff->i > 1 ? 's' : '');
        }
        
        // Seconds (only show if nothing else and less than a minute)
        if ($diff->s > 0 && count($parts) === 0) {
            $parts[] = $diff->s . ' second' . ($diff->s > 1 ? 's' : '');
        }
        
        if (count($parts) === 0) {
            return 'just now';
        }
        
        if (!$full) {
            $parts = array_slice($parts, 0, 1);
        }
        
        return implode(', ', $parts) . ' ago';
        
    } catch (Exception $e) {
        error_log("Error in time_elapsed_string: " . $e->getMessage());
        return 'recently';
    }
}

/**
 * Turkish time elapsed string
 * @param string|DateTime $datetime Timestamp or DateTime object
 * @return string Time elapsed in Turkish
 */
function time_elapsed_string_tr($datetime) {
    try {
        $now = new DateTime();
        $ago = $datetime instanceof DateTime ? $datetime : new DateTime($datetime);
        $diff = $now->diff($ago);
        
        if ($diff->y > 0) return $diff->y . ' yıl önce';
        if ($diff->m > 0) return $diff->m . ' ay önce';
        if ($diff->d > 0) {
            if ($diff->d >= 7) {
                $weeks = floor($diff->d / 7);
                return $weeks . ' hafta önce';
            }
            return $diff->d . ' gün önce';
        }
        if ($diff->h > 0) return $diff->h . ' saat önce';
        if ($diff->i > 0) return $diff->i . ' dakika önce';
        if ($diff->s > 0) return $diff->s . ' saniye önce';
        
        return 'şimdi';
    } catch (Exception $e) {
        error_log("Error in time_elapsed_string_tr: " . $e->getMessage());
        return 'az önce';
    }
}

/**
 * Check if date is today
 * @param string|DateTime $date Date to check
 * @return bool
 */
function is_today($date) {
    try {
        $d = $date instanceof DateTime ? $date : new DateTime($date);
        return $d->format('Y-m-d') === (new DateTime())->format('Y-m-d');
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Check if date is yesterday
 * @param string|DateTime $date Date to check
 * @return bool
 */
function is_yesterday($date) {
    try {
        $d = $date instanceof DateTime ? $date : new DateTime($date);
        return $d->format('Y-m-d') === (new DateTime())->modify('-1 day')->format('Y-m-d');
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get days until a future date
 * @param string|DateTime $date Future date
 * @return int Days until date
 */
function days_until($date) {
    try {
        $now = new DateTime();
        $future = $date instanceof DateTime ? $date : new DateTime($date);
        $diff = $now->diff($future);
        return $diff->days;
    } catch (Exception $e) {
        return 0;
    }
}

// ============================================
// USER FUNCTIONS
// ============================================

/**
 * Get user by ID
 * @param int $user_id User ID
 * @return array|false User data or false
 */
function getUserById($user_id) {
    if (!$user_id) return false;
    
    $db = (new Database())->getConnection();
    
    try {
        $query = "SELECT id, full_name, email, phone, role, status, 
                         email_verified, profile_pic, created_at, last_login, bio
                  FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting user: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if user has permission
 * @param int $user_id User ID
 * @param string $permission Permission to check
 * @return bool
 */
function hasPermission($user_id, $permission) {
    // This is a simplified version - expand based on your needs
    $user = getUserById($user_id);
    if (!$user) return false;
    
    if ($user['role'] === 'admin') return true;
    
    // Add specific permission checks here
    $permissions = [
        'create_transaction' => ['user', 'admin'],
        'view_transactions' => ['user', 'admin'],
        'manage_users' => ['admin'],
        'manage_rates' => ['admin'],
        'reconcile' => ['admin']
    ];
    
    return isset($permissions[$permission]) && 
           in_array($user['role'], $permissions[$permission]);
}

// ============================================
// CSRF PROTECTION
// ============================================

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Regenerate CSRF token
 */
function regenerateCSRFToken() {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ============================================
// PAGINATION
// ============================================

/**
 * Generate pagination HTML
 * @param int $current_page Current page number
 * @param int $total_pages Total number of pages
 * @param string $url URL template (use :page placeholder)
 * @return string Pagination HTML
 */
function paginate($current_page, $total_pages, $url) {
    if ($total_pages <= 1) return '';
    
    $html = '<div class="pagination">';
    
    // Previous button
    if ($current_page > 1) {
        $prev_url = str_replace(':page', $current_page - 1, $url);
        $html .= '<a href="' . $prev_url . '" class="pagination-prev"><i class="fas fa-chevron-left"></i></a>';
    }
    
    // Page numbers
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $page_url = str_replace(':page', $i, $url);
        $active_class = $i == $current_page ? 'active' : '';
        $html .= '<a href="' . $page_url . '" class="pagination-page ' . $active_class . '">' . $i . '</a>';
    }
    
    // Next button
    if ($current_page < $total_pages) {
        $next_url = str_replace(':page', $current_page + 1, $url);
        $html .= '<a href="' . $next_url . '" class="pagination-next"><i class="fas fa-chevron-right"></i></a>';
    }
    
    $html .= '</div>';
    
    return $html;
}

// ============================================
// ERROR HANDLING
// ============================================

/**
 * Log error message
 * @param string $message Error message
 * @param string $level Error level
 */
function logError($message, $level = 'ERROR') {
    $log_file = __DIR__ . '/../logs/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [$level] $message" . PHP_EOL;
    
    // Ensure logs directory exists
    $log_dir = dirname($log_file);
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    error_log($log_entry, 3, $log_file);
}

// ============================================
// INITIALIZATION
// ============================================

// Generate CSRF token on script start
if (session_status() === PHP_SESSION_ACTIVE && !isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>