<?php
/**
 * StockPro - Sale Controller
 */

class SaleController extends Controller {
    
    /**
     * List sales
     */
    public function index() {
        $this->requirePermission('sales');
        
        $page = (int) $this->getGet('page', 1);
        $fromDate = $this->getGet('from_date');
        $toDate = $this->getGet('to_date');
        $customerId = $this->getGet('customer');
        
        $saleModel = new Sale();
        
        if ($fromDate && $toDate) {
            $sales = $saleModel->getByDateRange($fromDate, $toDate);
        } else {
            $sales = $saleModel->getAllWithInfo();
        }
        
        // Filter by customer
        if ($customerId) {
            $sales = array_filter($sales, function($s) use ($customerId) {
                return $s['customer_id'] == $customerId;
            });
        }
        
        // Get customers for filter
        $customerModel = new Customer();
        $customers = $customerModel->getActive();
        
        $this->view('sales/index', [
            'sales' => $sales,
            'customers' => $customers,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'customerId' => $customerId,
            'layout' => 'main'
        ]);
    }
    
    /**
     * View sale
     */
    public function view($id) {
        $this->requirePermission('sales');
        
        $saleModel = new Sale();
        $sale = $saleModel->getWithDetails($id);
        
        if (!$sale) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/sales.php');
        }
        
        // Check if seller can view own sales only
        if (hasRole('seller') && $sale['user_id'] != $_SESSION['user_id']) {
            setFlashMessage(__('access_denied'), 'error');
            redirect(APP_URL . '/sales.php');
        }
        
        // Get company info for invoice
        $settingModel = new Setting();
        $company = $settingModel->getCompanyInfo();
        
        $this->view('sales/view', [
            'sale' => $sale,
            'company' => $company,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Cancel sale
     */
    public function cancel($id) {
        $this->requirePermission('sales');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $saleModel = new Sale();
        $sale = $saleModel->getById($id);
        
        if (!$sale) {
            $this->error(__('not_found'));
        }
        
        // Check if seller can cancel own sales only
        if (hasRole('seller') && $sale['user_id'] != $_SESSION['user_id']) {
            $this->error(__('access_denied'));
        }
        
        if ($saleModel->cancel($id)) {
            $this->log('sale_cancel', "Cancelled sale: {$sale['invoice_number']}");
            setFlashMessage(__('sale_cancelled'), 'success');
            $this->success();
        } else {
            $this->error('Failed to cancel sale');
        }
    }
    
    /**
     * Print invoice
     */
    public function printInvoice($id) {
        $this->requirePermission('sales');
        
        $saleModel = new Sale();
        $sale = $saleModel->getWithDetails($id);
        
        if (!$sale) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/sales.php');
        }
        
        // Get company info
        $settingModel = new Setting();
        $company = $settingModel->getCompanyInfo();
        
        $this->view('sales/print_invoice', [
            'sale' => $sale,
            'company' => $company,
            'layout' => false
        ]);
    }
    
    /**
     * Download invoice as PDF
     */
    public function downloadInvoice($id) {
        $this->requirePermission('sales');
        
        $saleModel = new Sale();
        $sale = $saleModel->getWithDetails($id);
        
        if (!$sale) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/sales.php');
        }
        
        // Get company info
        $settingModel = new Setting();
        $company = $settingModel->getCompanyInfo();
        
        // Generate PDF (requires FPDF or TCPDF library)
        // This is a placeholder - implement with your preferred PDF library
        $filename = "Invoice_{$sale['invoice_number']}.pdf";
        
        header('Content-Type: application/pdf');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        
        // PDF generation code here
        echo "PDF generation requires FPDF or TCPDF library installation";
        exit;
    }
    
    /**
     * Get sales statistics (AJAX)
     */
    public function getStatistics() {
        $this->requireAuth();
        
        $fromDate = $this->getGet('from_date', date('Y-m-d'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        $saleModel = new Sale();
        $stats = $saleModel->getStatistics($fromDate, $toDate);
        
        $this->success($stats);
    }
}
