<?php
// Products List View
$title = __('products');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?php echo __('products'); ?></h4>
    <div>
        <a href="<?php echo APP_URL; ?>/index.php?route=products&action=export" class="btn btn-outline-success">
            <i class="bi bi-download"></i> <?php echo __('export'); ?>
        </a>
        <a href="<?php echo APP_URL; ?>/index.php?route=products&action=create" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> <?php echo __('add_product'); ?>
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5><?php echo $stats['total']; ?></h5>
                <small><?php echo __('total_products'); ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <h5><?php echo $stats['low_stock']; ?></h5>
                <small><?php echo __('low_stock'); ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <h5><?php echo $stats['out_of_stock']; ?></h5>
                <small><?php echo __('out_of_stock'); ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5><?php echo formatCurrency($stats['stock_value']); ?></h5>
                <small><?php echo __('stock_value'); ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?php echo APP_URL; ?>/index.php" class="row g-3">
            <input type="hidden" name="route" value="products">
            
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="<?php echo __('search'); ?>..." value="<?php echo $search ?? ''; ?>">
            </div>
            
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value=""><?php echo __('all'); ?> <?php echo __('categories'); ?></option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo ($categoryId ?? '') == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo clean($category['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <select name="stock" class="form-select">
                    <option value=""><?php echo __('all'); ?> <?php echo __('stock'); ?></option>
                    <option value="low" <?php echo ($stockStatus ?? '') === 'low' ? 'selected' : ''; ?>><?php echo __('low_stock'); ?></option>
                    <option value="out" <?php echo ($stockStatus ?? '') === 'out' ? 'selected' : ''; ?>><?php echo __('out_of_stock'); ?></option>
                </select>
            </div>
            
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> <?php echo __('filter'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th><?php echo __('image'); ?></th>
                        <th><?php echo __('product_name'); ?></th>
                        <th><?php echo __('sku'); ?></th>
                        <th><?php echo __('category'); ?></th>
                        <th><?php echo __('purchase_price'); ?></th>
                        <th><?php echo __('selling_price'); ?></th>
                        <th><?php echo __('quantity'); ?></th>
                        <th><?php echo __('actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr class="<?php echo $product['quantity'] <= $product['min_stock_alert'] ? ($product['quantity'] == 0 ? 'table-danger' : 'table-warning') : ''; ?>">
                        <td>
                            <?php if ($product['image']): ?>
                            <img src="<?php echo UPLOADS_URL; ?>/products/<?php echo $product['image']; ?>" alt="" class="product-thumb">
                            <?php else: ?>
                            <div class="product-thumb bg-light d-flex align-items-center justify-content-center">
                                <i class="bi bi-box text-muted"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo clean($product['name']); ?></strong>
                            <?php if ($product['name_ar']): ?>
                            <br><small class="text-muted"><?php echo clean($product['name_ar']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><code><?php echo $product['sku']; ?></code></td>
                        <td><?php echo clean($product['category_name'] ?? '-'); ?></td>
                        <td><?php echo formatCurrency($product['purchase_price']); ?></td>
                        <td><?php echo formatCurrency($product['selling_price']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $product['quantity'] <= $product['min_stock_alert'] ? ($product['quantity'] == 0 ? 'danger' : 'warning') : 'success'; ?>">
                                <?php echo $product['quantity']; ?> <?php echo $product['unit']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="<?php echo APP_URL; ?>/index.php?route=products&action=view&id=<?php echo $product['id']; ?>" class="btn btn-outline-info" title="<?php echo __('view'); ?>">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="<?php echo APP_URL; ?>/index.php?route=products&action=edit&id=<?php echo $product['id']; ?>" class="btn btn-outline-primary" title="<?php echo __('edit'); ?>">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="<?php echo APP_URL; ?>/index.php?route=products&action=printBarcode&id=<?php echo $product['id']; ?>" class="btn btn-outline-secondary" title="<?php echo __('print_barcode'); ?>" target="_blank">
                                    <i class="bi bi-upc"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger" onclick="deleteProduct(<?php echo $product['id']; ?>)" title="<?php echo __('delete'); ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4"><?php echo __('no_data'); ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function deleteProduct(id) {
    if (confirm('<?php echo __('are_you_sure'); ?> <?php echo __('cannot_undo'); ?>')) {
        const formData = new FormData();
        formData.append('<?php echo CSRF_TOKEN_NAME; ?>', CSRF_TOKEN);
        
        fetch('<?php echo APP_URL; ?>/index.php?route=products&action=delete&id=' + id, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('<?php echo __('product_deleted'); ?>', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message || 'Error', 'error');
            }
        });
    }
}
</script>
