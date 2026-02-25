<?php
/**
 * StockPro - Return Model
 */

class ReturnModel extends Model {
    protected $table = 'returns';
    protected $fillable = [
        'return_number', 'reference_type', 'reference_id', 'customer_id',
        'supplier_id', 'user_id', 'total', 'reason', 'status'
    ];
    
    /**
     * Get return with items
     */
    public function getWithDetails($id) {
        // Get return
        $this->db->query("
            SELECT r.*, 
                   c.name as customer_name,
                   s.name as supplier_name,
                   u.full_name as created_by_name
            FROM {$this->table} r
            LEFT JOIN customers c ON r.customer_id = c.id
            LEFT JOIN suppliers s ON r.supplier_id = s.id
            JOIN users u ON r.user_id = u.id
            WHERE r.id = :id
        ");
        $this->db->bind(':id', $id);
        $return = $this->db->single();
        
        if (!$return) {
            return null;
        }
        
        // Get items
        $this->db->query("
            SELECT ri.*, p.name as product_name, p.sku
            FROM return_items ri
            JOIN products p ON ri.product_id = p.id
            WHERE ri.return_id = :return_id
        ");
        $this->db->bind(':return_id', $id);
        $return['items'] = $this->db->resultSet();
        
        return $return;
    }
    
    /**
     * Get all returns with info
     */
    public function getAllWithInfo($status = null, $limit = null) {
        $sql = "
            SELECT r.*, 
                   c.name as customer_name,
                   s.name as supplier_name,
                   u.full_name as created_by_name
            FROM {$this->table} r
            LEFT JOIN customers c ON r.customer_id = c.id
            LEFT JOIN suppliers s ON r.supplier_id = s.id
            JOIN users u ON r.user_id = u.id
        ";
        
        if ($status) {
            $sql .= " WHERE r.status = :status";
        }
        
        $sql .= " ORDER BY r.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        $this->db->query($sql);
        
        if ($status) {
            $this->db->bind(':status', $status);
        }
        
        return $this->db->resultSet();
    }
    
    /**
     * Process return
     */
    public function processReturn($returnData, $items) {
        $this->beginTransaction();
        
        try {
            // Create return
            $returnId = $this->insert($returnData);
            
            if (!$returnId) {
                throw new Exception('Failed to create return');
            }
            
            $productModel = new Product();
            
            // Add items and update stock
            foreach ($items as $item) {
                // Insert return item
                $this->db->query("
                    INSERT INTO return_items 
                    (return_id, product_id, quantity, unit_price, total)
                    VALUES 
                    (:return_id, :product_id, :quantity, :unit_price, :total)
                ");
                
                $this->db->bind(':return_id', $returnId);
                $this->db->bind(':product_id', $item['product_id']);
                $this->db->bind(':quantity', $item['quantity']);
                $this->db->bind(':unit_price', $item['unit_price']);
                $this->db->bind(':total', $item['total']);
                
                if (!$this->db->execute()) {
                    throw new Exception('Failed to add return item');
                }
                
                // Update stock
                $qty = $returnData['reference_type'] === 'sale' ? $item['quantity'] : -$item['quantity'];
                if (!$productModel->updateStock($item['product_id'], $qty, 'return', $returnId)) {
                    throw new Exception('Failed to update stock');
                }
            }
            
            // Update original sale/purchase if needed
            if ($returnData['reference_type'] === 'sale') {
                // Update sale status or create credit note
                $saleModel = new Sale();
                $sale = $saleModel->getById($returnData['reference_id']);
                
                if ($sale && $sale['customer_id']) {
                    // Update customer balance
                    $customerModel = new Customer();
                    $customerModel->updateBalance($sale['customer_id'], -$returnData['total']);
                }
            }
            
            $this->commit();
            return $returnId;
            
        } catch (Exception $e) {
            $this->rollback();
            error_log("Return processing error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Approve return
     */
    public function approve($id) {
        return $this->update($id, ['status' => 'approved']);
    }
    
    /**
     * Reject return
     */
    public function reject($id) {
        return $this->update($id, ['status' => 'rejected']);
    }
    
    /**
     * Generate return number
     */
    public function generateReturnNumber() {
        $prefix = 'RET';
        $date = date('Ymd');
        
        $this->db->query("SELECT COUNT(*) as count FROM {$this->table} WHERE DATE(created_at) = CURDATE()");
        $result = $this->db->single();
        $sequence = str_pad($result['count'] + 1, 4, '0', STR_PAD_LEFT);
        
        return $prefix . $date . $sequence;
    }
}
