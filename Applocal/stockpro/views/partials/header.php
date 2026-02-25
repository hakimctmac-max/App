<!-- Header -->
<header class="header">
    <div class="header-left">
        <button class="sidebar-toggle d-lg-none" id="mobileSidebarToggle">
            <i class="bi bi-list"></i>
        </button>
        <h4 class="page-title d-none d-md-block">
            <?php 
            $titles = [
                'dashboard' => __('dashboard'),
                'products' => __('products'),
                'categories' => __('categories'),
                'suppliers' => __('suppliers'),
                'customers' => __('customers'),
                'pos' => __('pos'),
                'sales' => __('sales'),
                'purchases' => __('purchases'),
                'expenses' => __('expenses'),
                'reports' => __('reports'),
                'users' => __('users'),
                'settings' => __('settings'),
                'profile' => __('profile')
            ];
            echo $titles[$currentRoute] ?? APP_NAME;
            ?>
        </h4>
    </div>
    
    <div class="header-right">
        <!-- Search -->
        <div class="header-search d-none d-md-block">
            <form action="<?php echo APP_URL; ?>/index.php" method="GET">
                <input type="hidden" name="route" value="products">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="<?php echo __('search_product'); ?>...">
                </div>
            </form>
        </div>
        
        <!-- Language Switcher -->
        <div class="dropdown">
            <button class="btn btn-link dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <?php 
                $langFlags = ['en' => '🇬🇧', 'fr' => '🇫🇷', 'ar' => '🇸🇦'];
                $currentLang = Language::getInstance()->getCurrentLanguage();
                echo $langFlags[$currentLang] ?? '🌐';
                ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item <?php echo $currentLang === 'en' ? 'active' : ''; ?>" href="?lang=en">🇬🇧 English</a></li>
                <li><a class="dropdown-item <?php echo $currentLang === 'fr' ? 'active' : ''; ?>" href="?lang=fr">🇫🇷 Français</a></li>
                <li><a class="dropdown-item <?php echo $currentLang === 'ar' ? 'active' : ''; ?>" href="?lang=ar">🇸🇦 العربية</a></li>
            </ul>
        </div>
        
        <!-- Theme Toggle -->
        <button class="btn btn-link theme-toggle" id="themeToggle">
            <i class="bi bi-moon-fill"></i>
        </button>
        
        <!-- Notifications -->
        <div class="dropdown">
            <button class="btn btn-link position-relative" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-bell-fill"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    0
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end notification-dropdown">
                <li class="dropdown-header"><?php echo __('notifications'); ?></li>
                <li><hr class="dropdown-divider"></li>
                <li class="dropdown-item text-center text-muted"><?php echo __('no_data'); ?></li>
            </ul>
        </div>
        
        <!-- User Menu -->
        <div class="dropdown user-menu">
            <button class="btn btn-link dropdown-toggle d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                <img src="<?php echo $_SESSION['user_avatar'] ? UPLOADS_URL . '/avatars/' . $_SESSION['user_avatar'] : ASSETS_URL . '/images/avatar.png'; ?>" alt="Avatar" class="avatar">
                <span class="d-none d-md-block ms-2"><?php echo $_SESSION['user_name']; ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header">
                    <strong><?php echo $_SESSION['user_name']; ?></strong>
                    <small class="d-block text-muted"><?php echo __( $_SESSION['user_role']); ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="<?php echo APP_URL; ?>/index.php?route=profile">
                        <i class="bi bi-person"></i> <?php echo __('profile'); ?>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="<?php echo APP_URL; ?>/index.php?route=settings">
                        <i class="bi bi-gear"></i> <?php echo __('settings'); ?>
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item text-danger" href="<?php echo APP_URL; ?>/index.php?route=logout">
                        <i class="bi bi-box-arrow-right"></i> <?php echo __('logout'); ?>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</header>
