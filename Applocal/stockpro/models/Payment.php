<?php
/**
 * StockPro - Payment Model
 */

class Payment extends Model {
    protected $table = 'payments';
    protected $fillable = [
        'reference_type', 'reference_id', 'amount', 
        'payment_method', 'notes', 'created_by'
    ];
    protected $timestamps = false;
    
    /**
     * Get payments with creator
     */
    public function getWithCreator($limit = null) {
        $sql = "
            SELECT p.*, u.full_name as created_by_name
            FROM {$this->table} p
            LEFT JOIN users u ON p.created_by = u.id
            ORDER BY p.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        $this->db->query($sql);
        return $this->db->resultSet();
    }
    
    /**
     * Get payments by reference
     */
    public function getByReference($type, $id) {
        $this->db->query("
            SELECT p.*, u.full_name as created_by_name
            FROM {$this->table} p
            LEFT JOIN users u ON p.created_by = u.id
            WHERE p.reference_type = :type AND p.reference_id = :id
            ORDER BY p.created_at DESC
        ");
        $this->db->bind(':type', $type);
        $this->db->bind(':id', $id);
        return $this->db->resultSet();
    }
    
    /**
     * Get payments by date range
     */
    public function getByDateRange($fromDate, $toDate) {
        $this->db->query("
            SELECT p.*, u.full_name as created_by_name
            FROM {$this->table} p
            LEFT JOIN users u ON p.created_by = u.id
            WHERE DATE(p.created_at) BETWEEN :from_date AND :to_date
            ORDER BY p.created_at DESC
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        return $this->db->resultSet();
    }
    
    /**
     * Get total payments
     */
    public function getTotal($fromDate = null, $toDate = null, $type = null) {
        $sql = "
            SELECT COALESCE(SUM(amount), 0) as total
            FROM {$this->table}
            WHERE 1=1
        ";
        
        if ($fromDate && $toDate) {
            $sql .= " AND DATE(created_at) BETWEEN :from_date AND :to_date";
        }
        
        if ($type) {
            $sql .= " AND reference_type = :type";
        }
        
        $this->db->query($sql);
        
        if ($fromDate && $toDate) {
            $this->db->bind(':from_date', $fromDate);
            $this->db->bind(':to_date', $toDate);
        }
        
        if ($type) {
            $this->db->bind(':type', $type);
        }
        
        $result = $this->db->single();
        return $result['total'];
    }
}
