<?php
/**
 * StockPro - Category Model
 */

class Category extends Model {
    protected $table = 'categories';
    protected $fillable = ['name', 'name_ar', 'description', 'color', 'status'];
    
    /**
     * Get active categories
     */
    public function getActive() {
        return $this->getWhere(['status' => 1]);
    }
    
    /**
     * Get category with product count
     */
    public function getWithProductCount() {
        $this->db->query("
            SELECT c.*, COUNT(p.id) as product_count 
            FROM {$this->table} c 
            LEFT JOIN products p ON c.id = p.category_id AND p.status = 1
            WHERE c.status = 1
            GROUP BY c.id 
            ORDER BY c.name ASC
        ");
        return $this->db->resultSet();
    }
    
    /**
     * Check if category has products
     */
    public function hasProducts($categoryId) {
        $this->db->query("SELECT COUNT(*) as count FROM products WHERE category_id = :category_id");
        $this->db->bind(':category_id', $categoryId);
        $result = $this->db->single();
        return $result['count'] > 0;
    }
    
    /**
     * Search categories
     */
    public function search($keyword) {
        $this->db->query("SELECT * FROM {$this->table} WHERE name LIKE :keyword OR name_ar LIKE :keyword ORDER BY name ASC");
        $this->db->bind(':keyword', "%{$keyword}%");
        return $this->db->resultSet();
    }
}
