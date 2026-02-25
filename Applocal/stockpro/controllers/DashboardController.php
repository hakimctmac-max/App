<?php
/**
 * StockPro - Dashboard Controller
 */

class DashboardController extends Controller {
    
    /**
     * Show dashboard
     */
    public function index() {
        $this->requireAuth();
        
        // Get statistics
        $stats = $this->getDashboardStats();
        
        // Get recent sales
        $saleModel = new Sale();
        $recentSales = $saleModel->getAllWithInfo('completed', 10);
        
        // Get top products
        $productModel = new Product();
        $topProducts = $productModel->getTopSelling(5);
        
        // Get low stock products
        $lowStock = $productModel->getLowStock();
        
        // Get daily sales for chart (last 30 days)
        $dailySales = $saleModel->getDailySales(30);
        
        $this->view('dashboard/index', [
            'stats' => $stats,
            'recentSales' => $recentSales,
            'topProducts' => $topProducts,
            'lowStock' => $lowStock,
            'dailySales' => $dailySales,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Get dashboard statistics
     */
    private function getDashboardStats() {
        $stats = [];
        
        // Today's date
        $today = date('Y-m-d');
        $thisMonth = date('Y-m-01');
        
        // Sales Model
        $saleModel = new Sale();
        $todaySales = $saleModel->getStatistics($today, $today);
        $monthSales = $saleModel->getStatistics($thisMonth, $today);
        
        $stats['today_revenue'] = $todaySales['total'];
        $stats['today_profit'] = $todaySales['profit'];
        $stats['today_sales_count'] = $todaySales['count'];
        
        $stats['month_revenue'] = $monthSales['total'];
        $stats['month_profit'] = $monthSales['profit'];
        
        // Product Model
        $productModel = new Product();
        $productStats = $productModel->getStatistics();
        
        $stats['total_products'] = $productStats['total'];
        $stats['low_stock_count'] = $productStats['low_stock'];
        $stats['out_of_stock_count'] = $productStats['out_of_stock'];
        $stats['stock_value'] = $productStats['stock_value'];
        
        // Purchase Model
        $purchaseModel = new Purchase();
        $todayPurchases = $purchaseModel->getStatistics($today, $today);
        $stats['today_purchases'] = $todayPurchases['total'];
        
        // Expense Model
        $expenseModel = new Expense();
        $stats['today_expenses'] = $expenseModel->getTotal($today, $today);
        
        // Customer count
        $customerModel = new Customer();
        $stats['total_customers'] = $customerModel->count(['status' => 1]);
        
        // Supplier count
        $supplierModel = new Supplier();
        $stats['total_suppliers'] = $supplierModel->count(['status' => 1]);
        
        return $stats;
    }
    
    /**
     * Get dashboard data via AJAX
     */
    public function getData() {
        $this->requireAuth();
        
        $period = $this->getGet('period', 'today');
        
        $fromDate = $toDate = date('Y-m-d');
        
        switch ($period) {
            case 'yesterday':
                $fromDate = $toDate = date('Y-m-d', strtotime('-1 day'));
                break;
            case 'week':
                $fromDate = date('Y-m-d', strtotime('-7 days'));
                break;
            case 'month':
                $fromDate = date('Y-m-01');
                break;
            case 'year':
                $fromDate = date('Y-01-01');
                break;
        }
        
        $saleModel = new Sale();
        $sales = $saleModel->getStatistics($fromDate, $toDate);
        
        $this->success([
            'revenue' => $sales['total'],
            'profit' => $sales['profit'],
            'sales_count' => $sales['count'],
            'period' => $period
        ]);
    }
    
    /**
     * Get chart data
     */
    public function getChartData() {
        $this->requireAuth();
        
        $type = $this->getGet('type', 'sales');
        $days = (int) $this->getGet('days', 30);
        
        $data = [];
        
        if ($type === 'sales') {
            $saleModel = new Sale();
            $dailySales = $saleModel->getDailySales($days);
            
            $labels = [];
            $revenue = [];
            $profit = [];
            
            foreach ($dailySales as $sale) {
                $labels[] = date('M d', strtotime($sale['date']));
                $revenue[] = (float) $sale['total'];
                $profit[] = (float) $sale['profit'];
            }
            
            $data = [
                'labels' => $labels,
                'datasets' => [
                    [
                        'label' => __('revenue'),
                        'data' => $revenue,
                        'borderColor' => '#4e73df',
                        'backgroundColor' => 'rgba(78, 115, 223, 0.05)',
                        'fill' => true
                    ],
                    [
                        'label' => __('profit'),
                        'data' => $profit,
                        'borderColor' => '#1cc88a',
                        'backgroundColor' => 'rgba(28, 200, 138, 0.05)',
                        'fill' => true
                    ]
                ]
            ];
        }
        
        $this->success($data);
    }
}
