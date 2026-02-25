<?php
/**
 * StockPro - Setting Model
 */

class Setting extends Model {
    protected $table = 'settings';
    protected $fillable = ['setting_key', 'setting_value'];
    protected $timestamps = true;
    
    /**
     * Get setting value
     */
    public function get($key, $default = null) {
        $this->db->query("SELECT setting_value FROM {$this->table} WHERE setting_key = :key LIMIT 1");
        $this->db->bind(':key', $key);
        $result = $this->db->single();
        
        return $result ? $result['setting_value'] : $default;
    }
    
    /**
     * Set setting value
     */
    public function set($key, $value) {
        // Check if setting exists
        if ($this->exists(['setting_key' => $key])) {
            $this->db->query("UPDATE {$this->table} SET setting_value = :value WHERE setting_key = :key");
            $this->db->bind(':key', $key);
            $this->db->bind(':value', $value);
            return $this->db->execute();
        } else {
            return $this->insert([
                'setting_key' => $key,
                'setting_value' => $value
            ]);
        }
    }
    
    /**
     * Get all settings as array
     */
    public function getAllSettings() {
        $this->db->query("SELECT setting_key, setting_value FROM {$this->table}");
        $results = $this->db->resultSet();
        
        $settings = [];
        foreach ($results as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        return $settings;
    }
    
    /**
     * Update multiple settings
     */
    public function updateSettings($data) {
        foreach ($data as $key => $value) {
            $this->set($key, $value);
        }
        return true;
    }
    
    /**
     * Get company info
     */
    public function getCompanyInfo() {
        return [
            'name' => $this->get('company_name', 'StockPro'),
            'address' => $this->get('company_address', ''),
            'phone' => $this->get('company_phone', ''),
            'email' => $this->get('company_email', ''),
            'tax_number' => $this->get('company_tax_number', ''),
            'logo' => $this->get('company_logo', '')
        ];
    }
    
    /**
     * Get currency
     */
    public function getCurrency() {
        return $this->get('currency', DEFAULT_CURRENCY);
    }
    
    /**
     * Get tax rate
     */
    public function getTaxRate() {
        return (float) $this->get('tax_rate', DEFAULT_TAX_RATE);
    }
    
    /**
     * Get language
     */
    public function getLanguage() {
        return $this->get('language', DEFAULT_LANGUAGE);
    }
    
    /**
     * Get theme
     */
    public function getTheme() {
        return $this->get('theme', 'light');
    }
    
    /**
     * Get receipt settings
     */
    public function getReceiptSettings() {
        return [
            'header' => $this->get('receipt_header', 'Thank you for your business!'),
            'footer' => $this->get('receipt_footer', 'Please come again.')
        ];
    }
}
