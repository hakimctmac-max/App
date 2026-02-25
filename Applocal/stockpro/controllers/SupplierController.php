<?php
/**
 * StockPro - Supplier Controller
 */

class SupplierController extends Controller {
    
    /**
     * List suppliers
     */
    public function index() {
        $this->requirePermission('suppliers');
        
        $supplierModel = new Supplier();
        $suppliers = $supplierModel->getActive();
        
        $this->view('suppliers/index', [
            'suppliers' => $suppliers,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Show create form
     */
    public function create() {
        $this->requirePermission('suppliers');
        
        $this->view('suppliers/create', ['layout' => 'main']);
    }
    
    /**
     * Store supplier
     */
    public function store() {
        $this->requirePermission('suppliers');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'name' => $this->getPost('name'),
            'contact_person' => $this->getPost('contact_person'),
            'email' => $this->getPost('email'),
            'phone' => $this->getPost('phone'),
            'address' => $this->getPost('address'),
            'city' => $this->getPost('city'),
            'country' => $this->getPost('country'),
            'tax_number' => $this->getPost('tax_number'),
            'notes' => $this->getPost('notes'),
            'balance' => 0,
            'status' => 1
        ];
        
        if (empty($data['name'])) {
            $this->error(__('required_field'));
        }
        
        $supplierModel = new Supplier();
        $supplierId = $supplierModel->insert($data);
        
        if ($supplierId) {
            $this->log('supplier_create', "Created supplier: {$data['name']}");
            setFlashMessage(__('supplier_added'), 'success');
            $this->success(['id' => $supplierId]);
        } else {
            $this->error('Failed to create supplier');
        }
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $this->requirePermission('suppliers');
        
        $supplierModel = new Supplier();
        $supplier = $supplierModel->getWithStats($id);
        
        if (!$supplier) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/suppliers.php');
        }
        
        $this->view('suppliers/edit', [
            'supplier' => $supplier,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Update supplier
     */
    public function update($id) {
        $this->requirePermission('suppliers');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $supplierModel = new Supplier();
        $supplier = $supplierModel->getById($id);
        
        if (!$supplier) {
            $this->error(__('not_found'));
        }
        
        $data = [
            'name' => $this->getPost('name'),
            'contact_person' => $this->getPost('contact_person'),
            'email' => $this->getPost('email'),
            'phone' => $this->getPost('phone'),
            'address' => $this->getPost('address'),
            'city' => $this->getPost('city'),
            'country' => $this->getPost('country'),
            'tax_number' => $this->getPost('tax_number'),
            'notes' => $this->getPost('notes')
        ];
        
        if (empty($data['name'])) {
            $this->error(__('required_field'));
        }
        
        if ($supplierModel->update($id, $data)) {
            $this->log('supplier_update', "Updated supplier: {$data['name']}");
            setFlashMessage(__('supplier_updated'), 'success');
            $this->success();
        } else {
            $this->error('Failed to update supplier');
        }
    }
    
    /**
     * Delete supplier
     */
    public function delete($id) {
        $this->requirePermission('suppliers');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $supplierModel = new Supplier();
        $supplier = $supplierModel->getById($id);
        
        if (!$supplier) {
            $this->error(__('not_found'));
        }
        
        // Soft delete
        if ($supplierModel->update($id, ['status' => 0])) {
            $this->log('supplier_delete', "Deleted supplier: {$supplier['name']}");
            setFlashMessage(__('supplier_deleted'), 'success');
            $this->success();
        } else {
            $this->error('Failed to delete supplier');
        }
    }
    
    /**
     * View supplier details
     */
    public function view($id) {
        $this->requirePermission('suppliers');
        
        $supplierModel = new Supplier();
        $supplier = $supplierModel->getWithStats($id);
        
        if (!$supplier) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/suppliers.php');
        }
        
        // Get purchase history
        $purchases = $supplierModel->getPurchaseHistory($id);
        
        // Get payment history
        $payments = $supplierModel->getPaymentHistory($id);
        
        $this->view('suppliers/view', [
            'supplier' => $supplier,
            'purchases' => $purchases,
            'payments' => $payments,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Make payment
     */
    public function makePayment($id) {
        $this->requirePermission('suppliers');
        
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
        
        $supplierModel = new Supplier();
        $supplier = $supplierModel->getById($id);
        
        if (!$supplier) {
            $this->error(__('not_found'));
        }
        
        // Update supplier balance
        if ($supplierModel->updateBalance($id, -$amount)) {
            // Record payment
            $paymentModel = new Payment();
            $paymentModel->insert([
                'reference_type' => 'supplier',
                'reference_id' => $id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'notes' => $notes,
                'created_by' => $_SESSION['user_id']
            ]);
            
            $this->log('supplier_payment', "Payment of {$amount} to supplier: {$supplier['name']}");
            setFlashMessage('Payment recorded successfully', 'success');
            $this->success();
        } else {
            $this->error('Failed to record payment');
        }
    }
    
    /**
     * Search suppliers (AJAX)
     */
    public function search() {
        $this->requireAuth();
        
        $keyword = $this->getGet('q');
        
        if (empty($keyword) || strlen($keyword) < 2) {
            $this->success([]);
        }
        
        $supplierModel = new Supplier();
        $suppliers = $supplierModel->search($keyword);
        
        $this->success($suppliers);
    }
    
    /**
     * Get suppliers (AJAX)
     */
    public function getAll() {
        $this->requireAuth();
        
        $supplierModel = new Supplier();
        $suppliers = $supplierModel->getActive();
        
        $this->success($suppliers);
    }
}
