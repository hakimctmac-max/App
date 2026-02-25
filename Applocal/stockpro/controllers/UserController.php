<?php
/**
 * StockPro - User Controller
 */

class UserController extends Controller {
    
    /**
     * List users
     */
    public function index() {
        $this->requireRole('admin');
        
        $userModel = new User();
        $users = $userModel->getAll();
        
        $this->view('users/index', [
            'users' => $users,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Show create form
     */
    public function create() {
        $this->requireRole('admin');
        
        $this->view('users/create', ['layout' => 'main']);
    }
    
    /**
     * Store user
     */
    public function store() {
        $this->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'username' => $this->getPost('username'),
            'email' => $this->getPost('email'),
            'password' => $this->getPost('password'),
            'full_name' => $this->getPost('full_name'),
            'phone' => $this->getPost('phone'),
            'role' => $this->getPost('role', 'seller'),
            'status' => $this->getPost('status', 1)
        ];
        
        // Validation
        if (empty($data['username']) || empty($data['email']) || empty($data['password']) || empty($data['full_name'])) {
            $this->error(__('required_field'));
        }
        
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->error(__('invalid_email'));
        }
        
        if (strlen($data['password']) < 6) {
            $this->error(__('min_length', ['min' => 6]));
        }
        
        $userModel = new User();
        
        // Check username uniqueness
        if ($userModel->usernameExists($data['username'])) {
            $this->error('Username already exists');
        }
        
        // Check email uniqueness
        if ($userModel->emailExists($data['email'])) {
            $this->error('Email already exists');
        }
        
        // Handle avatar upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['avatar'], UPLOADS_PATH . '/avatars');
            if ($upload['success']) {
                $data['avatar'] = $upload['filename'];
            }
        }
        
        $userId = $userModel->create($data);
        
        if ($userId) {
            $this->log('user_create', "Created user: {$data['username']}");
            setFlashMessage(__('user_added'), 'success');
            $this->success(['id' => $userId]);
        } else {
            $this->error('Failed to create user');
        }
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $this->requireRole('admin');
        
        $userModel = new User();
        $user = $userModel->getById($id);
        
        if (!$user) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/users.php');
        }
        
        $this->view('users/edit', [
            'user' => $user,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Update user
     */
    public function update($id) {
        $this->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $userModel = new User();
        $user = $userModel->getById($id);
        
        if (!$user) {
            $this->error(__('not_found'));
        }
        
        // Prevent changing own role
        if ($id == $_SESSION['user_id'] && $this->getPost('role') !== $user['role']) {
            $this->error('Cannot change your own role');
        }
        
        $data = [
            'username' => $this->getPost('username'),
            'email' => $this->getPost('email'),
            'full_name' => $this->getPost('full_name'),
            'phone' => $this->getPost('phone'),
            'role' => $this->getPost('role'),
            'status' => $this->getPost('status', 1)
        ];
        
        // Validation
        if (empty($data['username']) || empty($data['email']) || empty($data['full_name'])) {
            $this->error(__('required_field'));
        }
        
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->error(__('invalid_email'));
        }
        
        // Check username uniqueness
        if ($data['username'] !== $user['username'] && $userModel->usernameExists($data['username'], $id)) {
            $this->error('Username already exists');
        }
        
        // Check email uniqueness
        if ($data['email'] !== $user['email'] && $userModel->emailExists($data['email'], $id)) {
            $this->error('Email already exists');
        }
        
        // Update password if provided
        $password = $this->getPost('password');
        if (!empty($password)) {
            if (strlen($password) < 6) {
                $this->error(__('min_length', ['min' => 6]));
            }
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        
        // Handle avatar upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['avatar'], UPLOADS_PATH . '/avatars');
            if ($upload['success']) {
                // Delete old avatar
                if ($user['avatar'] && file_exists(UPLOADS_PATH . '/avatars/' . $user['avatar'])) {
                    unlink(UPLOADS_PATH . '/avatars/' . $user['avatar']);
                }
                $data['avatar'] = $upload['filename'];
            }
        }
        
        if ($userModel->update($id, $data)) {
            $this->log('user_update', "Updated user: {$data['username']}");
            setFlashMessage(__('user_updated'), 'success');
            $this->success();
        } else {
            $this->error('Failed to update user');
        }
    }
    
    /**
     * Delete user
     */
    public function delete($id) {
        $this->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        // Prevent self-deletion
        if ($id == $_SESSION['user_id']) {
            $this->error('Cannot delete your own account');
        }
        
        $userModel = new User();
        $user = $userModel->getById($id);
        
        if (!$user) {
            $this->error(__('not_found'));
        }
        
        // Soft delete
        if ($userModel->update($id, ['status' => 0])) {
            $this->log('user_delete', "Deleted user: {$user['username']}");
            setFlashMessage(__('user_deleted'), 'success');
            $this->success();
        } else {
            $this->error('Failed to delete user');
        }
    }
    
    /**
     * View user
     */
    public function view($id) {
        $this->requireRole('admin');
        
        $userModel = new User();
        $user = $userModel->getById($id);
        
        if (!$user) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/users.php');
        }
        
        // Get user's sales if seller
        $sales = [];
        if ($user['role'] === 'seller') {
            $saleModel = new Sale();
            $sales = $saleModel->getByUser($id);
        }
        
        // Get activity log
        $logModel = new Log();
        $activities = $logModel->getByUser($id, 20);
        
        $this->view('users/view', [
            'user' => $user,
            'sales' => $sales,
            'activities' => $activities,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Toggle user status
     */
    public function toggleStatus($id) {
        $this->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        // Prevent self-lockout
        if ($id == $_SESSION['user_id']) {
            $this->error('Cannot change your own status');
        }
        
        $userModel = new User();
        $user = $userModel->getById($id);
        
        if (!$user) {
            $this->error(__('not_found'));
        }
        
        $newStatus = $user['status'] ? 0 : 1;
        
        if ($userModel->update($id, ['status' => $newStatus])) {
            $statusText = $newStatus ? 'activated' : 'deactivated';
            $this->log('user_status', "{$statusText} user: {$user['username']}");
            setFlashMessage("User {$statusText} successfully", 'success');
            $this->success();
        } else {
            $this->error('Failed to update user status');
        }
    }
}
