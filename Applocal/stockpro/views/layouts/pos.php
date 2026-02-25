<!DOCTYPE html>
<html lang="<?php echo Language::getInstance()->getCurrentLanguage(); ?>" dir="<?php echo getDirection(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
    <title><?php echo __('pos_system'); ?> - <?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/pos.css">
    
</head>
<body class="pos-page">
    
    <?php echo $content; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo ASSETS_URL; ?>/js/pos.js"></script>
    
    <script>
        // CSRF Token for AJAX requests
        const CSRF_TOKEN = '<?php echo generateCSRFToken(); ?>';
        
        // Language strings
        const LANG = <?php echo json_encode(Language::getInstance()->getAllTranslations()); ?>;
        
        // POS Settings
        const POS_SETTINGS = {
            taxRate: <?php echo $taxRate ?? 20; ?>,
            currency: '<?php echo $_SESSION['currency'] ?? 'MAD'; ?>'
        };
    </script>
    
</body>
</html>
