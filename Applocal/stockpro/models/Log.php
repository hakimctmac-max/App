<?php
/**
 * StockPro - Activity Log Model
 */

class Log extends Model {
    protected $table = 'activity_logs';
    protected $fillable = [
        'user_id', 'action', 'details', 'ip_address', 'user_agent'
    ];
    protected $timestamps = false;
    
    /**
     * Get logs with user info
     */
    public function getWithUser($limit = null) {
        $sql = "
            SELECT l.*, u.full_name as user_name, u.username
            FROM {$this->table} l
            LEFT JOIN users u ON l.user_id = u.id
            ORDER BY l.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        $this->db->query($sql);
        return $this->db->resultSet();
    }
    
    /**
     * Get logs by user
     */
    public function getByUser($userId, $limit = null) {
        $sql = "
            SELECT l.*, u.full_name as user_name
            FROM {$this->table} l
            JOIN users u ON l.user_id = u.id
            WHERE l.user_id = :user_id
            ORDER BY l.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        $this->db->query($sql);
        $this->db->bind(':user_id', $userId);
        return $this->db->resultSet();
    }
    
    /**
     * Get logs by action
     */
    public function getByAction($action, $limit = null) {
        $sql = "
            SELECT l.*, u.full_name as user_name
            FROM {$this->table} l
            LEFT JOIN users u ON l.user_id = u.id
            WHERE l.action = :action
            ORDER BY l.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        $this->db->query($sql);
        $this->db->bind(':action', $action);
        return $this->db->resultSet();
    }
    
    /**
     * Get logs by date range
     */
    public function getByDateRange($fromDate, $toDate) {
        $this->db->query("
            SELECT l.*, u.full_name as user_name
            FROM {$this->table} l
            LEFT JOIN users u ON l.user_id = u.id
            WHERE DATE(l.created_at) BETWEEN :from_date AND :to_date
            ORDER BY l.created_at DESC
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        return $this->db->resultSet();
    }
    
    /**
     * Clear old logs
     */
    public function clearOld($days = 90) {
        $this->db->query("DELETE FROM {$this->table} WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)");
        $this->db->bind(':days', $days, PDO::PARAM_INT);
        return $this->db->execute();
    }
    
    /**
     * Get log statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total logs
        $stats['total'] = $this->count();
        
        // Today's logs
        $stats['today'] = $this->db->raw("
            SELECT COUNT(*) as count FROM {$this->table} WHERE DATE(created_at) = CURDATE()
        ")[0]['count'] ?? 0;
        
        // Most common actions
        $this->db->query("
            SELECT action, COUNT(*) as count
            FROM {$this->table}
            GROUP BY action
            ORDER BY count DESC
            LIMIT 5
        ");
        $stats['top_actions'] = $this->db->resultSet();
        
        return $stats;
    }
}
