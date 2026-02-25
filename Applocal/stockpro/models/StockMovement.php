<?php
/**
 * StockPro - Stock Movement Model
 */

class StockMovement extends Model {
    protected $table = 'stock_movements';
    protected $fillable = [
        'product_id', 'type', 'quantity', 'previous_quantity', 'new_quantity',
        'reference_type', 'reference_id', 'notes', 'created_by'
    ];
    protected $timestamps = false;
    
    /**
     * Get movements with product info
     */
    public function getWithProduct($limit = null) {
        $sql = "
            SELECT sm.*, p.name as product_name, p.sku, u.full_name as created_by_name
            FROM {$this->table} sm
            JOIN products p ON sm.product_id = p.id
            LEFT JOIN users u ON sm.created_by = u.id
            ORDER BY sm.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        $this->db->query($sql);
        return $this->db->resultSet();
    }
    
    /**
     * Get movements by product
     */
    public function getByProduct($productId) {
        $this->db->query("
            SELECT sm.*, u.full_name as created_by_name
            FROM {$this->table} sm
            LEFT JOIN users u ON sm.created_by = u.id
            WHERE sm.product_id = :product_id
            ORDER BY sm.created_at DESC
        ");
        $this->db->bind(':product_id', $productId);
        return $this->db->resultSet();
    }
    
    /**
     * Get movements by date range
     */
    public function getByDateRange($fromDate, $toDate) {
        $this->db->query("
            SELECT sm.*, p.name as product_name, u.full_name as created_by_name
            FROM {$this->table} sm
            JOIN products p ON sm.product_id = p.id
            LEFT JOIN users u ON sm.created_by = u.id
            WHERE sm.created_at BETWEEN :from_date AND :to_date
            ORDER BY sm.created_at DESC
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        return $this->db->resultSet();
    }
}
