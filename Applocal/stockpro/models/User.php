<?php
/**
 * StockPro - User Model
 */

class User extends Model {
    protected $table = 'users';
    protected $fillable = [
        'username', 'email', 'password', 'full_name', 'phone', 
        'avatar', 'role', 'status', 'last_login', 'login_attempts', 'lockout_until'
    ];
    
    /**
     * Authenticate user
     */
    public function authenticate($username, $password) {
        // Check for lockout
        $user = $this->getByUsername($username);
        
        if ($user) {
            if ($user['lockout_until'] && strtotime($user['lockout_until']) > time()) {
                return ['success' => false, 'message' => 'account_locked'];
            }
            
            if (!$user['status']) {
                return ['success' => false, 'message' => 'account_inactive'];
            }
            
            if (password_verify($password, $user['password'])) {
                // Reset login attempts
                $this->update($user['id'], [
                    'login_attempts' => 0,
                    'lockout_until' => null,
                    'last_login' => date('Y-m-d H:i:s')
                ]);
                
                return ['success' => true, 'user' => $user];
            } else {
                // Increment login attempts
                $attempts = $user['login_attempts'] + 1;
                $updateData = ['login_attempts' => $attempts];
                
                if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                    $updateData['lockout_until'] = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_TIME);
                }
                
                $this->update($user['id'], $updateData);
                
                $remaining = MAX_LOGIN_ATTEMPTS - $attempts;
                return ['success' => false, 'message' => 'invalid_credentials', 'remaining' => max(0, $remaining)];
            }
        }
        
        return ['success' => false, 'message' => 'invalid_credentials'];
    }
    
    /**
     * Get user by username
     */
    public function getByUsername($username) {
        $this->db->query("SELECT * FROM {$this->table} WHERE username = :username LIMIT 1");
        $this->db->bind(':username', $username);
        return $this->db->single();
    }
    
    /**
     * Get user by email
     */
    public function getByEmail($email) {
        $this->db->query("SELECT * FROM {$this->table} WHERE email = :email LIMIT 1");
        $this->db->bind(':email', $email);
        return $this->db->single();
    }
    
    /**
     * Create new user with hashed password
     */
    public function create($data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        return $this->insert($data);
    }
    
    /**
     * Update user password
     */
    public function updatePassword($id, $newPassword) {
        return $this->update($id, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }
    
    /**
     * Verify current password
     */
    public function verifyPassword($id, $password) {
        $user = $this->getById($id);
        if ($user) {
            return password_verify($password, $user['password']);
        }
        return false;
    }
    
    /**
     * Get users by role
     */
    public function getByRole($role) {
        return $this->getWhere(['role' => $role]);
    }
    
    /**
     * Get active users
     */
    public function getActive() {
        return $this->getWhere(['status' => 1]);
    }
    
    /**
     * Check if username exists
     */
    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE username = :username";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $this->db->query($sql);
        $this->db->bind(':username', $username);
        
        if ($excludeId) {
            $this->db->bind(':exclude_id', $excludeId);
        }
        
        $result = $this->db->single();
        return $result['count'] > 0;
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = :email";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $this->db->query($sql);
        $this->db->bind(':email', $email);
        
        if ($excludeId) {
            $this->db->bind(':exclude_id', $excludeId);
        }
        
        $result = $this->db->single();
        return $result['count'] > 0;
    }
    
    /**
     * Get user statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total users
        $stats['total'] = $this->count();
        
        // By role
        $this->db->query("SELECT role, COUNT(*) as count FROM {$this->table} GROUP BY role");
        $roleStats = $this->db->resultSet();
        foreach ($roleStats as $stat) {
            $stats['by_role'][$stat['role']] = $stat['count'];
        }
        
        // Active/Inactive
        $stats['active'] = $this->count(['status' => 1]);
        $stats['inactive'] = $this->count(['status' => 0]);
        
        return $stats;
    }
    
    /**
     * Search users
     */
    public function search($keyword, $role = null) {
        $sql = "SELECT * FROM {$this->table} WHERE 
                (username LIKE :keyword OR email LIKE :keyword OR full_name LIKE :keyword OR phone LIKE :keyword)";
        
        if ($role) {
            $sql .= " AND role = :role";
        }
        
        $sql .= " ORDER BY full_name ASC";
        
        $this->db->query($sql);
        $this->db->bind(':keyword', "%{$keyword}%");
        
        if ($role) {
            $this->db->bind(':role', $role);
        }
        
        return $this->db->resultSet();
    }
}
