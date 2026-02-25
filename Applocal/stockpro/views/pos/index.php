<?php
// POS View
$title = __('pos_system');
?>

<div class="pos-container">
    <!-- Products Panel -->
    <div class="pos-products">
        <!-- Header -->
        <div class="pos-header">
            <a href="<?php echo APP_URL; ?>/index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> <?php echo __('back'); ?>
            </a>
            
            <div class="pos-search">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="searchProduct" class="form-control" placeholder="<?php echo __('search_product'); ?>...">
                </div>
            </div>
            
            <div class="input-group" style="max-width: 200px;">
                <span class="input-group-text"><i class="bi bi-upc"></i></span>
                <input type="text" id="barcodeInput" class="form-control" placeholder="<?php echo __('scan_barcode'); ?>..." autofocus>
            </div>
        </div>
        
        <!-- Categories -->
        <div class="pos-categories">
            <button class="btn btn-sm btn-primary active" data-category=""><?php echo __('all'); ?></button>
            <?php foreach ($categories as $category): ?>
            <button class="btn btn-sm btn-outline-secondary" data-category="<?php echo $category['id']; ?>">
                <?php echo clean($category['name']); ?>
            </button>
            <?php endforeach; ?>
        </div>
        
        <!-- Products Grid -->
        <div class="pos-products-grid" id="productsGrid">
            <!-- Products loaded via AJAX -->
        </div>
    </div>
    
    <!-- Cart Panel -->
    <div class="pos-cart">
        <div class="cart-header">
            <h5 class="mb-0"><i class="bi bi-cart3"></i> <?php echo __('cart'); ?></h5>
            <span class="badge bg-primary" id="itemCount">0</span>
        </div>
        
        <div class="cart-items" id="cartItems">
            <!-- Cart items -->
        </div>
        
        <div class="cart-empty text-center py-5" id="cartEmpty">
            <i class="bi bi-cart-x" style="font-size: 4rem; color: #dee2e6;"></i>
            <p class="text-muted mt-3"><?php echo __('cart'); ?> <?php echo __('is_empty'); ?></p>
        </div>
        
        <div class="cart-summary">
            <div class="summary-row">
                <span><?php echo __('subtotal'); ?>:</span>
                <span id="subtotal"><?php echo formatCurrency(0); ?></span>
            </div>
            <div class="summary-row discount">
                <span><?php echo __('discount'); ?>:</span>
                <span id="discount">-<?php echo formatCurrency(0); ?></span>
            </div>
            <div class="summary-row">
                <span><?php echo __('tax_amount'); ?>:</span>
                <span id="tax"><?php echo formatCurrency(0); ?></span>
            </div>
            <div class="summary-row total">
                <span><?php echo __('total'); ?>:</span>
                <span id="total"><?php echo formatCurrency(0); ?></span>
            </div>
        </div>
        
        <div class="cart-actions">
            <button class="btn btn-outline-secondary" onclick="holdSale()">
                <i class="bi bi-pause"></i> <?php echo __('hold_sale'); ?>
            </button>
            <button class="btn btn-outline-danger" onclick="emptyCart()">
                <i class="bi bi-trash"></i> <?php echo __('empty_cart'); ?>
            </button>
            <button class="btn btn-primary flex-grow-1" onclick="checkout()">
                <i class="bi bi-cash-coin"></i> <?php echo __('checkout'); ?>
            </button>
        </div>
    </div>
</div>

<!-- Discount Modal -->
<div class="modal fade" id="discountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo __('apply_discount'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label"><?php echo __('discount_type'); ?></label>
                    <select class="form-select" id="discountType">
                        <option value="fixed"><?php echo __('fixed'); ?></option>
                        <option value="percentage"><?php echo __('percentage'); ?> (%)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label"><?php echo __('discount'); ?> <?php echo __('amount'); ?></label>
                    <input type="number" class="form-control" id="discountInput" value="0" min="0" step="0.01">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                <button type="button" class="btn btn-primary" onclick="applyDiscount()"><?php echo __('apply_discount'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo __('process_payment'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="amount-display">
                    <div class="label"><?php echo __('total'); ?> <?php echo __('amount'); ?></div>
                    <div class="value" id="paymentTotal"><?php echo formatCurrency(0); ?></div>
                </div>
                
                <div class="payment-section">
                    <label><?php echo __('payment_method'); ?></label>
                    <div class="payment-methods">
                        <div class="payment-method active" data-method="cash">
                            <i class="bi bi-cash-stack"></i>
                            <span><?php echo __('cash'); ?></span>
                        </div>
                        <div class="payment-method" data-method="card">
                            <i class="bi bi-credit-card"></i>
                            <span><?php echo __('card'); ?></span>
                        </div>
                        <div class="payment-method" data-method="transfer">
                            <i class="bi bi-bank"></i>
                            <span><?php echo __('transfer'); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label"><?php echo __('amount_received'); ?></label>
                    <input type="number" class="form-control form-control-lg" id="paidAmount" step="0.01">
                </div>
                
                <div class="mb-3">
                    <label class="form-label"><?php echo __('customer'); ?> (<?php echo __('optional'); ?>)</label>
                    <select class="form-select" id="customerSelect">
                        <option value=""><?php echo __('walk_in_customer'); ?></option>
                        <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo $customer['id']; ?>"><?php echo clean($customer['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                <button type="button" class="btn btn-success btn-lg" onclick="processPayment()">
                    <i class="bi bi-check-lg"></i> <?php echo __('process_payment'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Payment method selection
document.querySelectorAll('.payment-method').forEach(method => {
    method.addEventListener('click', function() {
        document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('active'));
        this.classList.add('active');
    });
});
</script>
