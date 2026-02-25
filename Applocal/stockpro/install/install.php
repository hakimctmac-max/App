<?php
/**
 * StockPro - Installation Wizard
 */

session_start();

define('INSTALL_PATH', __DIR__);
define('BASE_PATH', dirname(__DIR__));
define('APP_URL', 'http://' . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])));

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Check if already installed
if (file_exists(BASE_PATH . '/.installed') && $step !== 'complete') {
    die('StockPro is already installed. Please remove the install folder.');
}

// Step 1: Welcome & Requirements Check
if ($step == 1) {
    $requirements = [
        'PHP >= 7.4' => version_compare(PHP_VERSION, '7.4.0', '>='),
        'PDO Extension' => extension_loaded('pdo'),
        'PDO MySQL' => extension_loaded('pdo_mysql'),
        'GD Extension' => extension_loaded('gd'),
        'JSON Extension' => extension_loaded('json'),
        'MBString Extension' => extension_loaded('mbstring'),
        'Write Permission (config)' => is_writable(BASE_PATH . '/config'),
        'Write Permission (uploads)' => is_writable(BASE_PATH . '/uploads') || @mkdir(BASE_PATH . '/uploads', 0755, true),
    ];
    
    $allPassed = !in_array(false, $requirements, true);
}

// Step 2: Database Configuration
if ($step == 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbHost = $_POST['db_host'] ?? 'localhost';
    $dbName = $_POST['db_name'] ?? 'stockpro';
    $dbUser = $_POST['db_user'] ?? 'root';
    $dbPass = $_POST['db_pass'] ?? '';
    
    // Test connection
    try {
        $pdo = new PDO("mysql:host={$dbHost};charset=utf8mb4", $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // Create database if not exists
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        // Save configuration
        $_SESSION['db_config'] = [
            'host' => $dbHost,
            'name' => $dbName,
            'user' => $dbUser,
            'pass' => $dbPass
        ];
        
        $success = 'Database connection successful!';
        
        // Create config file
        $configContent = "<?php\n";
        $configContent .= "// StockPro Database Configuration\n";
        $configContent .= "// Generated on " . date('Y-m-d H:i:s') . "\n\n";
        $configContent .= "\$_ENV['DB_HOST'] = '{$dbHost}';\n";
        $configContent .= "\$_ENV['DB_NAME'] = '{$dbName}';\n";
        $configContent .= "\$_ENV['DB_USER'] = '{$dbUser}';\n";
        $configContent .= "\$_ENV['DB_PASS'] = '{$dbPass}';\n";
        
        file_put_contents(BASE_PATH . '/config/database.php', $configContent);
        
        header('Location: install.php?step=3');
        exit;
        
    } catch (PDOException $e) {
        $error = 'Connection failed: ' . $e->getMessage();
    }
}

// Step 3: Import Database & Create Admin
if ($step == 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminName = $_POST['admin_name'] ?? 'Administrator';
    $adminEmail = $_POST['admin_email'] ?? 'admin@stockpro.com';
    $adminUser = $_POST['admin_user'] ?? 'admin';
    $adminPass = $_POST['admin_pass'] ?? '';
    $installDemo = isset($_POST['install_demo']);
    
    if (strlen($adminPass) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        try {
            $db = $_SESSION['db_config'];
            $pdo = new PDO("mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            
            // Import database schema
            $sql = file_get_contents(INSTALL_PATH . '/database.sql');
            
            // Split and execute SQL statements
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            foreach ($statements as $statement) {
                if (!empty($statement)) {
                    $pdo->exec($statement);
                }
            }
            
            // Update admin user
            $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, full_name = ? WHERE id = 1");
            $stmt->execute([$adminUser, $adminEmail, $passwordHash, $adminName]);
            
            // Update settings
            $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'company_email'");
            $stmt->execute([$adminEmail]);
            
            // Install demo data if requested
            if ($installDemo) {
                $demoSql = file_get_contents(INSTALL_PATH . '/demo_data.sql');
                if ($demoSql) {
                    $demoStatements = array_filter(array_map('trim', explode(';', $demoSql)));
                    foreach ($demoStatements as $statement) {
                        if (!empty($statement)) {
                            $pdo->exec($statement);
                        }
                    }
                }
            }
            
            // Create .installed file
            file_put_contents(BASE_PATH . '/.installed', date('Y-m-d H:i:s'));
            
            // Create installing flag
            file_put_contents(INSTALL_PATH . '/installing', '');
            
            header('Location: install.php?step=complete');
            exit;
            
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Step 4: Complete
if ($step == 'complete') {
    // Clean up
    if (file_exists(INSTALL_PATH . '/installing')) {
        unlink(INSTALL_PATH . '/installing');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockPro - Installation Wizard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .install-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 800px;
            width: 100%;
            overflow: hidden;
        }
        .install-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .install-header h1 {
            margin: 0;
            font-size: 2rem;
        }
        .install-header p {
            margin: 10px 0 0;
            opacity: 0.9;
        }
        .install-body {
            padding: 40px;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
            color: #6c757d;
        }
        .step.active {
            background: #667eea;
            color: white;
        }
        .step.completed {
            background: #28a745;
            color: white;
        }
        .requirement-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        .requirement-item.passed {
            border-color: #28a745;
            background: #d4edda;
        }
        .requirement-item.failed {
            border-color: #dc3545;
            background: #f8d7da;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd6 0%, #6a4190 100%);
        }
        .success-icon {
            font-size: 80px;
            color: #28a745;
        }
    </style>
</head>
<body>
    <div class="install-card">
        <div class="install-header">
            <h1><i class="bi bi-box-seam"></i> StockPro</h1>
            <p>Professional Stock & Sales Management System</p>
        </div>
        
        <div class="install-body">
            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step <?php echo $step >= 1 ? 'completed' : ''; ?> <?php echo $step == 1 ? 'active' : ''; ?>">1</div>
                <div class="step <?php echo $step >= 2 ? 'completed' : ''; ?> <?php echo $step == 2 ? 'active' : ''; ?>">2</div>
                <div class="step <?php echo $step >= 3 ? 'completed' : ''; ?> <?php echo $step == 3 ? 'active' : ''; ?>">3</div>
                <div class="step <?php echo $step == 'complete' ? 'completed active' : ''; ?>"><i class="bi bi-check"></i></div>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($step == 1): ?>
                <!-- Step 1: Requirements -->
                <h4 class="mb-4">System Requirements</h4>
                
                <?php foreach ($requirements as $name => $passed): ?>
                    <div class="requirement-item <?php echo $passed ? 'passed' : 'failed'; ?>">
                        <span><?php echo $name; ?></span>
                        <i class="bi bi-<?php echo $passed ? 'check-circle-fill text-success' : 'x-circle-fill text-danger'; ?>"></i>
                    </div>
                <?php endforeach; ?>
                
                <div class="text-center mt-4">
                    <?php if ($allPassed): ?>
                        <a href="install.php?step=2" class="btn btn-primary btn-lg">
                            <i class="bi bi-arrow-right"></i> Continue
                        </a>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> Please fix the requirements above before continuing.
                        </div>
                        <button class="btn btn-primary btn-lg" disabled>Continue</button>
                    <?php endif; ?>
                </div>
                
            <?php elseif ($step == 2): ?>
                <!-- Step 2: Database Configuration -->
                <h4 class="mb-4">Database Configuration</h4>
                
                <form method="POST" action="install.php?step=2">
                    <div class="mb-3">
                        <label class="form-label">Database Host</label>
                        <input type="text" name="db_host" class="form-control" value="localhost" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Database Name</label>
                        <input type="text" name="db_name" class="form-control" value="stockpro" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Database Username</label>
                        <input type="text" name="db_user" class="form-control" value="root" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Database Password</label>
                        <input type="password" name="db_pass" class="form-control">
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="install.php?step=1" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-arrow-right"></i> Test & Continue
                        </button>
                    </div>
                </form>
                
            <?php elseif ($step == 3): ?>
                <!-- Step 3: Admin Account -->
                <h4 class="mb-4">Create Administrator Account</h4>
                
                <form method="POST" action="install.php?step=3">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="admin_name" class="form-control" value="Administrator" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="admin_email" class="form-control" value="admin@stockpro.com" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="admin_user" class="form-control" value="admin" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="admin_pass" class="form-control" required minlength="6">
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="install_demo" class="form-check-input" id="installDemo">
                        <label class="form-check-label" for="installDemo">
                            Install demo data (recommended for testing)
                        </label>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="install.php?step=2" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> Complete Installation
                        </button>
                    </div>
                </form>
                
            <?php elseif ($step == 'complete'): ?>
                <!-- Step 4: Complete -->
                <div class="text-center">
                    <i class="bi bi-check-circle-fill success-icon"></i>
                    <h4 class="mt-4">Installation Complete!</h4>
                    <p class="text-muted">StockPro has been successfully installed.</p>
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Important:</strong> Please delete or rename the <code>install</code> folder for security.
                    </div>
                    
                    <a href="../login.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-box-arrow-in-right"></i> Login to StockPro
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
