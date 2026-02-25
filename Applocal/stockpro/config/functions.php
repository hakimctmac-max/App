<?php
/**
 * StockPro - Helper Functions
 */

// Prevent direct access
if (!defined('STOCKPRO')) {
    die('Direct access not permitted');
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Sanitize input data
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Clean output for display
 */
function clean($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check user role
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Check if user has permission
 */
function hasPermission($permission) {
    if (!isLoggedIn()) return false;
    
    $role = $_SESSION['user_role'];
    
    $permissions = [
        'admin' => ['*'],
        'manager' => [
            'dashboard', 'products', 'suppliers', 'customers', 
            'pos', 'purchases', 'reports', 'view_profit'
        ],
        'seller' => [
            'pos', 'view_own_sales', 'print_receipt'
        ]
    ];
    
    if ($role === 'admin') return true;
    if (!isset($permissions[$role])) return false;
    
    return in_array($permission, $permissions[$role]) || in_array('*', $permissions[$role]);
}

/**
 * Format currency
 */
function formatCurrency($amount, $currency = null) {
    if ($currency === null) {
        $currency = isset($_SESSION['currency']) ? $_SESSION['currency'] : DEFAULT_CURRENCY;
    }
    return number_format($amount, 2) . ' ' . $currency;
}

/**
 * Format date
 */
function formatDate($date, $format = null) {
    if ($format === null) {
        $format = DATE_FORMAT;
    }
    return date($format, strtotime($date));
}

/**
 * Generate unique SKU
 */
function generateSKU($categoryId = null) {
    $prefix = 'PRD';
    if ($categoryId) {
        $prefix .= str_pad($categoryId, 3, '0', STR_PAD_LEFT);
    }
    $timestamp = microtime(true) * 10000;
    $random = mt_rand(1000, 9999);
    return $prefix . $timestamp . $random;
}

/**
 * Generate barcode
 */
function generateBarcode() {
    return '8' . str_pad(mt_rand(0, 999999999999), 12, '0', STR_PAD_LEFT);
}

/**
 * Upload file
 */
function uploadFile($file, $destination, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    $fileName = $file['name'];
    $fileTmp = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];
    
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    if (!in_array($fileExt, $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    if ($fileError !== 0) {
        return ['success' => false, 'message' => 'Error uploading file'];
    }
    
    if ($fileSize > 5242880) { // 5MB limit
        return ['success' => false, 'message' => 'File too large (max 5MB)'];
    }
    
    $newFileName = uniqid() . '_' . time() . '.' . $fileExt;
    $uploadPath = $destination . '/' . $newFileName;
    
    if (!file_exists($destination)) {
        mkdir($destination, 0755, true);
    }
    
    if (move_uploaded_file($fileTmp, $uploadPath)) {
        return ['success' => true, 'filename' => $newFileName];
    }
    
    return ['success' => false, 'message' => 'Failed to move uploaded file'];
}

/**
 * Log activity
 */
function logActivity($action, $details = null) {
    $logModel = new Log();
    return $logModel->add([
        'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
        'action' => $action,
        'details' => $details,
        'ip_address' => $_SERVER['REMOTE_ADDR'],
        'user_agent' => $_SERVER['HTTP_USER_AGENT']
    ]);
}

/**
 * Display flash message
 */
function flashMessage($type = null) {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        
        if ($type && $message['type'] !== $type) {
            return '';
        }
        
        $alertClass = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info'
        ][$message['type']] ?? 'alert-info';
        
        return '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">' .
               clean($message['text']) .
               '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    return '';
}

/**
 * Set flash message
 */
function setFlashMessage($text, $type = 'info') {
    $_SESSION['flash_message'] = ['text' => $text, 'type' => $type];
}

/**
 * Pagination
 */
function pagination($total, $perPage, $currentPage, $url) {
    $totalPages = ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous
    $prevClass = $currentPage <= 1 ? 'disabled' : '';
    $html .= '<li class="page-item ' . $prevClass . '">';
    $html .= '<a class="page-link" href="' . $url . '?page=' . ($currentPage - 1) . '">«</a></li>';
    
    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $currentPage ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '">';
        $html .= '<a class="page-link" href="' . $url . '?page=' . $i . '">' . $i . '</a></li>';
    }
    
    // Next
    $nextClass = $currentPage >= $totalPages ? 'disabled' : '';
    $html .= '<li class="page-item ' . $nextClass . '">';
    $html .= '<a class="page-link" href="' . $url . '?page=' . ($currentPage + 1) . '">»</a></li>';
    
    $html .= '</ul></nav>';
    
    return $html;
}

/**
 * Generate random string
 */
function randomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Create slug from string
 */
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return $text;
}

/**
 * Calculate tax
 */
function calculateTax($amount, $taxRate) {
    return ($amount * $taxRate) / 100;
}

/**
 * Calculate discount
 */
function calculateDiscount($amount, $discount, $type = 'fixed') {
    if ($type === 'percentage') {
        return ($amount * $discount) / 100;
    }
    return $discount;
}

/**
 * Get client IP address
 */
function getClientIP() {
    $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            return $_SERVER[$key];
        }
    }
    return 'Unknown';
}
