<?php
/**
 * StockPro - Product Model
 */

class Product extends Model {
    protected $table = 'products';
    protected $fillable = [
        'sku', 'barcode', 'name', 'name_ar', 'description', 'category_id', 'supplier_id',
        'purchase_price', 'selling_price', 'tax_rate', 'quantity', 'min_stock_alert',
        'unit', 'image', 'expiry_date', 'status'
    ];
    
    /**
     * Get product with category and supplier
     */
    public function getWithRelations($id) {
        $this->db->query("
            SELECT p.*, c.name as category_name, c.name_ar as category_name_ar, 
                   s.name as supplier_name
            FROM {$this->table} p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.id = :id
        ");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
    
    /**
     * Get all products with relations
     */
    public function getAllWithRelations($status = null) {
        $sql = "
            SELECT p.*, c.name as category_name, c.name_ar as category_name_ar, 
                   s.name as supplier_name
            FROM {$this->table} p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
        ";
        
        if ($status !== null) {
            $sql .= " WHERE p.status = :status";
        }
        
        $sql .= " ORDER BY p.name ASC";
        
        $this->db->query($sql);
        
        if ($status !== null) {
            $this->db->bind(':status', $status);
        }
        
        return $this->db->resultSet();
    }
    
    /**
     * Get active products
     */
    public function getActive() {
        return $this->getAllWithRelations(1);
    }
    
    /**
     * Get low stock products
     */
    public function getLowStock() {
        $this->db->query("
            SELECT p.*, c.name as category_name
            FROM {$this->table} p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 1 AND p.quantity <= p.min_stock_alert
            ORDER BY p.quantity ASC
        ");
        return $this->db->resultSet();
    }
    
    /**
     * Get out of stock products
     */
    public function getOutOfStock() {
        $this->db->query("
            SELECT p.*, c.name as category_name
            FROM {$this->table} p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 1 AND p.quantity = 0
            ORDER BY p.name ASC
        ");
        return $this->db->resultSet();
    }
    
    /**
     * Get expiring products
     */
    public function getExpiring($days = 30) {
        $date = date('Y-m-d', strtotime("+{$days} days"));
        $this->db->query("
            SELECT p.*, c.name as category_name
            FROM {$this->table} p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 1 AND p.expiry_date IS NOT NULL 
            AND p.expiry_date <= :date AND p.expiry_date >= CURDATE()
            ORDER BY p.expiry_date ASC
        ");
        $this->db->bind(':date', $date);
        return $this->db->resultSet();
    }
    
    /**
     * Get expired products
     */
    public function getExpired() {
        $this->db->query("
            SELECT p.*, c.name as category_name
            FROM {$this->table} p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 1 AND p.expiry_date IS NOT NULL 
            AND p.expiry_date < CURDATE()
            ORDER BY p.expiry_date DESC
        ");
        return $this->db->resultSet();
    }
    
    /**
     * Get top selling products
     */
    public function getTopSelling($limit = 10, $fromDate = null, $toDate = null) {
        $sql = "
            SELECT p.id, p.name, p.name_ar, p.selling_price, p.image,
                   SUM(si.quantity) as total_sold, SUM(si.total) as total_revenue
            FROM {$this->table} p
            JOIN sale_items si ON p.id = si.product_id
            JOIN sales s ON si.sale_id = s.id
            WHERE s.status = 'completed'
        ";
        
        if ($fromDate && $toDate) {
            $sql .= " AND s.created_at BETWEEN :from_date AND :to_date";
        }
        
        $sql .= " GROUP BY p.id ORDER BY total_sold DESC LIMIT :limit";
        
        $this->db->query($sql);
        
        if ($fromDate && $toDate) {
            $this->db->bind(':from_date', $fromDate);
            $this->db->bind(':to_date', $toDate);
        }
        
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        return $this->db->resultSet();
    }
    
    /**
     * Update stock quantity
     */
    public function updateStock($id, $quantity, $type = 'adjustment', $referenceId = null, $notes = null) {
        $this->beginTransaction();
        
        try {
            // Get current quantity
            $product = $this->getById($id);
            if (!$product) {
                throw new Exception('Product not found');
            }
            
            $previousQty = $product['quantity'];
            $newQty = $previousQty + $quantity;
            
            if ($newQty < 0) {
                throw new Exception('Insufficient stock');
            }
            
            // Update product quantity
            $this->update($id, ['quantity' => $newQty]);
            
            // Log stock movement
            $stockMovement = new StockMovement();
            $stockMovement->insert([
                'product_id' => $id,
                'type' => $quantity >= 0 ? 'in' : 'out',
                'quantity' => abs($quantity),
                'previous_quantity' => $previousQty,
                'new_quantity' => $newQty,
                'reference_type' => $type,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null
            ]);
            
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            error_log("Stock update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get stock value
     */
    public function getStockValue() {
        $this->db->query("
            SELECT SUM(quantity * purchase_price) as total_cost,
                   SUM(quantity * selling_price) as total_value
            FROM {$this->table}
            WHERE status = 1
        ");
        return $this->db->single();
    }
    
    /**
     * Search products
     */
    public function search($keyword, $categoryId = null) {
        $sql = "
            SELECT p.*, c.name as category_name
            FROM {$this->table} p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 1 AND (
                p.name LIKE :keyword OR 
                p.name_ar LIKE :keyword OR 
                p.sku LIKE :keyword OR 
                p.barcode LIKE :keyword
            )
        ";
        
        if ($categoryId) {
            $sql .= " AND p.category_id = :category_id";
        }
        
        $sql .= " ORDER BY p.name ASC";
        
        $this->db->query($sql);
        $this->db->bind(':keyword', "%{$keyword}%");
        
        if ($categoryId) {
            $this->db->bind(':category_id', $categoryId);
        }
        
        return $this->db->resultSet();
    }
    
    /**
     * Get by barcode
     */
    public function getByBarcode($barcode) {
        $this->db->query("SELECT * FROM {$this->table} WHERE barcode = :barcode AND status = 1 LIMIT 1");
        $this->db->bind(':barcode', $barcode);
        return $this->db->single();
    }
    
    /**
     * Get by SKU
     */
    public function getBySKU($sku) {
        $this->db->query("SELECT * FROM {$this->table} WHERE sku = :sku AND status = 1 LIMIT 1");
        $this->db->bind(':sku', $sku);
        return $this->db->single();
    }
    
    /**
     * Check if SKU exists
     */
    public function skuExists($sku, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE sku = :sku";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $this->db->query($sql);
        $this->db->bind(':sku', $sku);
        
        if ($excludeId) {
            $this->db->bind(':exclude_id', $excludeId);
        }
        
        $result = $this->db->single();
        return $result['count'] > 0;
    }
    
    /**
     * Check if barcode exists
     */
    public function barcodeExists($barcode, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE barcode = :barcode";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $this->db->query($sql);
        $this->db->bind(':barcode', $barcode);
        
        if ($excludeId) {
            $this->db->bind(':exclude_id', $excludeId);
        }
        
        $result = $this->db->single();
        return $result['count'] > 0;
    }
    
    /**
     * Get product statistics
     */
    public function getStatistics() {
        $stats = [];
        
        $stats['total'] = $this->count(['status' => 1]);
        $stats['low_stock'] = count($this->getLowStock());
        $stats['out_of_stock'] = count($this->getOutOfStock());
        
        $stockValue = $this->getStockValue();
        $stats['stock_cost'] = $stockValue['total_cost'] ?? 0;
        $stats['stock_value'] = $stockValue['total_value'] ?? 0;
        
        return $stats;
    }
}
