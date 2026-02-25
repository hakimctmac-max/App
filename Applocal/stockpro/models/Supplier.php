<?php
/**
 * StockPro - Supplier Model
 */

class Supplier extends Model {
    protected $table = 'suppliers';
    protected $fillable = [
        'name', 'contact_person', 'email', 'phone', 'address', 
        'city', 'country', 'tax_number', 'balance', 'status', 'notes'
    ];
    
    /**
     * Get active suppliers
     */
    public function getActive() {
        return $this->getWhere(['status' => 1]);
    }
    
    /**
     * Get supplier with purchase stats
     */
    public function getWithStats($id) {
        $this->db->query("
            SELECT s.*, 
                   COUNT(p.id) as total_purchases,
                   COALESCE(SUM(p.total), 0) as total_purchased,
                   COALESCE(SUM(p.paid), 0) as total_paid
            FROM {$this->table} s
            LEFT JOIN purchases p ON s.id = p.supplier_id
            WHERE s.id = :id
            GROUP BY s.id
        ");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    
    /**
     * Get suppliers with outstanding balance
     */
    public function getWithBalance() {
        $this->db->query("
            SELECT s.*, 
                   COALESCE(SUM(p.total - p.paid), 0) as outstanding
            FROM {$this->table} s
            LEFT JOIN purchases p ON s.id = p.supplier_id AND p.payment_status != 'paid'
            WHERE s.status = 1
            GROUP BY s.id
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
     * Search suppliers
     */
    public function search($keyword) {
        $this->db->query("
            SELECT * FROM {$this->table} 
            WHERE status = 1 AND (
                name LIKE :keyword OR 
                contact_person LIKE :keyword OR 
                email LIKE :keyword OR 
                phone LIKE :keyword
            )
            ORDER BY name ASC
        ");
        $this->db->bind(':keyword', "%{$keyword}%");
        return $this->db->resultSet();
    }
    
    /**
     * Get purchase history
     */
    public function getPurchaseHistory($supplierId) {
        $this->db->query("
            SELECT p.*, u.full_name as created_by_name
            FROM purchases p
            JOIN users u ON p.user_id = u.id
            WHERE p.supplier_id = :supplier_id
            ORDER BY p.created_at DESC
        ");
        $this->db->bind(':supplier_id', $supplierId);
        return $this->db->resultSet();
    }
    
    /**
     * Get payment history
     */
    public function getPaymentHistory($supplierId) {
        $this->db->query("
            SELECT py.*, u.full_name as created_by_name
            FROM payments py
            JOIN users u ON py.created_by = u.id
            WHERE py.reference_type = 'supplier' AND py.reference_id = :supplier_id
            ORDER BY py.created_at DESC
        ");
        $this->db->bind(':supplier_id', $supplierId);
        return $this->db->resultSet();
    }
}
