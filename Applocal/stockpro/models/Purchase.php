<?php
/**
 * StockPro - Purchase Model
 */

class Purchase extends Model {
    protected $table = 'purchases';
    protected $fillable = [
        'purchase_number', 'supplier_id', 'user_id', 'subtotal', 'tax_amount',
        'discount', 'shipping', 'total', 'paid', 'payment_status',
        'status', 'invoice_file', 'notes', 'purchase_date'
    ];
    
    /**
     * Get purchase with items and supplier
     */
    public function getWithDetails($id) {
        // Get purchase
        $this->db->query("
            SELECT p.*, 
                   s.name as supplier_name, s.email as supplier_email, s.phone as supplier_phone, s.address as supplier_address,
                   u.full_name as created_by_name
            FROM {$this->table} p
            JOIN suppliers s ON p.supplier_id = s.id
            JOIN users u ON p.user_id = u.id
            WHERE p.id = :id
        ");
        $this->db->bind(':id', $id);
        $purchase = $this->db->single();
        
        if (!$purchase) {
            return null;
        }
        
        // Get items
        $this->db->query("
            SELECT pi.*, pr.name as product_name, pr.sku
            FROM purchase_items pi
            JOIN products pr ON pi.product_id = pr.id
            WHERE pi.purchase_id = :purchase_id
        ");
        $this->db->bind(':purchase_id', $id);
        $purchase['items'] = $this->db->resultSet();
        
        return $purchase;
    }
    
    /**
     * Get all purchases with info
     */
    public function getAllWithInfo($status = null, $limit = null) {
        $sql = "
            SELECT p.*, 
                   s.name as supplier_name,
                   u.full_name as created_by_name
            FROM {$this->table} p
            JOIN suppliers s ON p.supplier_id = s.id
            JOIN users u ON p.user_id = u.id
        ";
        
        if ($status) {
            $sql .= " WHERE p.status = :status";
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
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
     * Get purchases by date range
     */
    public function getByDateRange($fromDate, $toDate, $status = null) {
        $sql = "
            SELECT p.*, s.name as supplier_name, u.full_name as created_by_name
            FROM {$this->table} p
            JOIN suppliers s ON p.supplier_id = s.id
            JOIN users u ON p.user_id = u.id
            WHERE DATE(p.purchase_date) BETWEEN :from_date AND :to_date
        ";
        
        if ($status) {
            $sql .= " AND p.status = :status";
        }
        
        $sql .= " ORDER BY p.purchase_date DESC";
        
        $this->db->query($sql);
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        
        if ($status) {
            $this->db->bind(':status', $status);
        }
        
        return $this->db->resultSet();
    }
    
    /**
     * Create purchase with items
     */
    public function createWithItems($purchaseData, $items) {
        $this->beginTransaction();
        
        try {
            // Create purchase
            $purchaseId = $this->insert($purchaseData);
            
            if (!$purchaseId) {
                throw new Exception('Failed to create purchase');
            }
            
            $productModel = new Product();
            
            // Add items
            foreach ($items as $item) {
                $this->db->query("
                    INSERT INTO purchase_items 
                    (purchase_id, product_id, quantity, unit_price, tax_rate, tax_amount, total)
                    VALUES 
                    (:purchase_id, :product_id, :quantity, :unit_price, :tax_rate, :tax_amount, :total)
                ");
                
                $this->db->bind(':purchase_id', $purchaseId);
                $this->db->bind(':product_id', $item['product_id']);
                $this->db->bind(':quantity', $item['quantity']);
                $this->db->bind(':unit_price', $item['unit_price']);
                $this->db->bind(':tax_rate', $item['tax_rate']);
                $this->db->bind(':tax_amount', $item['tax_amount']);
                $this->db->bind(':total', $item['total']);
                
                if (!$this->db->execute()) {
                    throw new Exception('Failed to add purchase item');
                }
                
                // Update stock if purchase is received
                if ($purchaseData['status'] === 'received') {
                    if (!$productModel->updateStock($item['product_id'], $item['quantity'], 'purchase', $purchaseId)) {
                        throw new Exception('Failed to update stock');
                    }
                    
                    // Update product purchase price
                    $this->db->query("UPDATE products SET purchase_price = :price WHERE id = :id");
                    $this->db->bind(':price', $item['unit_price']);
                    $this->db->bind(':id', $item['product_id']);
                    $this->db->execute();
                }
            }
            
            // Update supplier balance
            $due = $purchaseData['total'] - $purchaseData['paid'];
            if ($due > 0) {
                $supplierModel = new Supplier();
                $supplierModel->updateBalance($purchaseData['supplier_id'], $due);
            }
            
            $this->commit();
            return $purchaseId;
            
        } catch (Exception $e) {
            $this->rollback();
            error_log("Purchase creation error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Receive purchase
     */
    public function receive($id) {
        $this->beginTransaction();
        
        try {
            $purchase = $this->getWithDetails($id);
            if (!$purchase) {
                throw new Exception('Purchase not found');
            }
            
            if ($purchase['status'] === 'received') {
                throw new Exception('Purchase already received');
            }
            
            $productModel = new Product();
            
            // Update stock for each item
            foreach ($purchase['items'] as $item) {
                if (!$productModel->updateStock($item['product_id'], $item['quantity'], 'purchase', $id)) {
                    throw new Exception('Failed to update stock');
                }
                
                // Update product purchase price
                $this->db->query("UPDATE products SET purchase_price = :price WHERE id = :id");
                $this->db->bind(':price', $item['unit_price']);
                $this->db->bind(':id', $item['product_id']);
                $this->db->execute();
            }
            
            // Update purchase status
            $this->update($id, ['status' => 'received']);
            
            $this->commit();
            return true;
            
        } catch (Exception $e) {
            $this->rollback();
            error_log("Purchase receive error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Make payment
     */
    public function makePayment($id, $amount, $paymentMethod = 'cash', $notes = null) {
        $this->beginTransaction();
        
        try {
            $purchase = $this->getById($id);
            if (!$purchase) {
                throw new Exception('Purchase not found');
            }
            
            $newPaid = $purchase['paid'] + $amount;
            
            if ($newPaid > $purchase['total']) {
                throw new Exception('Payment exceeds total amount');
            }
            
            $paymentStatus = $newPaid >= $purchase['total'] ? 'paid' : 'partial';
            
            // Update purchase
            $this->update($id, [
                'paid' => $newPaid,
                'payment_status' => $paymentStatus
            ]);
            
            // Record payment
            $paymentModel = new Payment();
            $paymentModel->insert([
                'reference_type' => 'purchase',
                'reference_id' => $id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'notes' => $notes,
                'created_by' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null
            ]);
            
            // Update supplier balance
            $supplierModel = new Supplier();
            $supplierModel->updateBalance($purchase['supplier_id'], -$amount);
            
            $this->commit();
            return true;
            
        } catch (Exception $e) {
            $this->rollback();
            error_log("Payment error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get purchase statistics
     */
    public function getStatistics($fromDate = null, $toDate = null) {
        $fromDate = $fromDate ?: date('Y-m-d');
        $toDate = $toDate ?: date('Y-m-d');
        
        $stats = [];
        
        $this->db->query("
            SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total,
                   COALESCE(SUM(paid), 0) as paid
            FROM {$this->table}
            WHERE status != 'cancelled' AND DATE(purchase_date) BETWEEN :from_date AND :to_date
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        $result = $this->db->single();
        
        $stats['count'] = $result['count'];
        $stats['total'] = $result['total'];
        $stats['paid'] = $result['paid'];
        $stats['due'] = $result['total'] - $result['paid'];
        
        return $stats;
    }
    
    /**
     * Generate purchase number
     */
    public function generatePurchaseNumber() {
        $prefix = 'PO';
        $date = date('Ymd');
        
        $this->db->query("SELECT COUNT(*) as count FROM {$this->table} WHERE DATE(created_at) = CURDATE()");
        $result = $this->db->single();
        $sequence = str_pad($result['count'] + 1, 4, '0', STR_PAD_LEFT);
        
        return $prefix . $date . $sequence;
    }
}
