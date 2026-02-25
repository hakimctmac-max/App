<?php
/**
 * StockPro - Category Controller
 */

class CategoryController extends Controller {
    
    /**
     * List categories
     */
    public function index() {
        $this->requirePermission('products');
        
        $categoryModel = new Category();
        $categories = $categoryModel->getWithProductCount();
        
        $this->view('categories/index', [
            'categories' => $categories,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Store category
     */
    public function store() {
        $this->requirePermission('products');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'name' => $this->getPost('name'),
            'name_ar' => $this->getPost('name_ar'),
            'description' => $this->getPost('description'),
            'color' => $this->getPost('color', '#007bff'),
            'status' => 1
        ];
        
        if (empty($data['name'])) {
            $this->error(__('required_field'));
        }
        
        $categoryModel = new Category();
        $categoryId = $categoryModel->insert($data);
        
        if ($categoryId) {
            $this->log('category_create', "Created category: {$data['name']}");
            setFlashMessage(__('category_added'), 'success');
            $this->success(['id' => $categoryId]);
        } else {
            $this->error('Failed to create category');
        }
    }
    
    /**
     * Update category
     */
    public function update($id) {
        $this->requirePermission('products');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $categoryModel = new Category();
        $category = $categoryModel->getById($id);
        
        if (!$category) {
            $this->error(__('not_found'));
        }
        
        $data = [
            'name' => $this->getPost('name'),
            'name_ar' => $this->getPost('name_ar'),
            'description' => $this->getPost('description'),
            'color' => $this->getPost('color', '#007bff')
        ];
        
        if (empty($data['name'])) {
            $this->error(__('required_field'));
        }
        
        if ($categoryModel->update($id, $data)) {
            $this->log('category_update', "Updated category: {$data['name']}");
            setFlashMessage(__('category_updated'), 'success');
            $this->success();
        } else {
            $this->error('Failed to update category');
        }
    }
    
    /**
     * Delete category
     */
    public function delete($id) {
        $this->requirePermission('products');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $categoryModel = new Category();
        $category = $categoryModel->getById($id);
        
        if (!$category) {
            $this->error(__('not_found'));
        }
        
        // Check if category has products
        if ($categoryModel->hasProducts($id)) {
            $this->error('Cannot delete category with products');
        }
        
        // Soft delete
        if ($categoryModel->update($id, ['status' => 0])) {
            $this->log('category_delete', "Deleted category: {$category['name']}");
            setFlashMessage(__('category_deleted'), 'success');
            $this->success();
        } else {
            $this->error('Failed to delete category');
        }
    }
    
    /**
     * Get categories (AJAX)
     */
    public function getAll() {
        $this->requireAuth();
        
        $categoryModel = new Category();
        $categories = $categoryModel->getActive();
        
        $this->success($categories);
    }
}
