<?php
/**
 * StockPro - Expense Controller
 */

class ExpenseController extends Controller {
    
    /**
     * List expenses
     */
    public function index() {
        $this->requirePermission('finance');
        
        $fromDate = $this->getGet('from_date', date('Y-m-01'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        $expenseModel = new Expense();
        $expenses = $expenseModel->getByDateRange($fromDate, $toDate);
        
        // Get categories
        $categories = $expenseModel->getCategories();
        
        // Get expenses by category
        $expensesByCategory = $expenseModel->getByCategory($fromDate, $toDate);
        
        $this->view('expenses/index', [
            'expenses' => $expenses,
            'categories' => $categories,
            'expensesByCategory' => $expensesByCategory,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Store expense
     */
    public function store() {
        $this->requirePermission('finance');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'category' => $this->getPost('category'),
            'description' => $this->getPost('description'),
            'amount' => (float) $this->getPost('amount'),
            'expense_date' => $this->getPost('expense_date', date('Y-m-d')),
            'created_by' => $_SESSION['user_id']
        ];
        
        // Validation
        if (empty($data['category']) || empty($data['description']) || $data['amount'] <= 0) {
            $this->error(__('required_field'));
        }
        
        // Handle receipt upload
        if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['receipt_file'], UPLOADS_PATH . '/receipts');
            if ($upload['success']) {
                $data['receipt_file'] = $upload['filename'];
            }
        }
        
        $expenseModel = new Expense();
        $expenseId = $expenseModel->insert($data);
        
        if ($expenseId) {
            $this->log('expense_create', "Created expense: {$data['description']} - {$data['amount']}");
            setFlashMessage(__('expense_added'), 'success');
            $this->success(['id' => $expenseId]);
        } else {
            $this->error('Failed to create expense');
        }
    }
    
    /**
     * Update expense
     */
    public function update($id) {
        $this->requirePermission('finance');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $expenseModel = new Expense();
        $expense = $expenseModel->getById($id);
        
        if (!$expense) {
            $this->error(__('not_found'));
        }
        
        $data = [
            'category' => $this->getPost('category'),
            'description' => $this->getPost('description'),
            'amount' => (float) $this->getPost('amount'),
            'expense_date' => $this->getPost('expense_date')
        ];
        
        // Validation
        if (empty($data['category']) || empty($data['description']) || $data['amount'] <= 0) {
            $this->error(__('required_field'));
        }
        
        // Handle receipt upload
        if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['receipt_file'], UPLOADS_PATH . '/receipts');
            if ($upload['success']) {
                // Delete old receipt
                if ($expense['receipt_file'] && file_exists(UPLOADS_PATH . '/receipts/' . $expense['receipt_file'])) {
                    unlink(UPLOADS_PATH . '/receipts/' . $expense['receipt_file']);
                }
                $data['receipt_file'] = $upload['filename'];
            }
        }
        
        if ($expenseModel->update($id, $data)) {
            $this->log('expense_update', "Updated expense: {$data['description']}");
            setFlashMessage(__('expense_updated'), 'success');
            $this->success();
        } else {
            $this->error('Failed to update expense');
        }
    }
    
    /**
     * Delete expense
     */
    public function delete($id) {
        $this->requirePermission('finance');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $expenseModel = new Expense();
        $expense = $expenseModel->getById($id);
        
        if (!$expense) {
            $this->error(__('not_found'));
        }
        
        // Delete receipt file
        if ($expense['receipt_file'] && file_exists(UPLOADS_PATH . '/receipts/' . $expense['receipt_file'])) {
            unlink(UPLOADS_PATH . '/receipts/' . $expense['receipt_file']);
        }
        
        if ($expenseModel->delete($id)) {
            $this->log('expense_delete', "Deleted expense: {$expense['description']}");
            setFlashMessage(__('expense_deleted'), 'success');
            $this->success();
        } else {
            $this->error('Failed to delete expense');
        }
    }
    
    /**
     * Get expense categories (AJAX)
     */
    public function getCategories() {
        $this->requireAuth();
        
        $expenseModel = new Expense();
        $categories = $expenseModel->getCategories();
        
        $this->success($categories);
    }
}
