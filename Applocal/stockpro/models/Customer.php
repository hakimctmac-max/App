<?php
/**
 * StockPro - Customer Model
 */

class Customer extends Model {
    protected $table = 'customers';
    protected $fillable = [
        'name', 'email', 'phone', 'address', 'city', 'country', 
        'tax_number', 'balance', 'credit_limit', 'status', 'notes'
    ];
    
    /**
     * Get active customers
     */
    public function getActive() {
        return $this->getWhere(['status' => 1]);
    }
    
    /**
     * Get customer with sales stats
     */
    public function getWithStats($id) {
        $this->db->query("
            SELECT c.*, 
                   COUNT(s.id) as total_sales,
                   COALESCE(SUM(s.total), 0) as total_purchased,
                   COALESCE(SUM(s.paid), 0) as total_paid
            FROM {$this->table} c
            LEFT JOIN sales s ON c.id = s.customer_id AND s.status = 'completed'
            WHERE c.id = :id
            GROUP BY c.id
        ");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    
    /**
     * Get customers with outstanding balance
     */
    public function getWithBalance() {
        $this->db->query("
            SELECT c.*, 
                   COALESCE(SUM(s.total - s.paid), 0) as outstanding
            FROM {$this->table} c
            LEFT JOIN sales s ON c.id = s.customer_id AND s.payment_status != 'paid' AND s.status = 'completed'
            WHERE c.status = 1
            GROUP BY c.id
            HAVING outstanding > 0
            ORDER BY outstanding DESC
        ");
        return $this->db->resultSet();
    }
    
    /**
     * Update balance
     */
    public function updateBalance($id, $amount) {
        $this->db->query("UPDATE {$this->table} SET balance = balance + :amount WHERE id = :id");
        $this->db->bind(':amount', $amount);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
    
    /**
     * Check credit limit
     */
    public function checkCreditLimit($id, $additionalAmount = 0) {
        $customer = $this->getById($id);
        if (!$customer || $customer['credit_limit'] <= 0) {
            return true; // No credit limit set
        }
        
        return ($customer['balance'] + $additionalAmount) <= $customer['credit_limit'];
    }
    
    /**
     * Search customers
     */
    public function search($keyword) {
        $this->db->query("
            SELECT * FROM {$this->table} 
            WHERE status = 1 AND (
                name LIKE :keyword OR 
                email LIKE :keyword OR 
                phone LIKE :keyword
            )
            ORDER BY name ASC
        ");
        $this->db->bind(':keyword', "%{$keyword}%");
        return $this->db->resultSet();
    }
    
    /**
     * Get sales history
     */
    public function getSalesHistory($customerId) {
        $this->db->query("
            SELECT s.*, u.full_name as created_by_name
            FROM sales s
            JOIN users u ON s.user_id = u.id
            WHERE s.customer_id = :customer_id
            ORDER BY s.created_at DESC
        ");
        $this->db->bind(':customer_id', $customerId);
        return $this->db->resultSet();
    }
    
    /**
     * Get payment history
     */
    public function getPaymentHistory($customerId) {
        $this->db->query("
            SELECT py.*, u.full_name as created_by_name
            FROM payments py
            JOIN users u ON py.created_by = u.id
            WHERE py.reference_type = 'customer' AND py.reference_id = :customer_id
            ORDER BY py.created_at DESC
        ");
        $this->db->bind(':customer_id', $customerId);
        return $this->db->resultSet();
    }
    
    /**
     * Get statement
     */
    public function getStatement($customerId, $fromDate = null, $toDate = null) {
        $fromDate = $fromDate ?: '1970-01-01';
        $toDate = $toDate ?: date('Y-m-d');
        
        $this->db->query("
            SELECT 
                'sale' as type,
                s.invoice_number as reference,
                s.created_at as date,
                s.total as debit,
                s.paid as credit,
                (s.total - s.paid) as balance,
                s.notes
            FROM sales s
            WHERE s.customer_id = :customer_id 
            AND s.status = 'completed'
            AND DATE(s.created_at) BETWEEN :from_date AND :to_date
            
            UNION ALL
            
            SELECT 
                'payment' as type,
                CONCAT('PAY-', p.id) as reference,
                p.created_at as date,
                0 as debit,
                p.amount as credit,
                -p.amount as balance,
                p.notes
            FROM payments p
            WHERE p.reference_type = 'customer' 
            AND p.reference_id = :customer_id2
            AND DATE(p.created_at) BETWEEN :from_date2 AND :to_date2
            
            ORDER BY date ASC
        ");
        
        $this->db->bind(':customer_id', $customerId);
        $this->db->bind(':customer_id2', $customerId);
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':from_date2', $fromDate);
        $this->db->bind(':to_date', $toDate);
        $this->db->bind(':to_date2', $toDate);
        
        return $this->db->resultSet();
    }
}
