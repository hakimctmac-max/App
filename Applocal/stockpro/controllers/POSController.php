<?php
/**
 * StockPro - POS Controller
 */

class POSController extends Controller {
    
    /**
     * Show POS
     */
    public function index() {
        $this->requirePermission('pos');
        
        // Get categories for product filtering
        $categoryModel = new Category();
        $categories = $categoryModel->getActive();
        
        // Get products
        $productModel = new Product();
        $products = $productModel->getActive();
        
        // Get customers
        $customerModel = new Customer();
        $customers = $customerModel->getActive();
        
        // Get settings
        $settingModel = new Setting();
        $taxRate = $settingModel->getTaxRate();
        
        $this->view('pos/index', [
            'categories' => $categories,
            'products' => $products,
            'customers' => $customers,
            'taxRate' => $taxRate,
            'layout' => 'pos'
        ]);
    }
    
    /**
     * Process sale
     */
    public function process() {
        $this->requirePermission('pos');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        // Get sale data
        $customerId = $this->getPost('customer_id') ?: null;
        $items = json_decode($this->getPost('items'), true);
        $subtotal = (float) $this->getPost('subtotal');
        $discount = (float) $this->getPost('discount', 0);
        $discountType = $this->getPost('discount_type', 'fixed');
        $taxAmount = (float) $this->getPost('tax_amount', 0);
        $total = (float) $this->getPost('total');
        $paid = (float) $this->getPost('paid', 0);
        $paymentMethod = $this->getPost('payment_method', 'cash');
        $notes = $this->getPost('notes');
        
        // Validation
        if (empty($items) || !is_array($items)) {
            $this->error('No items in cart');
        }
        
        if ($total <= 0) {
            $this->error('Invalid total amount');
        }
        
        // Calculate discount amount
        $discountAmount = $discountType === 'percentage' ? ($subtotal * $discount / 100) : $discount;
        
        // Prepare sale data
        $saleData = [
            'invoice_number' => (new Sale())->generateInvoiceNumber(),
            'customer_id' => $customerId,
            'user_id' => $_SESSION['user_id'],
            'subtotal' => $subtotal,
            'discount' => $discountAmount,
            'discount_type' => $discountType,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'paid' => $paid,
            'change_amount' => max(0, $paid - $total),
            'payment_method' => $paymentMethod,
            'payment_status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'pending'),
            'status' => 'completed',
            'notes' => $notes
        ];
        
        // Prepare items
        $saleItems = [];
        $productModel = new Product();
        
        foreach ($items as $item) {
            $product = $productModel->getById($item['id']);
            
            if (!$product) {
                $this->error("Product not found: {$item['name']}");
            }
            
            if ($product['quantity'] < $item['quantity']) {
                $this->error("Insufficient stock for: {$product['name']}");
            }
            
            $itemTax = ($item['price'] * $item['quantity']) * ($item['tax_rate'] / 100);
            
            $saleItems[] = [
                'product_id' => $item['id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['price'],
                'purchase_price' => $product['purchase_price'],
                'tax_rate' => $item['tax_rate'],
                'tax_amount' => $itemTax,
                'discount' => $item['discount'] ?? 0,
                'total' => $item['total']
            ];
        }
        
        // Create sale
        $saleModel = new Sale();
        $saleId = $saleModel->createWithItems($saleData, $saleItems);
        
        if ($saleId) {
            $this->log('sale_create', "Created sale: {$saleData['invoice_number']}");
            
            $response = [
                'sale_id' => $saleId,
                'invoice_number' => $saleData['invoice_number'],
                'total' => $total,
                'paid' => $paid,
                'change' => $saleData['change_amount']
            ];
            
            $this->success($response, __('sale_added'));
        } else {
            $this->error('Failed to create sale');
        }
    }
    
    /**
     * Get receipt data
     */
    public function receipt($saleId) {
        $this->requireAuth();
        
        $saleModel = new Sale();
        $sale = $saleModel->getWithDetails($saleId);
        
        if (!$sale) {
            $this->error(__('not_found'));
        }
        
        // Get company info
        $settingModel = new Setting();
        $company = $settingModel->getCompanyInfo();
        $receiptSettings = $settingModel->getReceiptSettings();
        
        $this->view('pos/receipt', [
            'sale' => $sale,
            'company' => $company,
            'receiptSettings' => $receiptSettings,
            'layout' => false
        ]);
    }
    
    /**
     * Print receipt (thermal)
     */
    public function printReceipt($saleId) {
        $this->requireAuth();
        
        $saleModel = new Sale();
        $sale = $saleModel->getWithDetails($saleId);
        
        if (!$sale) {
            $this->error(__('not_found'));
        }
        
        // Get company info
        $settingModel = new Setting();
        $company = $settingModel->getCompanyInfo();
        $receiptSettings = $settingModel->getReceiptSettings();
        
        $this->view('pos/print_receipt', [
            'sale' => $sale,
            'company' => $company,
            'receiptSettings' => $receiptSettings,
            'layout' => false
        ]);
    }
    
    /**
     * Get product by barcode (AJAX)
     */
    public function scanBarcode() {
        $this->requireAuth();
        
        $barcode = $this->getGet('barcode');
        
        if (empty($barcode)) {
            $this->error('Barcode required');
        }
        
        $productModel = new Product();
        $product = $productModel->getByBarcode($barcode);
        
        if (!$product) {
            // Try searching by SKU
            $product = $productModel->getBySKU($barcode);
        }
        
        if ($product) {
            if ($product['quantity'] <= 0) {
                $this->error('Product out of stock');
            }
            $this->success($product);
        } else {
            $this->error(__('not_found'));
        }
    }
    
    /**
     * Search products (AJAX)
     */
    public function searchProducts() {
        $this->requireAuth();
        
        $keyword = $this->getGet('q');
        $categoryId = $this->getGet('category');
        
        if (empty($keyword) && empty($categoryId)) {
            $this->success([]);
        }
        
        $productModel = new Product();
        
        if (!empty($keyword)) {
            $products = $productModel->search($keyword, $categoryId);
        } else {
            $products = $productModel->getAllWithRelations(1);
            if ($categoryId) {
                $products = array_filter($products, function($p) use ($categoryId) {
                    return $p['category_id'] == $categoryId;
                });
            }
        }
        
        // Filter out of stock products
        $products = array_filter($products, function($p) {
            return $p['quantity'] > 0;
        });
        
        $this->success(array_values($products));
    }
    
    /**
     * Hold sale
     */
    public function holdSale() {
        $this->requirePermission('pos');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $cartData = $this->getPost('cart');
        $customerId = $this->getPost('customer_id');
        $notes = $this->getPost('notes');
        
        // Store in session
        if (!isset($_SESSION['held_sales'])) {
            $_SESSION['held_sales'] = [];
        }
        
        $holdId = uniqid();
        $_SESSION['held_sales'][$holdId] = [
            'cart' => $cartData,
            'customer_id' => $customerId,
            'notes' => $notes,
            'held_at' => date('Y-m-d H:i:s')
        ];
        
        $this->success(['hold_id' => $holdId]);
    }
    
    /**
     * Get held sales
     */
    public function getHeldSales() {
        $this->requirePermission('pos');
        
        $heldSales = $_SESSION['held_sales'] ?? [];
        
        // Get customer names
        $customerModel = new Customer();
        foreach ($heldSales as $id => &$sale) {
            if ($sale['customer_id']) {
                $customer = $customerModel->getById($sale['customer_id']);
                $sale['customer_name'] = $customer ? $customer['name'] : 'Walk-in Customer';
            } else {
                $sale['customer_name'] = 'Walk-in Customer';
            }
        }
        
        $this->success($heldSales);
    }
    
    /**
     * Resume held sale
     */
    public function resumeHeldSale($holdId) {
        $this->requirePermission('pos');
        
        if (!isset($_SESSION['held_sales'][$holdId])) {
            $this->error('Held sale not found');
        }
        
        $sale = $_SESSION['held_sales'][$holdId];
        
        // Remove from held sales
        unset($_SESSION['held_sales'][$holdId]);
        
        $this->success($sale);
    }
    
    /**
     * Cancel held sale
     */
    public function cancelHeldSale($holdId) {
        $this->requirePermission('pos');
        
        if (isset($_SESSION['held_sales'][$holdId])) {
            unset($_SESSION['held_sales'][$holdId]);
        }
        
        $this->success();
    }
}
