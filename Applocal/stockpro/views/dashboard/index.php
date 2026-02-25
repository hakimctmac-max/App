<?php
// Dashboard View
$title = __('dashboard');
?>

<!-- Dashboard Stats Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="stat-label"><?php echo __('today_revenue'); ?></p>
                        <h3 class="stat-value"><?php echo formatCurrency($stats['today_revenue']); ?></h3>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="stat-label"><?php echo __('today_profit'); ?></p>
                        <h3 class="stat-value"><?php echo formatCurrency($stats['today_profit']); ?></h3>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="stat-label"><?php echo __('today_sales'); ?></p>
                        <h3 class="stat-value"><?php echo $stats['today_sales_count']; ?></h3>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="stat-label"><?php echo __('low_stock'); ?></p>
                        <h3 class="stat-value"><?php echo $stats['low_stock_count']; ?></h3>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><?php echo __('sales_chart'); ?></h5>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary active" data-period="30">30D</button>
                    <button class="btn btn-outline-secondary" data-period="7">7D</button>
                </div>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="300"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><?php echo __('quick_actions'); ?></h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?php echo APP_URL; ?>/index.php?route=pos" class="btn btn-primary">
                        <i class="bi bi-cart-plus"></i> <?php echo __('new_sale'); ?>
                    </a>
                    <a href="<?php echo APP_URL; ?>/index.php?route=products&action=create" class="btn btn-success">
                        <i class="bi bi-box-seam"></i> <?php echo __('add_product'); ?>
                    </a>
                    <a href="<?php echo APP_URL; ?>/index.php?route=customers&action=create" class="btn btn-info">
                        <i class="bi bi-person-plus"></i> <?php echo __('add_customer'); ?>
                    </a>
                    <a href="<?php echo APP_URL; ?>/index.php?route=purchases&action=create" class="btn btn-warning">
                        <i class="bi bi-bag-plus"></i> <?php echo __('add_purchase'); ?>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Low Stock Alert -->
        <?php if (!empty($lowStock)): ?>
        <div class="card mt-3 border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="card-title mb-0">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo __('low_stock'); ?>
                </h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($lowStock, 0, 5) as $product): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><?php echo clean($product['name']); ?></span>
                        <span class="badge bg-danger"><?php echo $product['quantity']; ?> / <?php echo $product['min_stock_alert']; ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="card-footer">
                <a href="<?php echo APP_URL; ?>/index.php?route=products&stock=low" class="btn btn-sm btn-outline-danger w-100">
                    <?php echo __('view_all'); ?>
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Sales & Top Products -->
<div class="row g-3">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><?php echo __('recent_sales'); ?></h5>
                <a href="<?php echo APP_URL; ?>/index.php?route=sales" class="btn btn-sm btn-outline-primary">
                    <?php echo __('view_all'); ?>
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th><?php echo __('invoice_number'); ?></th>
                                <th><?php echo __('customer'); ?></th>
                                <th><?php echo __('total'); ?></th>
                                <th><?php echo __('status'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSales as $sale): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo APP_URL; ?>/index.php?route=sales&action=view&id=<?php echo $sale['id']; ?>">
                                        <?php echo $sale['invoice_number']; ?>
                                    </a>
                                </td>
                                <td><?php echo $sale['customer_name'] ?? 'Walk-in'; ?></td>
                                <td><?php echo formatCurrency($sale['total']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $sale['payment_status'] === 'paid' ? 'success' : ($sale['payment_status'] === 'partial' ? 'warning' : 'danger'); ?>">
                                        <?php echo __( $sale['payment_status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentSales)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted"><?php echo __('no_data'); ?></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><?php echo __('top_products'); ?></h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th><?php echo __('product'); ?></th>
                                <th><?php echo __('quantity'); ?></th>
                                <th><?php echo __('revenue'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topProducts as $product): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($product['image']): ?>
                                        <img src="<?php echo UPLOADS_URL; ?>/products/<?php echo $product['image']; ?>" alt="" class="product-thumb me-2">
                                        <?php endif; ?>
                                        <span><?php echo clean($product['name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo $product['total_sold']; ?></td>
                                <td><?php echo formatCurrency($product['total_revenue']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($topProducts)): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted"><?php echo __('no_data'); ?></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sales Chart
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    const salesData = <?php echo json_encode($dailySales); ?>;
    const labels = salesData.map(s => {
        const date = new Date(s.date);
        return date.toLocaleDateString('<?php echo Language::getInstance()->getCurrentLanguage(); ?>', { month: 'short', day: 'numeric' });
    });
    const revenueData = salesData.map(s => parseFloat(s.total));
    const profitData = salesData.map(s => parseFloat(s.profit));
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: '<?php echo __('revenue'); ?>',
                data: revenueData,
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.05)',
                fill: true,
                tension: 0.4
            }, {
                label: '<?php echo __('profit'); ?>',
                data: profitData,
                borderColor: '#1cc88a',
                backgroundColor: 'rgba(28, 200, 138, 0.05)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
    
    // Period buttons
    document.querySelectorAll('[data-period]').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('[data-period]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            const period = this.dataset.period;
            // Fetch new data and update chart
            fetch(`<?php echo APP_URL; ?>/index.php?route=api&action=dashboard&id=chart&days=${period}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        // Update chart with new data
                    }
                });
        });
    });
});
</script>
