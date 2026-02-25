<!DOCTYPE html>
<html lang="<?php echo Language::getInstance()->getCurrentLanguage(); ?>" dir="<?php echo getDirection(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
    <title><?php echo isset($title) ? $title . ' - ' : ''; ?><?php echo APP_NAME; ?> <?php echo APP_VERSION; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php if (isRTL()): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <?php endif; ?>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    
    <?php if (isset($_SESSION['theme']) && $_SESSION['theme'] === 'dark'): ?>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/dark.css">
    <?php endif; ?>
    
    <?php if (isRTL()): ?>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    </style>
    <?php endif; ?>
</head>
<body class="<?php echo isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light'; ?>-theme">
    
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include BASE_PATH . '/views/partials/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <?php include BASE_PATH . '/views/partials/header.php'; ?>
            
            <!-- Page Content -->
            <div class="content-wrapper">
                <?php echo flashMessage(); ?>
                <?php echo $content; ?>
            </div>
            
            <!-- Footer -->
            <?php include BASE_PATH . '/views/partials/footer.php'; ?>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
    
    <script>
        // CSRF Token for AJAX requests
        const CSRF_TOKEN = '<?php echo generateCSRFToken(); ?>';
        
        // Language strings
        const LANG = <?php echo json_encode(Language::getInstance()->getAllTranslations()); ?>;
    </script>
    
</body>
</html>
