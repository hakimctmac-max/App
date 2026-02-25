<?php
/**
 * StockPro - Setting Controller
 */

class SettingController extends Controller {
    
    /**
     * Show settings page
     */
    public function index() {
        $this->requireRole('admin');
        
        $settingModel = new Setting();
        $settings = $settingModel->getAllSettings();
        
        $this->view('settings/index', [
            'settings' => $settings,
            'layout' => 'main'
        ]);
    }
    
    /**
     * Update general settings
     */
    public function updateGeneral() {
        $this->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'company_name' => $this->getPost('company_name'),
            'company_address' => $this->getPost('company_address'),
            'company_phone' => $this->getPost('company_phone'),
            'company_email' => $this->getPost('company_email'),
            'company_tax_number' => $this->getPost('company_tax_number'),
            'currency' => $this->getPost('currency', 'MAD'),
            'language' => $this->getPost('language', 'en'),
            'date_format' => $this->getPost('date_format', 'Y-m-d'),
            'items_per_page' => $this->getPost('items_per_page', 20)
        ];
        
        // Handle logo upload
        if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['company_logo'], UPLOADS_PATH . '/company');
            if ($upload['success']) {
                $data['company_logo'] = $upload['filename'];
            }
        }
        
        $settingModel = new Setting();
        
        if ($settingModel->updateSettings($data)) {
            // Update session language
            $_SESSION['language'] = $data['language'];
            $_SESSION['currency'] = $data['currency'];
            
            $this->log('settings_update', 'Updated general settings');
            setFlashMessage(__('settings_saved'), 'success');
            $this->success();
        } else {
            $this->error('Failed to save settings');
        }
    }
    
    /**
     * Update tax settings
     */
    public function updateTax() {
        $this->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'tax_rate' => (float) $this->getPost('tax_rate', 20)
        ];
        
        $settingModel = new Setting();
        
        if ($settingModel->updateSettings($data)) {
            $this->log('settings_update', 'Updated tax settings');
            setFlashMessage(__('settings_saved'), 'success');
            $this->success();
        } else {
            $this->error('Failed to save settings');
        }
    }
    
    /**
     * Update receipt settings
     */
    public function updateReceipt() {
        $this->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        $data = [
            'receipt_header' => $this->getPost('receipt_header'),
            'receipt_footer' => $this->getPost('receipt_footer')
        ];
        
        $settingModel = new Setting();
        
        if ($settingModel->updateSettings($data)) {
            $this->log('settings_update', 'Updated receipt settings');
            setFlashMessage(__('settings_saved'), 'success');
            $this->success();
        } else {
            $this->error('Failed to save settings');
        }
    }
    
    /**
     * Backup database
     */
    public function backup() {
        $this->requireRole('admin');
        
        $backupFile = 'stockpro_backup_' . date('Y-m-d_H-i-s') . '.sql';
        $backupPath = UPLOADS_PATH . '/backups/' . $backupFile;
        
        // Create backup directory if not exists
        if (!file_exists(UPLOADS_PATH . '/backups')) {
            mkdir(UPLOADS_PATH . '/backups', 0755, true);
        }
        
        // Generate backup using mysqldump
        $command = sprintf(
            'mysqldump -h %s -u %s %s %s > %s 2>&1',
            escapeshellarg(DB_HOST),
            escapeshellarg(DB_USER),
            DB_PASS ? '-p' . escapeshellarg(DB_PASS) : '',
            escapeshellarg(DB_NAME),
            escapeshellarg($backupPath)
        );
        
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($backupPath)) {
            $this->log('database_backup', "Created backup: {$backupFile}");
            
            // Download the file
            header('Content-Type: application/octet-stream');
            header("Content-Disposition: attachment; filename=\"{$backupFile}\"");
            header('Content-Length: ' . filesize($backupPath));
            readfile($backupPath);
            exit;
        } else {
            setFlashMessage('Failed to create backup', 'error');
            redirect(APP_URL . '/settings.php');
        }
    }
    
    /**
     * Restore database
     */
    public function restore() {
        $this->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Invalid request method');
        }
        
        $this->validateCSRF();
        
        if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
            $this->error('Please upload a valid backup file');
        }
        
        $upload = uploadFile($_FILES['backup_file'], UPLOADS_PATH . '/backups', ['sql']);
        
        if (!$upload['success']) {
            $this->error($upload['message']);
        }
        
        $backupPath = UPLOADS_PATH . '/backups/' . $upload['filename'];
        
        // Restore using mysql command
        $command = sprintf(
            'mysql -h %s -u %s %s %s < %s 2>&1',
            escapeshellarg(DB_HOST),
            escapeshellarg(DB_USER),
            DB_PASS ? '-p' . escapeshellarg(DB_PASS) : '',
            escapeshellarg(DB_NAME),
            escapeshellarg($backupPath)
        );
        
        exec($command, $output, $returnCode);
        
        // Clean up uploaded file
        unlink($backupPath);
        
        if ($returnCode === 0) {
            $this->log('database_restore', 'Database restored from backup');
            setFlashMessage(__('restore_success'), 'success');
            $this->success();
        } else {
            $this->error('Failed to restore database');
        }
    }
    
    /**
     * Change theme
     */
    public function changeTheme() {
        $this->requireAuth();
        
        $theme = $this->getPost('theme', 'light');
        $_SESSION['theme'] = $theme;
        
        $this->success();
    }
    
    /**
     * Get settings (AJAX)
     */
    public function getSettings() {
        $this->requireAuth();
        
        $settingModel = new Setting();
        $settings = $settingModel->getAllSettings();
        
        $this->success($settings);
    }
}
