<?php
/**
 * StockPro - Auth Controller
 */

class AuthController extends Controller {
    
    /**
     * Show login page
     */
    public function login() {
        // If already logged in, redirect to dashboard
        if (isLoggedIn()) {
            redirect(APP_URL . '/dashboard.php');
        }
        
        $this->view('auth/login', ['layout' => 'auth']);
    }
    
    /**
     * Process login
     */
    public function doLogin() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $username = $this->getPost('username');
        $password = $this->getPost('password');
        $remember = $this->getPost('remember');
        
        // Validation
        if (empty($username) || empty($password)) {
            $this->error(__('required_field'));
        }
        
        // Authenticate
        $userModel = new User();
        $result = $userModel->authenticate($username, $password);
        
        if ($result['success']) {
            $user = $result['user'];
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_avatar'] = $user['avatar'];
            $_SESSION['last_activity'] = time();
            
            // Set language from settings if not set
            if (!isset($_SESSION['language'])) {
                $_SESSION['language'] = $this->settings['language'] ?? DEFAULT_LANGUAGE;
            }
            
            // Set currency from settings
            $_SESSION['currency'] = $this->settings['currency'] ?? DEFAULT_CURRENCY;
            
            // Log activity
            $this->log('login', "User {$user['username']} logged in");
            
            // Remember me (optional)
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                // Store token in database (implementation depends on your needs)
                setcookie('remember_token', $token, time() + 30 * 24 * 60 * 60, '/', '', false, true);
            }
            
            $this->success(null, __('login_success'));
        } else {
            $message = $result['message'];
            if ($message === 'account_locked') {
                $this->error('Your account is temporarily locked. Please try again later.');
            } elseif ($message === 'account_inactive') {
                $this->error('Your account is inactive. Please contact administrator.');
            } else {
                $remaining = $result['remaining'] ?? 0;
                $msg = __('login_error');
                if ($remaining > 0) {
                    $msg .= " ({$remaining} attempts remaining)";
                }
                $this->error($msg);
            }
        }
    }
    
    /**
     * Logout
     */
    public function logout() {
        if (isLoggedIn()) {
            $this->log('logout', "User {$_SESSION['user_username']} logged out");
        }
        
        // Clear session
        session_unset();
        session_destroy();
        
        // Clear remember cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
        
        setFlashMessage(__('logout_success'), 'success');
        redirect(APP_URL . '/login.php');
    }
    
    /**
     * Show forgot password page
     */
    public function forgotPassword() {
        $this->view('auth/forgot_password', ['layout' => 'auth']);
    }
    
    /**
     * Process forgot password
     */
    public function doForgotPassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $email = $this->getPost('email');
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error(__('invalid_email'));
        }
        
        $userModel = new User();
        $user = $userModel->getByEmail($email);
        
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token (you need to add reset_token and reset_expires columns to users table)
            // $userModel->update($user['id'], ['reset_token' => $token, 'reset_expires' => $expires]);
            
            // Send email (implementation depends on your email setup)
            // $this->sendResetEmail($user['email'], $token);
            
            $this->success(null, 'Password reset instructions have been sent to your email.');
        } else {
            // Don't reveal if email exists
            $this->success(null, 'Password reset instructions have been sent to your email.');
        }
    }
    
    /**
     * Show profile page
     */
    public function profile() {
        $this->requireAuth();
        
        $userModel = new User();
        $user = $userModel->getById($_SESSION['user_id']);
        
        $this->view('auth/profile', [
            'user' => $user,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Update profile
     */
    public function updateProfile() {
        $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $userId = $_SESSION['user_id'];
        $data = [
            'full_name' => $this->getPost('full_name'),
            'email' => $this->getPost('email'),
            'phone' => $this->getPost('phone')
        ];
        
        // Validation
        if (empty($data['full_name'])) {
            $this->error(__('required_field'));
        }
        
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->error(__('invalid_email'));
        }
        
        $userModel = new User();
        
        // Check if email exists for other users
        if ($userModel->emailExists($data['email'], $userId)) {
            $this->error('Email already exists');
        }
        
        // Handle avatar upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['avatar'], UPLOADS_PATH . '/avatars');
            if ($upload['success']) {
                $data['avatar'] = $upload['filename'];
                $_SESSION['user_avatar'] = $upload['filename'];
            }
        }
        
        if ($userModel->update($userId, $data)) {
            $_SESSION['user_name'] = $data['full_name'];
            $this->log('profile_update', "User updated profile");
            $this->success(null, 'Profile updated successfully');
        } else {
            $this->error('Failed to update profile');
        }
    }
    
    /**
     * Change password
     */
    public function changePassword() {
        $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $userId = $_SESSION['user_id'];
        $currentPassword = $this->getPost('current_password');
        $newPassword = $this->getPost('new_password');
        $confirmPassword = $this->getPost('confirm_password');
        
        // Validation
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $this->error(__('required_field'));
        }
        
        if ($newPassword !== $confirmPassword) {
            $this->error(__('password_mismatch'));
        }
        
        if (strlen($newPassword) < 6) {
            $this->error(__('min_length', ['min' => 6]));
        }
        
        $userModel = new User();
        
        // Verify current password
        if (!$userModel->verifyPassword($userId, $currentPassword)) {
            $this->error('Current password is incorrect');
        }
        
        // Update password
        if ($userModel->updatePassword($userId, $newPassword)) {
            $this->log('password_change', "User changed password");
            $this->success(null, __('password_changed'));
        } else {
            $this->error('Failed to change password');
        }
    }
}
