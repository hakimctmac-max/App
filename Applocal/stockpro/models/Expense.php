<?php
/**
 * StockPro - Expense Model
 */

class Expense extends Model {
    protected $table = 'expenses';
    protected $fillable = [
        'category', 'description', 'amount', 'expense_date', 
        'receipt_file', 'created_by'
    ];
    
    /**
     * Get expenses with creator
     */
    public function getWithCreator($limit = null) {
        $sql = "
            SELECT e.*, u.full_name as created_by_name
            FROM {$this->table} e
            LEFT JOIN users u ON e.created_by = u.id
            ORDER BY e.expense_date DESC, e.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        $this->db->query($sql);
        return $this->db->resultSet();
    }
    
    /**
     * Get expenses by date range
     */
    public function getByDateRange($fromDate, $toDate) {
        $this->db->query("
            SELECT e.*, u.full_name as created_by_name
            FROM {$this->table} e
            LEFT JOIN users u ON e.created_by = u.id
            WHERE e.expense_date BETWEEN :from_date AND :to_date
            ORDER BY e.expense_date DESC
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        return $this->db->resultSet();
    }
    
    /**
     * Get expenses by category
     */
    public function getByCategory($fromDate = null, $toDate = null) {
        $fromDate = $fromDate ?: date('Y-m-01');
        $toDate = $toDate ?: date('Y-m-d');
        
        $this->db->query("
            SELECT category, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
            FROM {$this->table}
            WHERE expense_date BETWEEN :from_date AND :to_date
            GROUP BY category
            ORDER BY total DESC
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        return $this->db->resultSet();
    }
    
    /**
     * Get total expenses
     */
    public function getTotal($fromDate = null, $toDate = null) {
        $fromDate = $fromDate ?: date('Y-m-d');
        $toDate = $toDate ?: date('Y-m-d');
        
        $this->db->query("
            SELECT COALESCE(SUM(amount), 0) as total
            FROM {$this->table}
            WHERE expense_date BETWEEN :from_date AND :to_date
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        $result = $this->db->single();
        return $result['total'];
    }
    
    /**
     * Get expense categories
     */
    public function getCategories() {
        return [
            'rent' => 'Rent',
            'utilities' => 'Utilities',
            'salary' => 'Salary',
            'marketing' => 'Marketing',
            'maintenance' => 'Maintenance',
            'transport' => 'Transport',
            'office' => 'Office Supplies',
            'other' => 'Other'
        ];
    }
}
