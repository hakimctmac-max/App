<div class="auth-wrapper">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="logo">
                    <i class="bi bi-box-seam"></i>
                </div>
                <h2><?php echo APP_NAME; ?></h2>
                <p class="text-muted"><?php echo __('app_version'); ?></p>
            </div>
            
            <div class="auth-body">
                <h4 class="text-center mb-4"><?php echo __('login'); ?></h4>
                
                <form id="loginForm" action="<?php echo APP_URL; ?>/index.php?route=login&action=doLogin" method="POST">
                    <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('username'); ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" class="form-control" placeholder="<?php echo __('username'); ?>" required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><?php echo __('password'); ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="<?php echo __('password'); ?>" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <div class="form-check">
                            <input type="checkbox" name="remember" class="form-check-input" id="rememberMe">
                            <label class="form-check-label" for="rememberMe"><?php echo __('remember_me'); ?></label>
                        </div>
                        <a href="<?php echo APP_URL; ?>/index.php?route=login&action=forgotPassword" class="text-decoration-none">
                            <?php echo __('forgot_password'); ?>
                        </a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100" id="loginBtn">
                        <i class="bi bi-box-arrow-in-right"></i> <?php echo __('login'); ?>
                    </button>
                </form>
                
                <div class="mt-4 text-center">
                    <div class="language-selector">
                        <a href="?lang=en" class="btn btn-sm btn-outline-secondary <?php echo Language::getInstance()->getCurrentLanguage() === 'en' ? 'active' : ''; ?>">English</a>
                        <a href="?lang=fr" class="btn btn-sm btn-outline-secondary <?php echo Language::getInstance()->getCurrentLanguage() === 'fr' ? 'active' : ''; ?>">Français</a>
                        <a href="?lang=ar" class="btn btn-sm btn-outline-secondary <?php echo Language::getInstance()->getCurrentLanguage() === 'ar' ? 'active' : ''; ?>">العربية</a>
                    </div>
                </div>
            </div>
            
            <div class="auth-footer text-center">
                <p class="text-muted mb-0">
                    <small>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</small>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.querySelector('input[name="password"]');
    
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        this.querySelector('i').classList.toggle('bi-eye');
        this.querySelector('i').classList.toggle('bi-eye-slash');
    });
    
    // Handle form submission
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    
    loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        loginBtn.disabled = true;
        loginBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> <?php echo __('loading'); ?>';
        
        const formData = new FormData(loginForm);
        
        fetch(loginForm.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = '<?php echo APP_URL; ?>/index.php';
            } else {
                alert(data.message);
                loginBtn.disabled = false;
                loginBtn.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> <?php echo __('login'); ?>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            loginBtn.disabled = false;
            loginBtn.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> <?php echo __('login'); ?>';
        });
    });
});
</script>
