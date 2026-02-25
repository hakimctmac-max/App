<?php
/**
 * StockPro - Purchase Controller
 */

class PurchaseController extends Controller {
    
    /**
     * List purchases
     */
    public function index() {
        $this->requirePermission('purchases');
        
        $fromDate = $this->getGet('from_date');
        $toDate = $this->getGet('to_date');
        $supplierId = $this->getGet('supplier');
        
        $purchaseModel = new Purchase();
        
        if ($fromDate && $toDate) {
            $purchases = $purchaseModel->getByDateRange($fromDate, $toDate);
        } else {
            $purchases = $purchaseModel->getAllWithInfo();
        }
        
        // Filter by supplier
        if ($supplierId) {
            $purchases = array_filter($purchases, function($p) use ($supplierId) {
                return $p['supplier_id'] == $supplierId;
            });
        }
        
        // Get suppliers for filter
        $supplierModel = new Supplier();
        $suppliers = $supplierModel->getActive();
        
        $this->view('purchases/index', [
            'purchases' => $purchases,
            'suppliers' => $suppliers,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'supplierId' => $supplierId,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Show create form
     */
    public function create() {
        $this->requirePermission('purchases');
        
        $supplierModel = new Supplier();
        $suppliers = $supplierModel->getActive();
        
        $productModel = new Product();
        $products = $productModel->getActive();
        
        $settingModel = new Setting();
        $taxRate = $settingModel->getTaxRate();
        
        $this->view('purchases/create', [
            'suppliers' => $suppliers,
            'products' => $products,
            'taxRate' => $taxRate,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Store purchase
     */
    public function store() {
        $this->requirePermission('purchases');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $supplierId = $this->getPost('supplier_id');
        $items = json_decode($this->getPost('items'), true);
        $subtotal = (float) $this->getPost('subtotal');
        $taxAmount = (float) $this->getPost('tax_amount', 0);
        $discount = (float) $this->getPost('discount', 0);
        $shipping = (float) $this->getPost('shipping', 0);
        $total = (float) $this->getPost('total');
        $paid = (float) $this->getPost('paid', 0);
        $purchaseDate = $this->getPost('purchase_date', date('Y-m-d'));
        $notes = $this->getPost('notes');
        $status = $this->getPost('status', 'pending');
        
        // Validation
        if (empty($supplierId)) {
            $this->error('Please select a supplier');
        }
        
        if (empty($items) || !is_array($items)) {
            $this->error('No items in purchase');
        }
        
        // Prepare purchase data
        $purchaseData = [
            'purchase_number' => (new Purchase())->generatePurchaseNumber(),
            'supplier_id' => $supplierId,
            'user_id' => $_SESSION['user_id'],
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => $total,
            'paid' => $paid,
            'payment_status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'pending'),
            'status' => $status,
            'purchase_date' => $purchaseDate,
            'notes' => $notes
        ];
        
        // Prepare items
        $purchaseItems = [];
        foreach ($items as $item) {
            $purchaseItems[] = [
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $item['tax_rate'],
                'tax_amount' => $item['tax_amount'],
                'total' => $item['total']
            ];
        }
        
        // Handle invoice file upload
        if (isset($_FILES['invoice_file']) && $_FILES['invoice_file']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['invoice_file'], UPLOADS_PATH . '/invoices', ['pdf', 'jpg', 'jpeg', 'png']);
            if ($upload['success']) {
                $purchaseData['invoice_file'] = $upload['filename'];
            }
        }
        
        // Create purchase
        $purchaseModel = new Purchase();
        $purchaseId = $purchaseModel->createWithItems($purchaseData, $purchaseItems);
        
        if ($purchaseId) {
            $this->log('purchase_create', "Created purchase: {$purchaseData['purchase_number']}");
            setFlashMessage(__('purchase_added'), 'success');
            $this->success(['id' => $purchaseId]);
        } else {
            $this->error('Failed to create purchase');
        }
    }
    
    /**
     * View purchase
     */
    public function view($id) {
        $this->requirePermission('purchases');
        
        $purchaseModel = new Purchase();
        $purchase = $purchaseModel->getWithDetails($id);
        
        if (!$purchase) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/purchases.php');
        }
        
        $this->view('purchases/view', [
            'purchase' => $purchase,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Receive purchase
     */
    public function receive($id) {
        $this->requirePermission('purchases');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $purchaseModel = new Purchase();
        
        if ($purchaseModel->receive($id)) {
            $purchase = $purchaseModel->getById($id);
            $this->log('purchase_receive', "Received purchase: {$purchase['purchase_number']}");
            setFlashMessage('Purchase received successfully', 'success');
            $this->success();
        } else {
            $this->error('Failed to receive purchase');
        }
    }
    
    /**
     * Make payment
     */
    public function makePayment($id) {
        $this->requirePermission('purchases');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $amount = (float) $this->getPost('amount');
        $paymentMethod = $this->getPost('payment_method', 'cash');
        $notes = $this->getPost('notes');
        
        if ($amount <= 0) {
            $this->error('Invalid amount');
        }
        
        $purchaseModel = new Purchase();
        
        if ($purchaseModel->makePayment($id, $amount, $paymentMethod, $notes)) {
            $purchase = $purchaseModel->getById($id);
            $this->log('purchase_payment', "Payment of {$amount} for purchase: {$purchase['purchase_number']}");
            setFlashMessage('Payment recorded successfully', 'success');
            $this->success();
        } else {
            $this->error('Failed to record payment');
        }
    }
    
    /**
     * Get purchase statistics (AJAX)
     */
    public function getStatistics() {
        $this->requireAuth();
        
        $fromDate = $this->getGet('from_date', date('Y-m-d'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        $purchaseModel = new Purchase();
        $stats = $purchaseModel->getStatistics($fromDate, $toDate);
        
        $this->success($stats);
    }
}
