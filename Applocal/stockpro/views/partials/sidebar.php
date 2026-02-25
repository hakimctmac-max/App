<?php
$currentRoute = $_GET['route'] ?? 'dashboard';
$currentAction = $_GET['action'] ?? 'index';

function isActive($route, $action = null) {
    global $currentRoute, $currentAction;
    if ($action) {
        return $currentRoute === $route && $currentAction === $action ? 'active' : '';
    }
    return $currentRoute === $route ? 'active' : '';
}

function hasSubmenu($routes) {
    global $currentRoute;
    return in_array($currentRoute, $routes);
}
?>
<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo APP_URL; ?>/index.php" class="sidebar-brand">
            <i class="bi bi-box-seam"></i>
            <span>StockPro</span>
        </a>
        <button class="sidebar-toggle d-lg-none" id="sidebarToggle">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    
    <div class="sidebar-content">
        <ul class="sidebar-nav">
            <!-- Dashboard -->
            <li class="nav-item">
                <a href="<?php echo APP_URL; ?>/index.php" class="nav-link <?php echo isActive('dashboard'); ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span><?php echo __('dashboard'); ?></span>
                </a>
            </li>
            
            <?php if (hasPermission('products')): ?>
            <!-- Products -->
            <li class="nav-item">
                <a href="#productsSubmenu" class="nav-link <?php echo hasSubmenu(['products', 'categories']) ? 'active' : ''; ?>" data-bs-toggle="collapse">
                    <i class="bi bi-box"></i>
                    <span><?php echo __('products'); ?></span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?php echo hasSubmenu(['products', 'categories']) ? 'show' : ''; ?>" id="productsSubmenu">
                    <ul class="submenu">
                        <li>
                            <a href="<?php echo APP_URL; ?>/index.php?route=products" class="<?php echo isActive('products'); ?>">
                                <?php echo __('all_products'); ?>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo APP_URL; ?>/index.php?route=products&action=create">
                                <?php echo __('add_product'); ?>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo APP_URL; ?>/index.php?route=categories">
                                <?php echo __('categories'); ?>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('suppliers')): ?>
            <!-- Suppliers -->
            <li class="nav-item">
                <a href="<?php echo APP_URL; ?>/index.php?route=suppliers" class="nav-link <?php echo isActive('suppliers'); ?>">
                    <i class="bi bi-truck"></i>
                    <span><?php echo __('suppliers'); ?></span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('customers')): ?>
            <!-- Customers -->
            <li class="nav-item">
                <a href="<?php echo APP_URL; ?>/index.php?route=customers" class="nav-link <?php echo isActive('customers'); ?>">
                    <i class="bi bi-people"></i>
                    <span><?php echo __('customers'); ?></span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('pos')): ?>
            <!-- POS -->
            <li class="nav-item">
                <a href="<?php echo APP_URL; ?>/index.php?route=pos" class="nav-link <?php echo isActive('pos'); ?>">
                    <i class="bi bi-cart3"></i>
                    <span><?php echo __('pos'); ?></span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('sales')): ?>
            <!-- Sales -->
            <li class="nav-item">
                <a href="<?php echo APP_URL; ?>/index.php?route=sales" class="nav-link <?php echo isActive('sales'); ?>">
                    <i class="bi bi-receipt"></i>
                    <span><?php echo __('sales'); ?></span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('purchases')): ?>
            <!-- Purchases -->
            <li class="nav-item">
                <a href="<?php echo APP_URL; ?>/index.php?route=purchases" class="nav-link <?php echo isActive('purchases'); ?>">
                    <i class="bi bi-bag"></i>
                    <span><?php echo __('purchases'); ?></span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('finance')): ?>
            <!-- Finance -->
            <li class="nav-item">
                <a href="#financeSubmenu" class="nav-link <?php echo hasSubmenu(['expenses']) ? 'active' : ''; ?>" data-bs-toggle="collapse">
                    <i class="bi bi-cash-stack"></i>
                    <span><?php echo __('finance'); ?></span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?php echo hasSubmenu(['expenses']) ? 'show' : ''; ?>" id="financeSubmenu">
                    <ul class="submenu">
                        <li>
                            <a href="<?php echo APP_URL; ?>/index.php?route=expenses">
                                <?php echo __('expenses'); ?>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
            
            <?php if (hasPermission('reports')): ?>
            <!-- Reports -->
            <li class="nav-item">
                <a href="#reportsSubmenu" class="nav-link <?php echo hasSubmenu(['reports']) ? 'active' : ''; ?>" data-bs-toggle="collapse">
                    <i class="bi bi-graph-up"></i>
                    <span><?php echo __('reports'); ?></span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                </a>
                <div class="collapse <?php echo hasSubmenu(['reports']) ? 'show' : ''; ?>" id="reportsSubmenu">
                    <ul class="submenu">
                        <li>
                            <a href="<?php echo APP_URL; ?>/index.php?route=reports&action=sales">
                                <?php echo __('sales_report'); ?>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo APP_URL; ?>/index.php?route=reports&action=inventory">
                                <?php echo __('inventory_report'); ?>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo APP_URL; ?>/index.php?route=reports&action=financial">
                                <?php echo __('financial_report'); ?>
                            </a>
                        </li>
                        <?php if (hasPermission('view_profit')): ?>
                        <li>
                            <a href="<?php echo APP_URL; ?>/index.php?route=reports&action=profit">
                                <?php echo __('profit_report'); ?>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </li>
            <?php endif; ?>
            
            <?php if (hasRole('admin')): ?>
            <!-- Users -->
            <li class="nav-item">
                <a href="<?php echo APP_URL; ?>/index.php?route=users" class="nav-link <?php echo isActive('users'); ?>">
                    <i class="bi bi-person-gear"></i>
                    <span><?php echo __('users'); ?></span>
                </a>
            </li>
            
            <!-- Settings -->
            <li class="nav-item">
                <a href="<?php echo APP_URL; ?>/index.php?route=settings" class="nav-link <?php echo isActive('settings'); ?>">
                    <i class="bi bi-gear"></i>
                    <span><?php echo __('settings'); ?></span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>
    
    <div class="sidebar-footer">
        <div class="version">
            <small><?php echo APP_NAME; ?> <?php echo APP_VERSION; ?></small>
        </div>
    </div>
</nav>
