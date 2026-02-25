<?php
/**
 * StockPro - Language Class
 * Multi-language support with RTL
 */

class Language {
    private static $instance = null;
    private $currentLang;
    private $translations = [];
    private $availableLangs = ['en', 'fr', 'ar'];
    private $rtlLangs = ['ar'];
    
    /**
     * Private constructor - Singleton pattern
     */
    private function __construct() {
        // Get language from session or default
        if (isset($_SESSION['language']) && in_array($_SESSION['language'], $this->availableLangs)) {
            $this->currentLang = $_SESSION['language'];
        } else {
            $this->currentLang = DEFAULT_LANGUAGE;
        }
        
        $this->loadTranslations();
    }
    
    /**
     * Get language instance (Singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Load translation file
     */
    private function loadTranslations() {
        $langFile = BASE_PATH . '/lang/' . $this->currentLang . '.php';
        
        if (file_exists($langFile)) {
            $this->translations = require $langFile;
        } else {
            // Fallback to English
            $langFile = BASE_PATH . '/lang/en.php';
            if (file_exists($langFile)) {
                $this->translations = require $langFile;
            }
        }
    }
    
    /**
     * Get translation
     */
    public function get($key, $params = []) {
        $keys = explode('.', $key);
        $value = $this->translations;
        
        foreach ($keys as $k) {
            if (isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $key; // Return key if translation not found
            }
        }
        
        // Replace parameters
        if (!empty($params) && is_string($value)) {
            foreach ($params as $param => $paramValue) {
                $value = str_replace('{' . $param . '}', $paramValue, $value);
            }
        }
        
        return $value;
    }
    
    /**
     * Set language
     */
    public function setLanguage($lang) {
        if (in_array($lang, $this->availableLangs)) {
            $this->currentLang = $lang;
            $_SESSION['language'] = $lang;
            $this->loadTranslations();
            return true;
        }
        return false;
    }
    
    /**
     * Get current language
     */
    public function getCurrentLanguage() {
        return $this->currentLang;
    }
    
    /**
     * Check if current language is RTL
     */
    public function isRTL() {
        return in_array($this->currentLang, $this->rtlLangs);
    }
    
    /**
     * Get text direction
     */
    public function getDirection() {
        return $this->isRTL() ? 'rtl' : 'ltr';
    }
    
    /**
     * Get available languages
     */
    public function getAvailableLanguages() {
        return [
            'en' => ['name' => 'English', 'native' => 'English'],
            'fr' => ['name' => 'French', 'native' => 'Français'],
            'ar' => ['name' => 'Arabic', 'native' => 'العربية']
        ];
    }
    
    /**
     * Get all translations (for JS)
     */
    public function getAllTranslations() {
        return $this->translations;
    }
}

/**
 * Helper function for translations
 */
function __($key, $params = []) {
    return Language::getInstance()->get($key, $params);
}

/**
 * Helper function to check RTL
 */
function isRTL() {
    return Language::getInstance()->isRTL();
}

/**
 * Helper function to get direction
 */
function getDirection() {
    return Language::getInstance()->getDirection();
}
