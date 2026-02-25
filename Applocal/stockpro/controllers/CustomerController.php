<?php
/**
 * StockPro - Customer Controller
 */

class CustomerController extends Controller {
    
    /**
     * List customers
     */
    public function index() {
        $this->requirePermission('customers');
        
        $customerModel = new Customer();
        $customers = $customerModel->getActive();
        
        $this->view('customers/index', [
            'customers' => $customers,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Show create form
     */
    public function create() {
        $this->requirePermission('customers');
        
        $this->view('customers/create', ['layout' => 'main']);
    }
    
    /**
     * Store customer
     */
    public function store() {
        $this->requirePermission('customers');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'name' => $this->getPost('name'),
            'email' => $this->getPost('email'),
            'phone' => $this->getPost('phone'),
            'address' => $this->getPost('address'),
            'city' => $this->getPost('city'),
            'country' => $this->getPost('country'),
            'tax_number' => $this->getPost('tax_number'),
            'credit_limit' => (float) $this->getPost('credit_limit', 0),
            'notes' => $this->getPost('notes'),
            'balance' => 0,
            'status' => 1
        ];
        
        if (empty($data['name'])) {
            $this->error(__('required_field'));
        }
        
        $customerModel = new Customer();
        $customerId = $customerModel->insert($data);
        
        if ($customerId) {
            $this->log('customer_create', "Created customer: {$data['name']}");
            setFlashMessage(__('customer_added'), 'success');
            $this->success(['id' => $customerId]);
        } else {
            $this->error('Failed to create customer');
        }
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $this->requirePermission('customers');
        
        $customerModel = new Customer();
        $customer = $customerModel->getWithStats($id);
        
        if (!$customer) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/customers.php');
        }
        
        $this->view('customers/edit', [
            'customer' => $customer,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Update customer
     */
    public function update($id) {
        $this->requirePermission('customers');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $customerModel = new Customer();
        $customer = $customerModel->getById($id);
        
        if (!$customer) {
            $this->error(__('not_found'));
        }
        
        $data = [
            'name' => $this->getPost('name'),
            'email' => $this->getPost('email'),
            'phone' => $this->getPost('phone'),
            'address' => $this->getPost('address'),
            'city' => $this->getPost('city'),
            'country' => $this->getPost('country'),
            'tax_number' => $this->getPost('tax_number'),
            'credit_limit' => (float) $this->getPost('credit_limit', 0),
            'notes' => $this->getPost('notes')
        ];
        
        if (empty($data['name'])) {
            $this->error(__('required_field'));
        }
        
        if ($customerModel->update($id, $data)) {
            $this->log('customer_update', "Updated customer: {$data['name']}");
            setFlashMessage(__('customer_updated'), 'success');
            $this->success();
        } else {
            $this->error('Failed to update customer');
        }
    }
    
    /**
     * Delete customer
     */
    public function delete($id) {
        $this->requirePermission('customers');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $customerModel = new Customer();
        $customer = $customerModel->getById($id);
        
        if (!$customer) {
            $this->error(__('not_found'));
        }
        
        // Soft delete
        if ($customerModel->update($id, ['status' => 0])) {
            $this->log('customer_delete', "Deleted customer: {$customer['name']}");
            setFlashMessage(__('customer_deleted'), 'success');
            $this->success();
        } else {
            $this->error('Failed to delete customer');
        }
    }
    
    /**
     * View customer details
     */
    public function view($id) {
        $this->requirePermission('customers');
        
        $customerModel = new Customer();
        $customer = $customerModel->getWithStats($id);
        
        if (!$customer) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/customers.php');
        }
        
        // Get sales history
        $sales = $customerModel->getSalesHistory($id);
        
        // Get payment history
        $payments = $customerModel->getPaymentHistory($id);
        
        $this->view('customers/view', [
            'customer' => $customer,
            'sales' => $sales,
            'payments' => $payments,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Make payment
     */
    public function makePayment($id) {
        $this->requirePermission('customers');
        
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
        
        $customerModel = new Customer();
        $customer = $customerModel->getById($id);
        
        if (!$customer) {
            $this->error(__('not_found'));
        }
        
        // Update customer balance
        if ($customerModel->updateBalance($id, -$amount)) {
            // Record payment
            $paymentModel = new Payment();
            $paymentModel->insert([
                'reference_type' => 'customer',
                'reference_id' => $id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'notes' => $notes,
                'created_by' => $_SESSION['user_id']
            ]);
            
            $this->log('customer_payment', "Payment of {$amount} from customer: {$customer['name']}");
            setFlashMessage('Payment recorded successfully', 'success');
            $this->success();
        } else {
            $this->error('Failed to record payment');
        }
    }
    
    /**
     * Print statement
     */
    public function printStatement($id) {
        $this->requirePermission('customers');
        
        $fromDate = $this->getGet('from_date', date('Y-m-01'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        $customerModel = new Customer();
        $customer = $customerModel->getById($id);
        
        if (!$customer) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/customers.php');
        }
        
        $statement = $customerModel->getStatement($id, $fromDate, $toDate);
        
        $settingModel = new Setting();
        $company = $settingModel->getCompanyInfo();
        
        $this->view('customers/statement', [
            'customer' => $customer,
            'statement' => $statement,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'company' => $company,
            'layout' => false
        ]);
    }
    
    /**
     * Search customers (AJAX)
     */
    public function search() {
        $this->requireAuth();
        
        $keyword = $this->getGet('q');
        
        if (empty($keyword) || strlen($keyword) < 2) {
            $this->success([]);
        }
        
        $customerModel = new Customer();
        $customers = $customerModel->search($keyword);
        
        $this->success($customers);
    }
    
    /**
     * Get customers (AJAX)
     */
    public function getAll() {
        $this->requireAuth();
        
        $customerModel = new Customer();
        $customers = $customerModel->getActive();
        
        $this->success($customers);
    }
}
