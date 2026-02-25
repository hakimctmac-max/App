<?php
/**
 * StockPro - Sale Model
 */

class Sale extends Model {
    protected $table = 'sales';
    protected $fillable = [
        'invoice_number', 'customer_id', 'user_id', 'subtotal', 'discount', 
        'discount_type', 'tax_amount', 'total', 'paid', 'change_amount',
        'payment_method', 'payment_status', 'status', 'notes'
    ];
    
    /**
     * Get sale with items and customer
     */
    public function getWithDetails($id) {
        // Get sale
        $this->db->query("
            SELECT s.*, 
                   c.name as customer_name, c.email as customer_email, c.phone as customer_phone, c.address as customer_address,
                   u.full_name as seller_name
            FROM {$this->table} s
            LEFT JOIN customers c ON s.customer_id = c.id
            JOIN users u ON s.user_id = u.id
            WHERE s.id = :id
        ");
        $this->db->bind(':id', $id);
        $sale = $this->db->single();
        
        if (!$sale) {
            return null;
        }
        
        // Get items
        $this->db->query("
            SELECT si.*, p.name as product_name, p.name_ar as product_name_ar, p.sku
            FROM sale_items si
            JOIN products p ON si.product_id = p.id
            WHERE si.sale_id = :sale_id
        ");
        $this->db->bind(':sale_id', $id);
        $sale['items'] = $this->db->resultSet();
        
        return $sale;
    }
    
    /**
     * Get all sales with basic info
     */
    public function getAllWithInfo($status = null, $limit = null) {
        $sql = "
            SELECT s.*, 
                   c.name as customer_name,
                   u.full_name as seller_name
            FROM {$this->table} s
            LEFT JOIN customers c ON s.customer_id = c.id
            JOIN users u ON s.user_id = u.id
        ";
        
        if ($status) {
            $sql .= " WHERE s.status = :status";
        }
        
        $sql .= " ORDER BY s.created_at DESC";
        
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
     * Get today's sales
     */
    public function getTodaySales() {
        $this->db->query("
            SELECT s.*, c.name as customer_name, u.full_name as seller_name
            FROM {$this->table} s
            LEFT JOIN customers c ON s.customer_id = c.id
            JOIN users u ON s.user_id = u.id
            WHERE DATE(s.created_at) = CURDATE() AND s.status = 'completed'
            ORDER BY s.created_at DESC
        ");
        return $this->db->resultSet();
    }
    
    /**
     * Get sales by date range
     */
    public function getByDateRange($fromDate, $toDate, $status = 'completed') {
        $sql = "
            SELECT s.*, c.name as customer_name, u.full_name as seller_name
            FROM {$this->table} s
            LEFT JOIN customers c ON s.customer_id = c.id
            JOIN users u ON s.user_id = u.id
            WHERE DATE(s.created_at) BETWEEN :from_date AND :to_date
        ";
        
        if ($status) {
            $sql .= " AND s.status = :status";
        }
        
        $sql .= " ORDER BY s.created_at DESC";
        
        $this->db->query($sql);
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        
        if ($status) {
            $this->db->bind(':status', $status);
        }
        
        return $this->db->resultSet();
    }
    
    /**
     * Get sales by user
     */
    public function getByUser($userId, $fromDate = null, $toDate = null) {
        $sql = "
            SELECT s.*, c.name as customer_name
            FROM {$this->table} s
            LEFT JOIN customers c ON s.customer_id = c.id
            WHERE s.user_id = :user_id AND s.status = 'completed'
        ";
        
        if ($fromDate && $toDate) {
            $sql .= " AND DATE(s.created_at) BETWEEN :from_date AND :to_date";
        }
        
        $sql .= " ORDER BY s.created_at DESC";
        
        $this->db->query($sql);
        $this->db->bind(':user_id', $userId);
        
        if ($fromDate && $toDate) {
            $this->db->bind(':from_date', $fromDate);
            $this->db->bind(':to_date', $toDate);
        }
        
        return $this->db->resultSet();
    }
    
    /**
     * Create sale with items
     */
    public function createWithItems($saleData, $items) {
        $this->beginTransaction();
        
        try {
            // Create sale
            $saleId = $this->insert($saleData);
            
            if (!$saleId) {
                throw new Exception('Failed to create sale');
            }
            
            $productModel = new Product();
            $totalProfit = 0;
            
            // Add items
            foreach ($items as $item) {
                // Calculate profit
                $profit = ($item['unit_price'] - $item['purchase_price']) * $item['quantity'];
                $totalProfit += $profit;
                
                // Insert sale item
                $this->db->query("
                    INSERT INTO sale_items 
                    (sale_id, product_id, quantity, unit_price, purchase_price, tax_rate, tax_amount, discount, total, profit)
                    VALUES 
                    (:sale_id, :product_id, :quantity, :unit_price, :purchase_price, :tax_rate, :tax_amount, :discount, :total, :profit)
                ");
                
                $this->db->bind(':sale_id', $saleId);
                $this->db->bind(':product_id', $item['product_id']);
                $this->db->bind(':quantity', $item['quantity']);
                $this->db->bind(':unit_price', $item['unit_price']);
                $this->db->bind(':purchase_price', $item['purchase_price']);
                $this->db->bind(':tax_rate', $item['tax_rate']);
                $this->db->bind(':tax_amount', $item['tax_amount']);
                $this->db->bind(':discount', $item['discount']);
                $this->db->bind(':total', $item['total']);
                $this->db->bind(':profit', $profit);
                
                if (!$this->db->execute()) {
                    throw new Exception('Failed to add sale item');
                }
                
                // Update stock
                if (!$productModel->updateStock($item['product_id'], -$item['quantity'], 'sale', $saleId)) {
                    throw new Exception('Failed to update stock');
                }
            }
            
            // Update customer balance if credit sale
            if ($saleData['payment_method'] === 'credit' && $saleData['customer_id']) {
                $customerModel = new Customer();
                $due = $saleData['total'] - $saleData['paid'];
                $customerModel->updateBalance($saleData['customer_id'], $due);
            }
            
            $this->commit();
            return $saleId;
            
        } catch (Exception $e) {
            $this->rollback();
            error_log("Sale creation error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Cancel sale
     */
    public function cancel($id) {
        $this->beginTransaction();
        
        try {
            $sale = $this->getWithDetails($id);
            if (!$sale) {
                throw new Exception('Sale not found');
            }
            
            if ($sale['status'] === 'cancelled') {
                throw new Exception('Sale already cancelled');
            }
            
            // Restore stock
            $productModel = new Product();
            foreach ($sale['items'] as $item) {
                if (!$productModel->updateStock($item['product_id'], $item['quantity'], 'return', $id, 'Sale cancelled')) {
                    throw new Exception('Failed to restore stock');
                }
            }
            
            // Update customer balance if credit sale
            if ($sale['payment_method'] === 'credit' && $sale['customer_id']) {
                $customerModel = new Customer();
                $due = $sale['total'] - $sale['paid'];
                $customerModel->updateBalance($sale['customer_id'], -$due);
            }
            
            // Update sale status
            $this->update($id, ['status' => 'cancelled']);
            
            $this->commit();
            return true;
            
        } catch (Exception $e) {
            $this->rollback();
            error_log("Sale cancellation error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get sales statistics
     */
    public function getStatistics($fromDate = null, $toDate = null) {
        $fromDate = $fromDate ?: date('Y-m-d');
        $toDate = $toDate ?: date('Y-m-d');
        
        $stats = [];
        
        // Total sales
        $this->db->query("
            SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total,
                   COALESCE(SUM(paid), 0) as paid
            FROM {$this->table}
            WHERE status = 'completed' AND DATE(created_at) BETWEEN :from_date AND :to_date
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        $result = $this->db->single();
        
        $stats['count'] = $result['count'];
        $stats['total'] = $result['total'];
        $stats['paid'] = $result['paid'];
        $stats['due'] = $result['total'] - $result['paid'];
        
        // Profit
        $this->db->query("
            SELECT COALESCE(SUM(profit), 0) as profit
            FROM sale_items si
            JOIN sales s ON si.sale_id = s.id
            WHERE s.status = 'completed' AND DATE(s.created_at) BETWEEN :from_date AND :to_date
        ");
        $this->db->bind(':from_date', $fromDate);
        $this->db->bind(':to_date', $toDate);
        $result = $this->db->single();
        $stats['profit'] = $result['profit'];
        
        return $stats;
    }
    
    /**
     * Get daily sales for chart
     */
    public function getDailySales($days = 30) {
        $this->db->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as count,
                COALESCE(SUM(total), 0) as total,
                COALESCE(SUM(
                    (SELECT SUM(profit) FROM sale_items WHERE sale_id = sales.id)
                ), 0) as profit
            FROM {$this->table}
            WHERE status = 'completed' 
            AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        $this->db->bind(':days', $days, PDO::PARAM_INT);
        return $this->db->resultSet();
    }
    
    /**
     * Generate invoice number
     */
    public function generateInvoiceNumber() {
        $prefix = 'INV';
        $date = date('Ymd');
        
        $this->db->query("SELECT COUNT(*) as count FROM {$this->table} WHERE DATE(created_at) = CURDATE()");
        $result = $this->db->single();
        $sequence = str_pad($result['count'] + 1, 4, '0', STR_PAD_LEFT);
        
        return $prefix . $date . $sequence;
    }
}
