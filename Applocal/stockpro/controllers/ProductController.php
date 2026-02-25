<?php
/**
 * StockPro - Product Controller
 */

class ProductController extends Controller {
    
    /**
     * List products
     */
    public function index() {
        $this->requirePermission('products');
        
        $page = (int) $this->getGet('page', 1);
        $search = $this->getGet('search');
        $categoryId = $this->getGet('category');
        $stockStatus = $this->getGet('stock');
        
        $productModel = new Product();
        
        // Build query conditions
        $conditions = ['status' => 1];
        
        if ($search) {
            $products = $productModel->search($search, $categoryId);
        } else {
            $products = $productModel->getAllWithRelations(1);
        }
        
        // Filter by stock status
        if ($stockStatus) {
            $products = array_filter($products, function($p) use ($stockStatus) {
                if ($stockStatus === 'low') {
                    return $p['quantity'] <= $p['min_stock_alert'] && $p['quantity'] > 0;
                } elseif ($stockStatus === 'out') {
                    return $p['quantity'] == 0;
                }
                return true;
            });
        }
        
        // Get categories for filter
        $categoryModel = new Category();
        $categories = $categoryModel->getActive();
        
        // Get statistics
        $stats = $productModel->getStatistics();
        
        $this->view('products/index', [
            'products' => $products,
            'categories' => $categories,
            'stats' => $stats,
            'search' => $search,
            'categoryId' => $categoryId,
            'stockStatus' => $stockStatus,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Show create form
     */
    public function create() {
        $this->requirePermission('products');
        
        $categoryModel = new Category();
        $categories = $categoryModel->getActive();
        
        $supplierModel = new Supplier();
        $suppliers = $supplierModel->getActive();
        
        $this->view('products/create', [
            'categories' => $categories,
            'suppliers' => $suppliers,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Store product
     */
    public function store() {
        $this->requirePermission('products');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'sku' => $this->getPost('sku') ?: generateSKU(),
            'barcode' => $this->getPost('barcode') ?: generateBarcode(),
            'name' => $this->getPost('name'),
            'name_ar' => $this->getPost('name_ar'),
            'description' => $this->getPost('description'),
            'category_id' => $this->getPost('category_id') ?: null,
            'supplier_id' => $this->getPost('supplier_id') ?: null,
            'purchase_price' => (float) $this->getPost('purchase_price', 0),
            'selling_price' => (float) $this->getPost('selling_price', 0),
            'tax_rate' => (float) $this->getPost('tax_rate', 0),
            'quantity' => (int) $this->getPost('quantity', 0),
            'min_stock_alert' => (int) $this->getPost('min_stock_alert', 5),
            'unit' => $this->getPost('unit', 'piece'),
            'expiry_date' => $this->getPost('expiry_date') ?: null,
            'status' => 1
        ];
        
        // Validation
        if (empty($data['name'])) {
            $this->error(__('required_field'));
        }
        
        if ($data['selling_price'] <= 0) {
            $this->error(__('invalid_price'));
        }
        
        $productModel = new Product();
        
        // Check SKU uniqueness
        if ($productModel->skuExists($data['sku'])) {
            $this->error('SKU already exists');
        }
        
        // Check barcode uniqueness
        if ($data['barcode'] && $productModel->barcodeExists($data['barcode'])) {
            $this->error('Barcode already exists');
        }
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], UPLOADS_PATH . '/products');
            if ($upload['success']) {
                $data['image'] = $upload['filename'];
            }
        }
        
        $productId = $productModel->insert($data);
        
        if ($productId) {
            // Log stock movement if initial quantity > 0
            if ($data['quantity'] > 0) {
                $stockMovement = new StockMovement();
                $stockMovement->insert([
                    'product_id' => $productId,
                    'type' => 'in',
                    'quantity' => $data['quantity'],
                    'previous_quantity' => 0,
                    'new_quantity' => $data['quantity'],
                    'reference_type' => 'adjustment',
                    'notes' => 'Initial stock',
                    'created_by' => $_SESSION['user_id']
                ]);
            }
            
            $this->log('product_create', "Created product: {$data['name']}");
            setFlashMessage(__('product_added'), 'success');
            $this->success(['id' => $productId]);
        } else {
            $this->error('Failed to create product');
        }
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $this->requirePermission('products');
        
        $productModel = new Product();
        $product = $productModel->getWithRelations($id);
        
        if (!$product) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/products.php');
        }
        
        $categoryModel = new Category();
        $categories = $categoryModel->getActive();
        
        $supplierModel = new Supplier();
        $suppliers = $supplierModel->getActive();
        
        $this->view('products/edit', [
            'product' => $product,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Update product
     */
    public function update($id) {
        $this->requirePermission('products');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $productModel = new Product();
        $product = $productModel->getById($id);
        
        if (!$product) {
            $this->error(__('not_found'));
        }
        
        $data = [
            'sku' => $this->getPost('sku'),
            'barcode' => $this->getPost('barcode'),
            'name' => $this->getPost('name'),
            'name_ar' => $this->getPost('name_ar'),
            'description' => $this->getPost('description'),
            'category_id' => $this->getPost('category_id') ?: null,
            'supplier_id' => $this->getPost('supplier_id') ?: null,
            'purchase_price' => (float) $this->getPost('purchase_price', 0),
            'selling_price' => (float) $this->getPost('selling_price', 0),
            'tax_rate' => (float) $this->getPost('tax_rate', 0),
            'min_stock_alert' => (int) $this->getPost('min_stock_alert', 5),
            'unit' => $this->getPost('unit', 'piece'),
            'expiry_date' => $this->getPost('expiry_date') ?: null
        ];
        
        // Validation
        if (empty($data['name'])) {
            $this->error(__('required_field'));
        }
        
        // Check SKU uniqueness
        if ($data['sku'] !== $product['sku'] && $productModel->skuExists($data['sku'], $id)) {
            $this->error('SKU already exists');
        }
        
        // Check barcode uniqueness
        if ($data['barcode'] && $data['barcode'] !== $product['barcode'] && $productModel->barcodeExists($data['barcode'], $id)) {
            $this->error('Barcode already exists');
        }
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], UPLOADS_PATH . '/products');
            if ($upload['success']) {
                // Delete old image
                if ($product['image'] && file_exists(UPLOADS_PATH . '/products/' . $product['image'])) {
                    unlink(UPLOADS_PATH . '/products/' . $product['image']);
                }
                $data['image'] = $upload['filename'];
            }
        }
        
        if ($productModel->update($id, $data)) {
            $this->log('product_update', "Updated product: {$data['name']}");
            setFlashMessage(__('product_updated'), 'success');
            $this->success();
        } else {
            $this->error('Failed to update product');
        }
    }
    
    /**
     * Delete product
     */
    public function delete($id) {
        $this->requirePermission('products');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $productModel = new Product();
        $product = $productModel->getById($id);
        
        if (!$product) {
            $this->error(__('not_found'));
        }
        
        // Soft delete
        if ($productModel->update($id, ['status' => 0])) {
            $this->log('product_delete', "Deleted product: {$product['name']}");
            setFlashMessage(__('product_deleted'), 'success');
            $this->success();
        } else {
            $this->error('Failed to delete product');
        }
    }
    
    /**
     * View product details
     */
    public function view($id) {
        $this->requirePermission('products');
        
        $productModel = new Product();
        $product = $productModel->getWithRelations($id);
        
        if (!$product) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/products.php');
        }
        
        // Get stock movements
        $stockMovement = new StockMovement();
        $movements = $stockMovement->getByProduct($id);
        
        $this->view('products/view', [
            'product' => $product,
            'movements' => $movements,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Adjust stock
     */
    public function adjustStock($id) {
        $this->requirePermission('products');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $quantity = (int) $this->getPost('quantity');
        $reason = $this->getPost('reason');
        
        if ($quantity === 0) {
            $this->error('Quantity cannot be zero');
        }
        
        $productModel = new Product();
        
        if ($productModel->updateStock($id, $quantity, 'adjustment', null, $reason)) {
            $this->log('stock_adjust', "Adjusted stock for product ID: {$id} by {$quantity}");
            setFlashMessage(__('stock_adjusted'), 'success');
            $this->success();
        } else {
            $this->error('Failed to adjust stock');
        }
    }
    
    /**
     * Get product by barcode (AJAX)
     */
    public function getByBarcode() {
        $this->requireAuth();
        
        $barcode = $this->getGet('barcode');
        
        if (empty($barcode)) {
            $this->error('Barcode required');
        }
        
        $productModel = new Product();
        $product = $productModel->getByBarcode($barcode);
        
        if ($product) {
            $this->success($product);
        } else {
            $this->error(__('not_found'));
        }
    }
    
    /**
     * Search products (AJAX)
     */
    public function search() {
        $this->requireAuth();
        
        $keyword = $this->getGet('q');
        
        if (empty($keyword) || strlen($keyword) < 2) {
            $this->success([]);
        }
        
        $productModel = new Product();
        $products = $productModel->search($keyword);
        
        $this->success($products);
    }
    
    /**
     * Print barcode
     */
    public function printBarcode($id) {
        $this->requirePermission('products');
        
        $productModel = new Product();
        $product = $productModel->getById($id);
        
        if (!$product) {
            setFlashMessage(__('not_found'), 'error');
            redirect(APP_URL . '/products.php');
        }
        
        $quantity = (int) $this->getGet('quantity', 1);
        
        $this->view('products/print_barcode', [
            'product' => $product,
            'quantity' => $quantity,
            'layout' => false
        ]);
    }
    
    /**
     * Export products
     */
    public function export() {
        $this->requirePermission('products');
        
        $productModel = new Product();
        $products = $productModel->getAllWithRelations(1);
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=products_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // BOM for UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Headers
        fputcsv($output, ['SKU', 'Name', 'Name (AR)', 'Category', 'Supplier', 'Purchase Price', 'Selling Price', 'Tax Rate', 'Quantity', 'Min Stock Alert']);
        
        // Data
        foreach ($products as $product) {
            fputcsv($output, [
                $product['sku'],
                $product['name'],
                $product['name_ar'],
                $product['category_name'],
                $product['supplier_name'],
                $product['purchase_price'],
                $product['selling_price'],
                $product['tax_rate'],
                $product['quantity'],
                $product['min_stock_alert']
            ]);
        }
        
        fclose($output);
        exit;
    }
}
