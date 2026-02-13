<?php
/**
 * Validation.php - Complete Form Validation Library
 * 
 * This file contains all validation functions for the Exchange System
 * Includes: Input validation, CSRF protection, file validation, password strength, etc.
 */

// ============================================
// MAIN VALIDATOR CLASS
// ============================================

class Validator {
    
    /**
     * Validate form data against rules
     * @param array $data Form data to validate
     * @param array $rules Validation rules
     * @return array ['valid' => bool, 'errors' => array]
     */
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $field_rules) {
            $value = $data[$field] ?? null;
            $rules_array = explode('|', $field_rules);
            
            foreach ($rules_array as $rule) {
                // Check if rule has parameters (e.g., min:6, max:255)
                $params = [];
                if (strpos($rule, ':') !== false) {
                    list($rule, $param) = explode(':', $rule);
                    $params = explode(',', $param);
                }
                
                $method = 'validate' . str_replace(' ', '', ucwords(str_replace('_', ' ', $rule)));
                
                if (method_exists(__CLASS__, $method)) {
                    $result = self::$method($value, $params, $field);
                    if ($result !== true) {
                        $errors[$field][] = $result;
                    }
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    // ============================================
    // VALIDATION RULES
    // ============================================
    
    /**
     * Field is required
     */
    public static function validateRequired($value, $params = [], $field = '') {
        if (is_null($value) || $value === '' || $value === []) {
            return ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
        return true;
    }
    
    /**
     * Field must be a valid email
     */
    public static function validateEmail($value, $params = [], $field = '') {
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return 'Please enter a valid email address';
        }
        return true;
    }
    
    /**
     * Field must be at least minimum length
     */
    public static function validateMin($value, $params = [], $field = '') {
        $min = $params[0] ?? 0;
        if (strlen($value) < $min) {
            return ucfirst(str_replace('_', ' ', $field)) . " must be at least $min characters";
        }
        return true;
    }
    
    /**
     * Field must be at most maximum length
     */
    public static function validateMax($value, $params = [], $field = '') {
        $max = $params[0] ?? 255;
        if (strlen($value) > $max) {
            return ucfirst(str_replace('_', ' ', $field)) . " must not exceed $max characters";
        }
        return true;
    }
    
    /**
     * Field must match another field
     */
    public static function validateMatch($value, $params = [], $field = '') {
        $match_field = $params[0] ?? '';
        if (isset($_POST[$match_field]) && $value !== $_POST[$match_field]) {
            return ucfirst(str_replace('_', ' ', $field)) . ' does not match ' . str_replace('_', ' ', $match_field);
        }
        return true;
    }
    
    /**
     * Field must be unique in database
     */
    public static function validateUnique($value, $params = [], $field = '') {
        $table = $params[0] ?? '';
        $column = $params[1] ?? $field;
        $ignore_id = $params[2] ?? null;
        
        if (empty($table) || empty($value)) return true;
        
        $db = (new Database())->getConnection();
        
        try {
            $query = "SELECT COUNT(*) FROM $table WHERE $column = :value";
            if ($ignore_id) {
                $query .= " AND id != :ignore_id";
            }
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':value', $value);
            if ($ignore_id) {
                $stmt->bindParam(':ignore_id', $ignore_id);
            }
            $stmt->execute();
            
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                return ucfirst(str_replace('_', ' ', $field)) . ' already exists';
            }
        } catch (PDOException $e) {
            error_log("Unique validation error: " . $e->getMessage());
        }
        
        return true;
    }
    
    /**
     * Field must be numeric
     */
    public static function validateNumeric($value, $params = [], $field = '') {
        if (!empty($value) && !is_numeric($value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be a number';
        }
        return true;
    }
    
    /**
     * Field must be integer
     */
    public static function validateInteger($value, $params = [], $field = '') {
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_INT)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be an integer';
        }
        return true;
    }
    
    /**
     * Field must be decimal/float
     */
    public static function validateDecimal($value, $params = [], $field = '') {
        if (!empty($value) && !is_numeric($value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be a decimal number';
        }
        return true;
    }
    
    /**
     * Field must be between min and max
     */
    public static function validateBetween($value, $params = [], $field = '') {
        $min = $params[0] ?? 0;
        $max = $params[1] ?? PHP_INT_MAX;
        
        if (is_numeric($value)) {
            if ($value < $min || $value > $max) {
                return ucfirst(str_replace('_', ' ', $field)) . " must be between $min and $max";
            }
        } else {
            $len = strlen($value);
            if ($len < $min || $len > $max) {
                return ucfirst(str_replace('_', ' ', $field)) . " must be between $min and $max characters";
            }
        }
        
        return true;
    }
    
    /**
     * Field must be a valid phone number
     */
    public static function validatePhone($value, $params = [], $field = '') {
        if (!empty($value)) {
            // Remove all non-numeric characters
            $phone = preg_replace('/[^0-9]/', '', $value);
            if (strlen($phone) < 10 || strlen($phone) > 15) {
                return 'Please enter a valid phone number';
            }
        }
        return true;
    }
    
    /**
     * Field must be a valid URL
     */
    public static function validateUrl($value, $params = [], $field = '') {
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
            return 'Please enter a valid URL';
        }
        return true;
    }
    
    /**
     * Field must be a valid date
     */
    public static function validateDate($value, $params = [], $field = '') {
        $format = $params[0] ?? 'Y-m-d';
        if (!empty($value)) {
            $d = DateTime::createFromFormat($format, $value);
            if (!$d || $d->format($format) !== $value) {
                return 'Please enter a valid date';
            }
        }
        return true;
    }
    
    /**
     * Field must be in the future
     */
    public static function validateFuture($value, $params = [], $field = '') {
        if (!empty($value)) {
            $date = new DateTime($value);
            $now = new DateTime();
            if ($date <= $now) {
                return ucfirst(str_replace('_', ' ', $field)) . ' must be in the future';
            }
        }
        return true;
    }
    
    /**
     * Field must be in the past
     */
    public static function validatePast($value, $params = [], $field = '') {
        if (!empty($value)) {
            $date = new DateTime($value);
            $now = new DateTime();
            if ($date >= $now) {
                return ucfirst(str_replace('_', ' ', $field)) . ' must be in the past';
            }
        }
        return true;
    }
    
    /**
     * Field must be boolean
     */
    public static function validateBoolean($value, $params = [], $field = '') {
        if (!is_null($value) && $value !== '' && !in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be true or false';
        }
        return true;
    }
    
    /**
     * Field must be alpha (letters only)
     */
    public static function validateAlpha($value, $params = [], $field = '') {
        if (!empty($value) && !preg_match('/^[a-zA-Z\s]+$/', $value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' may only contain letters';
        }
        return true;
    }
    
    /**
     * Field must be alpha-numeric
     */
    public static function validateAlphanumeric($value, $params = [], $field = '') {
        if (!empty($value) && !preg_match('/^[a-zA-Z0-9\s]+$/', $value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' may only contain letters and numbers';
        }
        return true;
    }
    
    /**
     * Field must be a valid IBAN
     */
    public static function validateIban($value, $params = [], $field = '') {
        if (!empty($value)) {
            $iban = strtoupper(str_replace(' ', '', $value));
            if (!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{1,30}$/', $iban)) {
                return 'Please enter a valid IBAN';
            }
        }
        return true;
    }
    
    /**
     * Field must be a valid SWIFT/BIC code
     */
    public static function validateSwift($value, $params = [], $field = '') {
        if (!empty($value)) {
            if (!preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', strtoupper($value))) {
                return 'Please enter a valid SWIFT/BIC code';
            }
        }
        return true;
    }
    
    /**
     * Field must be a valid amount (positive decimal)
     */
    public static function validateAmount($value, $params = [], $field = '') {
        if (!empty($value)) {
            if (!is_numeric($value) || $value <= 0) {
                return 'Please enter a valid amount greater than 0';
            }
        }
        return true;
    }
}

// ============================================
// FORM VALIDATION FUNCTIONS
// ============================================

/**
 * Validate transaction form
 */
function validateTransactionForm($data) {
    $rules = [
        'sender_name' => 'required|min:2|max:100|alpha',
        'bank_name' => 'required|min:2|max:50',
        'account_number' => 'required|min:5|max:50',
        'amount_sek' => 'required|numeric|amount|between:1,100000'
    ];
    
    return Validator::validate($data, $rules);
}

/**
 * Validate user registration form
 */
function validateRegistrationForm($data) {
    $rules = [
        'full_name' => 'required|min:2|max:100|alpha',
        'email' => 'required|email|unique:users,email',
        'phone' => 'required|phone',
        'password' => 'required|min:8|max:50',
        'confirm_password' => 'required|match:password'
    ];
    
    return Validator::validate($data, $rules);
}

/**
 * Validate profile update form
 */
function validateProfileForm($data, $user_id = null) {
    $rules = [
        'full_name' => 'required|min:2|max:100|alpha',
        'email' => 'required|email' . ($user_id ? "|unique:users,email,$user_id" : ''),
        'phone' => 'required|phone'
    ];
    
    return Validator::validate($data, $rules);
}

/**
 * Validate password change form
 */
function validatePasswordForm($data) {
    $rules = [
        'current_password' => 'required',
        'new_password' => 'required|min:8|max:50',
        'confirm_password' => 'required|match:new_password'
    ];
    
    return Validator::validate($data, $rules);
}

/**
 * Validate exchange rate form
 */
function validateRateForm($data) {
    $rules = [
        'rate' => 'required|numeric|amount|between:0.0001,9999.9999',
        'from_currency' => 'required|min:3|max:3|alpha',
        'to_currency' => 'required|min:3|max:3|alpha'
    ];
    
    return Validator::validate($data, $rules);
}

/**
 * Validate bank account form
 */
function validateBankAccountForm($data) {
    $rules = [
        'account_name' => 'required|min:2|max:100',
        'bank_name' => 'required|min:2|max:50',
        'account_number' => 'required|min:5|max:50',
        'iban' => 'iban',
        'swift' => 'swift'
    ];
    
    return Validator::validate($data, $rules);
}

// ============================================
// PASSWORD STRENGTH VALIDATION
// ============================================

/**
 * Check password strength
 * @param string $password Password to check
 * @return array Strength score and feedback
 */
function checkPasswordStrength($password) {
    $score = 0;
    $feedback = [];
    
    // Length check
    if (strlen($password) >= 8) {
        $score += 25;
    } else {
        $feedback[] = 'Use at least 8 characters';
    }
    
    // Uppercase check
    if (preg_match('/[A-Z]/', $password)) {
        $score += 25;
    } else {
        $feedback[] = 'Add uppercase letters';
    }
    
    // Lowercase check
    if (preg_match('/[a-z]/', $password)) {
        $score += 25;
    } else {
        $feedback[] = 'Add lowercase letters';
    }
    
    // Numbers check
    if (preg_match('/[0-9]/', $password)) {
        $score += 25;
    } else {
        $feedback[] = 'Add numbers';
    }
    
    // Special characters (bonus)
    if (preg_match('/[^a-zA-Z0-9]/', $password)) {
        $score = min(100, $score + 20);
    }
    
    // No sequential/repetitive characters
    if (!preg_match('/(.)\1{2,}/', $password)) {
        $score = min(100, $score + 10);
    }
    
    // Determine strength level
    if ($score >= 80) {
        $strength = 'Strong';
        $class = 'strong';
    } elseif ($score >= 60) {
        $strength = 'Good';
        $class = 'good';
    } elseif ($score >= 40) {
        $strength = 'Fair';
        $class = 'fair';
    } elseif ($score >= 20) {
        $strength = 'Weak';
        $class = 'weak';
    } else {
        $strength = 'Very Weak';
        $class = 'very-weak';
    }
    
    return [
        'score' => $score,
        'strength' => $strength,
        'class' => $class,
        'feedback' => $feedback
    ];
}

/**
 * Generate password strength HTML meter
 */
function passwordStrengthMeter($password = '') {
    $strength = checkPasswordStrength($password);
    
    $html = '<div class="password-strength">';
    $html .= '<div class="strength-meter">';
    $html .= '<div class="strength-bar" style="width: ' . $strength['score'] . '%"></div>';
    $html .= '</div>';
    $html .= '<span class="strength-text strength-' . $strength['class'] . '">' . $strength['strength'] . '</span>';
    $html .= '</div>';
    
    if (!empty($strength['feedback'])) {
        $html .= '<ul class="strength-feedback">';
        foreach ($strength['feedback'] as $tip) {
            $html .= '<li><i class="fas fa-exclamation-circle"></i> ' . $tip . '</li>';
        }
        $html .= '</ul>';
    }
    
    return $html;
}

// ============================================
// FILE VALIDATION
// ============================================

/**
 * Validate uploaded file
 * @param array $file $_FILES array element
 * @param array $options Validation options
 * @return array Validation result
 */
function validateFile($file, $options = []) {
    $defaults = [
        'max_size' => 5 * 1024 * 1024, // 5MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'pdf', 'csv'],
        'allowed_mimes' => ['image/jpeg', 'image/png', 'application/pdf', 'text/csv'],
        'min_width' => null,
        'min_height' => null,
        'max_width' => null,
        'max_height' => null
    ];
    
    $options = array_merge($defaults, $options);
    $errors = [];
    
    // Check if file was uploaded
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['valid' => true, 'errors' => []]; // No file is valid (optional field)
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
        ];
        
        $errors[] = $upload_errors[$file['error']] ?? 'Unknown upload error';
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Check file size
    if ($file['size'] > $options['max_size']) {
        $max_mb = round($options['max_size'] / 1024 / 1024, 2);
        $errors[] = "File size must be less than {$max_mb}MB";
    }
    
    // Check file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $options['allowed_types'])) {
        $errors[] = 'File type not allowed. Allowed: ' . implode(', ', $options['allowed_types']);
    }
    
    // Check MIME type
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime, $options['allowed_mimes'])) {
            $errors[] = 'Invalid file content';
        }
    }
    
    // Check image dimensions
    if (strpos($mime, 'image/') === 0) {
        $dimensions = getimagesize($file['tmp_name']);
        if ($dimensions) {
            $width = $dimensions[0];
            $height = $dimensions[1];
            
            if ($options['min_width'] && $width < $options['min_width']) {
                $errors[] = "Minimum width is {$options['min_width']}px";
            }
            if ($options['max_width'] && $width > $options['max_width']) {
                $errors[] = "Maximum width is {$options['max_width']}px";
            }
            if ($options['min_height'] && $height < $options['min_height']) {
                $errors[] = "Minimum height is {$options['min_height']}px";
            }
            if ($options['max_height'] && $height > $options['max_height']) {
                $errors[] = "Maximum height is {$options['max_height']}px";
            }
        }
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

// ============================================
// CSRF PROTECTION
// ============================================

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
        return false;
    }
    
    // Token expires after 2 hours
    if (time() - $_SESSION['csrf_token_time'] > 7200) {
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token field HTML
 */
function csrfField() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

// ============================================
// SANITIZATION
// ============================================

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    
    return $data;
}

/**
 * Sanitize email
 */
function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

/**
 * Sanitize phone number
 */
function sanitizePhone($phone) {
    // Remove all non-numeric characters except +
    return preg_replace('/[^0-9+]/', '', $phone);
}

/**
 * Sanitize amount
 */
function sanitizeAmount($amount) {
    // Remove thousand separators, convert comma to dot
    $amount = str_replace(',', '.', preg_replace('/[^\d,.-]/', '', $amount));
    return floatval($amount);
}

// ============================================
// INITIALIZATION
// ============================================

// Generate CSRF token if not exists
if (session_status() === PHP_SESSION_ACTIVE && !isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
}

?>