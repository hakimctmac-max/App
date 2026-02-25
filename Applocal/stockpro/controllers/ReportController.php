<?php
/**
 * StockPro - Report Controller
 */

class ReportController extends Controller {
    
    /**
     * Sales report
     */
    public function sales() {
        $this->requirePermission('reports');
        
        $fromDate = $this->getGet('from_date', date('Y-m-01'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        $saleModel = new Sale();
        $sales = $saleModel->getByDateRange($fromDate, $toDate);
        
        // Calculate totals
        $totalSales = array_sum(array_column($sales, 'total'));
        $totalPaid = array_sum(array_column($sales, 'paid'));
        $totalDue = $totalSales - $totalPaid;
        
        $this->view('reports/sales', [
            'sales' => $sales,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'totalSales' => $totalSales,
            'totalPaid' => $totalPaid,
            'totalDue' => $totalDue,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Inventory report
     */
    public function inventory() {
        $this->requirePermission('reports');
        
        $productModel = new Product();
        
        $products = $productModel->getAllWithRelations(1);
        $lowStock = $productModel->getLowStock();
        $outOfStock = $productModel->getOutOfStock();
        
        $stockValue = $productModel->getStockValue();
        
        $this->view('reports/inventory', [
            'products' => $products,
            'lowStock' => $lowStock,
            'outOfStock' => $outOfStock,
            'stockValue' => $stockValue,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Financial report
     */
    public function financial() {
        $this->requirePermission('reports');
        
        $fromDate = $this->getGet('from_date', date('Y-m-01'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        $saleModel = new Sale();
        $sales = $saleModel->getStatistics($fromDate, $toDate);
        
        $purchaseModel = new Purchase();
        $purchases = $purchaseModel->getStatistics($fromDate, $toDate);
        
        $expenseModel = new Expense();
        $expenses = $expenseModel->getTotal($fromDate, $toDate);
        
        // Calculate profit/loss
        $grossProfit = $sales['profit'];
        $netProfit = $grossProfit - $expenses;
        
        $this->view('reports/financial', [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'sales' => $sales,
            'purchases' => $purchases,
            'expenses' => $expenses,
            'grossProfit' => $grossProfit,
            'netProfit' => $netProfit,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Profit report
     */
    public function profit() {
        $this->requirePermission('view_profit');
        
        $fromDate = $this->getGet('from_date', date('Y-m-01'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        $saleModel = new Sale();
        $sales = $saleModel->getByDateRange($fromDate, $toDate);
        
        // Calculate daily profit
        $dailyProfit = [];
        foreach ($sales as $sale) {
            $date = date('Y-m-d', strtotime($sale['created_at']));
            if (!isset($dailyProfit[$date])) {
                $dailyProfit[$date] = ['sales' => 0, 'profit' => 0];
            }
            $dailyProfit[$date]['sales'] += $sale['total'];
            
            // Calculate profit from items
            $saleDetails = $saleModel->getWithDetails($sale['id']);
            foreach ($saleDetails['items'] as $item) {
                $dailyProfit[$date]['profit'] += $item['profit'];
            }
        }
        
        $this->view('reports/profit', [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'dailyProfit' => $dailyProfit,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Export report to CSV
     */
    public function export($type) {
        $this->requirePermission('reports');
        
        $fromDate = $this->getGet('from_date', date('Y-m-01'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename={$type}_report_" . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        switch ($type) {
            case 'sales':
                $this->exportSalesReport($output, $fromDate, $toDate);
                break;
            case 'inventory':
                $this->exportInventoryReport($output);
                break;
            default:
                $this->error('Invalid report type');
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Export sales report
     */
    private function exportSalesReport($output, $fromDate, $toDate) {
        $saleModel = new Sale();
        $sales = $saleModel->getByDateRange($fromDate, $toDate);
        
        fputcsv($output, ['Date', 'Invoice', 'Customer', 'Seller', 'Subtotal', 'Tax', 'Discount', 'Total', 'Paid', 'Status']);
        
        foreach ($sales as $sale) {
            fputcsv($output, [
                $sale['created_at'],
                $sale['invoice_number'],
                $sale['customer_name'] ?? 'Walk-in',
                $sale['seller_name'],
                $sale['subtotal'],
                $sale['tax_amount'],
                $sale['discount'],
                $sale['total'],
                $sale['paid'],
                $sale['status']
            ]);
        }
    }
    
    /**
     * Export inventory report
     */
    private function exportInventoryReport($output) {
        $productModel = new Product();
        $products = $productModel->getAllWithRelations(1);
        
        fputcsv($output, ['SKU', 'Name', 'Category', 'Purchase Price', 'Selling Price', 'Quantity', 'Stock Value']);
        
        foreach ($products as $product) {
            fputcsv($output, [
                $product['sku'],
                $product['name'],
                $product['category_name'],
                $product['purchase_price'],
                $product['selling_price'],
                $product['quantity'],
                $product['quantity'] * $product['purchase_price']
            ]);
        }
    }
    
    /**
     * Generate PDF report
     */
    public function pdf($type) {
        $this->requirePermission('reports');
        
        $fromDate = $this->getGet('from_date', date('Y-m-01'));
        $toDate = $this->getGet('to_date', date('Y-m-d'));
        
        // Get company info
        $settingModel = new Setting();
        $company = $settingModel->getCompanyInfo();
        
        // This is a placeholder - implement with FPDF or TCPDF
        $filename = "{$type}_report_" . date('Y-m-d') . '.pdf';
        
        header('Content-Type: application/pdf');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        
        echo "PDF generation requires FPDF or TCPDF library installation";
        exit;
    }
}
