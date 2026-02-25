<?php
/**
 * StockPro - Base Controller Class
 */

abstract class Controller {
    protected $db;
    protected $language;
    protected $settings;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->db = Database::getInstance();
        $this->language = Language::getInstance();
        
        // Load settings
        $settingModel = new Setting();
        $this->settings = $settingModel->getAllSettings();
        
        // Check session timeout
        $this->checkSessionTimeout();
    }
    
    /**
     * Check session timeout
     */
    protected function checkSessionTimeout() {
        if (isset($_SESSION['last_activity'])) {
            $inactive = time() - $_SESSION['last_activity'];
            if ($inactive > SESSION_TIMEOUT) {
                session_unset();
                session_destroy();
                setFlashMessage(__('session_expired'), 'error');
                redirect(APP_URL . '/login.php');
            }
        }
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Require authentication
     */
    protected function requireAuth() {
        if (!isLoggedIn()) {
            setFlashMessage(__('unauthorized'), 'error');
            redirect(APP_URL . '/login.php');
        }
    }
    
    /**
     * Require specific role
     */
    protected function requireRole($role) {
        $this->requireAuth();
        
        if (!hasRole($role)) {
            setFlashMessage(__('access_denied'), 'error');
            redirect(APP_URL . '/dashboard.php');
        }
    }
    
    /**
     * Require permission
     */
    protected function requirePermission($permission) {
        $this->requireAuth();
        
        if (!hasPermission($permission)) {
            setFlashMessage(__('access_denied'), 'error');
            redirect(APP_URL . '/dashboard.php');
        }
    }
    
    /**
     * Render view
     */
    protected function view($view, $data = []) {
        // Extract data to variables
        extract($data);
        
        // Get view path
        $viewFile = BASE_PATH . '/views/' . $view . '.php';
        
        if (!file_exists($viewFile)) {
            throw new Exception("View not found: {$view}");
        }
        
        // Start output buffering
        ob_start();
        
        // Include view
        include $viewFile;
        
        // Get content
        $content = ob_get_clean();
        
        // If layout is specified, include it
        if (isset($layout) && $layout !== false) {
            $layoutFile = BASE_PATH . '/views/layouts/' . $layout . '.php';
            if (file_exists($layoutFile)) {
                include $layoutFile;
            } else {
                echo $content;
            }
        } else {
            echo $content;
        }
    }
    
    /**
     * Render partial view
     */
    protected function partial($partial, $data = []) {
        extract($data);
        
        $partialFile = BASE_PATH . '/views/partials/' . $partial . '.php';
        
        if (file_exists($partialFile)) {
            include $partialFile;
        }
    }
    
    /**
     * Return JSON response
     */
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    /**
     * Return error response
     */
    protected function error($message, $statusCode = 400) {
        return $this->json(['success' => false, 'message' => $message], $statusCode);
    }
    
    /**
     * Return success response
     */
    protected function success($data = null, $message = null) {
        $response = ['success' => true];
        if ($message) {
            $response['message'] = $message;
        }
        if ($data) {
            $response['data'] = $data;
        }
        return $this->json($response);
    }
    
    /**
     * Validate CSRF token
     */
    protected function validateCSRF() {
        $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        
        if (!validateCSRFToken($token)) {
            $this->error('Invalid CSRF token', 403);
        }
    }
    
    /**
     * Get POST data
     */
    protected function getPost($key = null, $default = null) {
        if ($key === null) {
            return $_POST;
        }
        return isset($_POST[$key]) ? sanitize($_POST[$key]) : $default;
    }
    
    /**
     * Get GET data
     */
    protected function getGet($key = null, $default = null) {
        if ($key === null) {
            return $_GET;
        }
        return isset($_GET[$key]) ? sanitize($_GET[$key]) : $default;
    }
    
    /**
     * Redirect
     */
    protected function redirect($url) {
        redirect($url);
    }
    
    /**
     * Log activity
     */
    protected function log($action, $details = null) {
        logActivity($action, $details);
    }
}
