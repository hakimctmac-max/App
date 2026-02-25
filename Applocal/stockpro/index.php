<?php
/**
 * StockPro - Main Entry Point
 * Professional Stock & Sales Management System
 */

define('STOCKPRO', true);

// Load configuration
require_once __DIR__ . '/config/config.php';

// Check if system is installed
if (!file_exists(__DIR__ . '/.installed') && !file_exists(__DIR__ . '/install/installing')) {
    redirect(APP_URL . '/install/install.php');
}

// Route to appropriate controller
$route = $_GET['route'] ?? 'dashboard';
$action = $_GET['action'] ?? 'index';
$id = $_GET['id'] ?? null;

try {
    switch ($route) {
        case 'login':
            $controller = new AuthController();
            $controller->login();
            break;
            
        case 'logout':
            $controller = new AuthController();
            $controller->logout();
            break;
            
        case 'dashboard':
            $controller = new DashboardController();
            $controller->index();
            break;
            
        case 'products':
            $controller = new ProductController();
            if ($action === 'create') {
                $controller->create();
            } elseif ($action === 'store') {
                $controller->store();
            } elseif ($action === 'edit' && $id) {
                $controller->edit($id);
            } elseif ($action === 'update' && $id) {
                $controller->update($id);
            } elseif ($action === 'delete' && $id) {
                $controller->delete($id);
            } elseif ($action === 'view' && $id) {
                $controller->view($id);
            } elseif ($action === 'search') {
                $controller->search();
            } elseif ($action === 'barcode') {
                $controller->getByBarcode();
            } elseif ($action === 'export') {
                $controller->export();
            } else {
                $controller->index();
            }
            break;
            
        case 'categories':
            $controller = new CategoryController();
            if ($action === 'store') {
                $controller->store();
            } elseif ($action === 'update' && $id) {
                $controller->update($id);
            } elseif ($action === 'delete' && $id) {
                $controller->delete($id);
            } elseif ($action === 'get') {
                $controller->getAll();
            } else {
                $controller->index();
            }
            break;
            
        case 'suppliers':
            $controller = new SupplierController();
            if ($action === 'create') {
                $controller->create();
            } elseif ($action === 'store') {
                $controller->store();
            } elseif ($action === 'edit' && $id) {
                $controller->edit($id);
            } elseif ($action === 'update' && $id) {
                $controller->update($id);
            } elseif ($action === 'delete' && $id) {
                $controller->delete($id);
            } elseif ($action === 'view' && $id) {
                $controller->view($id);
            } elseif ($action === 'payment' && $id) {
                $controller->makePayment($id);
            } elseif ($action === 'search') {
                $controller->search();
            } else {
                $controller->index();
            }
            break;
            
        case 'customers':
            $controller = new CustomerController();
            if ($action === 'create') {
                $controller->create();
            } elseif ($action === 'store') {
                $controller->store();
            } elseif ($action === 'edit' && $id) {
                $controller->edit($id);
            } elseif ($action === 'update' && $id) {
                $controller->update($id);
            } elseif ($action === 'delete' && $id) {
                $controller->delete($id);
            } elseif ($action === 'view' && $id) {
                $controller->view($id);
            } elseif ($action === 'payment' && $id) {
                $controller->makePayment($id);
            } elseif ($action === 'statement' && $id) {
                $controller->printStatement($id);
            } elseif ($action === 'search') {
                $controller->search();
            } else {
                $controller->index();
            }
            break;
            
        case 'pos':
            $controller = new POSController();
            if ($action === 'process') {
                $controller->process();
            } elseif ($action === 'receipt' && $id) {
                $controller->receipt($id);
            } elseif ($action === 'print' && $id) {
                $controller->printReceipt($id);
            } elseif ($action === 'scan') {
                $controller->scanBarcode();
            } elseif ($action === 'search') {
                $controller->searchProducts();
            } elseif ($action === 'hold') {
                $controller->holdSale();
            } elseif ($action === 'held') {
                $controller->getHeldSales();
            } elseif ($action === 'resume') {
                $controller->resumeHeldSale($id);
            } elseif ($action === 'cancel_hold') {
                $controller->cancelHeldSale($id);
            } else {
                $controller->index();
            }
            break;
            
        case 'sales':
            $controller = new SaleController();
            if ($action === 'view' && $id) {
                $controller->view($id);
            } elseif ($action === 'cancel' && $id) {
                $controller->cancel($id);
            } elseif ($action === 'print' && $id) {
                $controller->printInvoice($id);
            } elseif ($action === 'download' && $id) {
                $controller->downloadInvoice($id);
            } elseif ($action === 'stats') {
                $controller->getStatistics();
            } else {
                $controller->index();
            }
            break;
            
        case 'purchases':
            $controller = new PurchaseController();
            if ($action === 'create') {
                $controller->create();
            } elseif ($action === 'store') {
                $controller->store();
            } elseif ($action === 'view' && $id) {
                $controller->view($id);
            } elseif ($action === 'receive' && $id) {
                $controller->receive($id);
            } elseif ($action === 'payment' && $id) {
                $controller->makePayment($id);
            } elseif ($action === 'stats') {
                $controller->getStatistics();
            } else {
                $controller->index();
            }
            break;
            
        case 'expenses':
            $controller = new ExpenseController();
            if ($action === 'store') {
                $controller->store();
            } elseif ($action === 'update' && $id) {
                $controller->update($id);
            } elseif ($action === 'delete' && $id) {
                $controller->delete($id);
            } elseif ($action === 'categories') {
                $controller->getCategories();
            } else {
                $controller->index();
            }
            break;
            
        case 'reports':
            $controller = new ReportController();
            if ($action === 'sales') {
                $controller->sales();
            } elseif ($action === 'inventory') {
                $controller->inventory();
            } elseif ($action === 'financial') {
                $controller->financial();
            } elseif ($action === 'profit') {
                $controller->profit();
            } elseif ($action === 'export') {
                $controller->export($id);
            } elseif ($action === 'pdf') {
                $controller->pdf($id);
            } else {
                $controller->sales();
            }
            break;
            
        case 'users':
            $controller = new UserController();
            if ($action === 'create') {
                $controller->create();
            } elseif ($action === 'store') {
                $controller->store();
            } elseif ($action === 'edit' && $id) {
                $controller->edit($id);
            } elseif ($action === 'update' && $id) {
                $controller->update($id);
            } elseif ($action === 'delete' && $id) {
                $controller->delete($id);
            } elseif ($action === 'view' && $id) {
                $controller->view($id);
            } elseif ($action === 'toggle' && $id) {
                $controller->toggleStatus($id);
            } else {
                $controller->index();
            }
            break;
            
        case 'settings':
            $controller = new SettingController();
            if ($action === 'general') {
                $controller->updateGeneral();
            } elseif ($action === 'tax') {
                $controller->updateTax();
            } elseif ($action === 'receipt') {
                $controller->updateReceipt();
            } elseif ($action === 'backup') {
                $controller->backup();
            } elseif ($action === 'restore') {
                $controller->restore();
            } elseif ($action === 'theme') {
                $controller->changeTheme();
            } elseif ($action === 'get') {
                $controller->getSettings();
            } else {
                $controller->index();
            }
            break;
            
        case 'profile':
            $controller = new AuthController();
            if ($action === 'update') {
                $controller->updateProfile();
            } elseif ($action === 'password') {
                $controller->changePassword();
            } else {
                $controller->profile();
            }
            break;
            
        case 'api':
            // API routes
            header('Content-Type: application/json');
            
            if ($action === 'dashboard') {
                $controller = new DashboardController();
                if ($id === 'data') {
                    $controller->getData();
                } elseif ($id === 'chart') {
                    $controller->getChartData();
                }
            }
            break;
            
        default:
            // 404 page
            http_response_code(404);
            echo '<h1>404 - Page Not Found</h1>';
            break;
    }
} catch (Exception $e) {
    error_log("StockPro Error: " . $e->getMessage());
    
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    } else {
        echo '<h1>Error</h1>';
        echo '<p>' . clean($e->getMessage()) . '</p>';
    }
}
