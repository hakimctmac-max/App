/**
 * StockPro - POS JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Cart State
    let cart = [];
    let customerId = null;
    let discount = 0;
    let discountType = 'fixed';
    
    // Elements
    const productsGrid = document.getElementById('productsGrid');
    const cartItems = document.getElementById('cartItems');
    const cartEmpty = document.getElementById('cartEmpty');
    const searchInput = document.getElementById('searchProduct');
    const barcodeInput = document.getElementById('barcodeInput');
    const subtotalEl = document.getElementById('subtotal');
    const discountEl = document.getElementById('discount');
    const taxEl = document.getElementById('tax');
    const totalEl = document.getElementById('total');
    const itemCountEl = document.getElementById('itemCount');
    
    // Initialize
    loadProducts();
    updateCart();
    
    // Search Products
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchProducts(this.value);
            }, 300);
        });
    }
    
    // Barcode Scan
    if (barcodeInput) {
        barcodeInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                scanBarcode(this.value);
                this.value = '';
            }
        });
        barcodeInput.focus();
    }
    
    // Category Filter
    document.querySelectorAll('[data-category]').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('[data-category]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            loadProducts(this.dataset.category);
        });
    });
    
    // Load Products
    function loadProducts(category = '') {
        if (!productsGrid) return;
        
        showLoading();
        
        let url = 'index.php?route=pos&action=search';
        if (category) {
            url += '&category=' + category;
        }
        
        fetch(url)
            .then(r => r.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    renderProducts(data.data);
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error loading products:', error);
            });
    }
    
    // Search Products
    function searchProducts(query) {
        if (!productsGrid || query.length < 2) return;
        
        fetch('index.php?route=pos&action=search&q=' + encodeURIComponent(query))
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    renderProducts(data.data);
                }
            })
            .catch(error => console.error('Error searching products:', error));
    }
    
    // Scan Barcode
    function scanBarcode(barcode) {
        fetch('index.php?route=pos&action=scan&barcode=' + encodeURIComponent(barcode))
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    addToCart(data.data);
                    showToast('Product added to cart', 'success');
                } else {
                    showToast(data.message || 'Product not found', 'error');
                }
            })
            .catch(error => console.error('Error scanning barcode:', error));
    }
    
    // Render Products
    function renderProducts(products) {
        if (!productsGrid) return;
        
        if (products.length === 0) {
            productsGrid.innerHTML = '<div class="col-12 text-center text-muted py-5">No products found</div>';
            return;
        }
        
        productsGrid.innerHTML = products.map(product => `
            <div class="product-card" onclick="addProductToCart(${product.id})">
                <div class="product-image">
                    ${product.image ? 
                        `<img src="${UPLOADS_URL}/products/${product.image}" alt="${product.name}">` : 
                        '<i class="bi bi-box"></i>'
                    }
                </div>
                <div class="product-info">
                    <div class="product-name">${product.name}</div>
                    <div class="product-price">${formatCurrency(product.selling_price)}</div>
                    <div class="product-stock">Stock: ${product.quantity}</div>
                </div>
            </div>
        `).join('');
    }
    
    // Add to Cart (global function)
    window.addProductToCart = function(productId) {
        fetch('index.php?route=products&action=barcode&barcode=' + productId)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    addToCart(data.data);
                } else {
                    showToast('Product not found', 'error');
                }
            });
    };
    
    // Add to Cart
    function addToCart(product) {
        const existingItem = cart.find(item => item.id === product.id);
        
        if (existingItem) {
            if (existingItem.quantity < product.quantity) {
                existingItem.quantity++;
            } else {
                showToast('Insufficient stock', 'warning');
                return;
            }
        } else {
            if (product.quantity <= 0) {
                showToast('Product out of stock', 'warning');
                return;
            }
            
            cart.push({
                id: product.id,
                name: product.name,
                price: parseFloat(product.selling_price),
                tax_rate: parseFloat(product.tax_rate),
                stock: product.quantity,
                quantity: 1
            });
        }
        
        updateCart();
    }
    
    // Update Cart
    function updateCart() {
        if (!cartItems) return;
        
        if (cart.length === 0) {
            cartItems.innerHTML = '';
            if (cartEmpty) cartEmpty.style.display = 'block';
        } else {
            if (cartEmpty) cartEmpty.style.display = 'none';
            
            cartItems.innerHTML = cart.map((item, index) => `
                <div class="cart-item">
                    <div class="item-info">
                        <div class="item-name">${item.name}</div>
                        <div class="item-price">${formatCurrency(item.price)}</div>
                    </div>
                    <div class="item-qty">
                        <button class="btn btn-sm btn-outline-secondary" onclick="updateQuantity(${index}, -1)">-</button>
                        <span>${item.quantity}</span>
                        <button class="btn btn-sm btn-outline-secondary" onclick="updateQuantity(${index}, 1)">+</button>
                    </div>
                    <div class="item-total">${formatCurrency(item.price * item.quantity)}</div>
                    <div class="item-remove" onclick="removeFromCart(${index})">
                        <i class="bi bi-trash"></i>
                    </div>
                </div>
            `).join('');
        }
        
        updateTotals();
    }
    
    // Update Quantity
    window.updateQuantity = function(index, change) {
        const item = cart[index];
        const newQty = item.quantity + change;
        
        if (newQty <= 0) {
            removeFromCart(index);
        } else if (newQty > item.stock) {
            showToast('Insufficient stock', 'warning');
        } else {
            item.quantity = newQty;
            updateCart();
        }
    };
    
    // Remove from Cart
    window.removeFromCart = function(index) {
        cart.splice(index, 1);
        updateCart();
    };
    
    // Update Totals
    function updateTotals() {
        let subtotal = 0;
        let taxAmount = 0;
        
        cart.forEach(item => {
            const itemTotal = item.price * item.quantity;
            const itemTax = itemTotal * (item.tax_rate / 100);
            subtotal += itemTotal;
            taxAmount += itemTax;
        });
        
        const discountAmount = discountType === 'percentage' ? 
            (subtotal * discount / 100) : discount;
        
        const total = subtotal - discountAmount + taxAmount;
        
        if (subtotalEl) subtotalEl.textContent = formatCurrency(subtotal);
        if (discountEl) discountEl.textContent = '-' + formatCurrency(discountAmount);
        if (taxEl) taxEl.textContent = formatCurrency(taxAmount);
        if (totalEl) totalEl.textContent = formatCurrency(total);
        if (itemCountEl) itemCountEl.textContent = cart.length;
    }
    
    // Apply Discount
    window.applyDiscount = function() {
        const discountInput = document.getElementById('discountInput');
        const discountTypeSelect = document.getElementById('discountType');
        
        if (discountInput && discountTypeSelect) {
            discount = parseFloat(discountInput.value) || 0;
            discountType = discountTypeSelect.value;
            updateTotals();
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('discountModal'));
            if (modal) modal.hide();
        }
    };
    
    // Empty Cart
    window.emptyCart = function() {
        if (cart.length === 0) return;
        
        if (confirm('Are you sure you want to empty the cart?')) {
            cart = [];
            discount = 0;
            updateCart();
        }
    };
    
    // Checkout
    window.checkout = function() {
        if (cart.length === 0) {
            showToast('Cart is empty', 'warning');
            return;
        }
        
        const total = parseFloat(totalEl.textContent) || 0;
        document.getElementById('paymentTotal').textContent = formatCurrency(total);
        
        const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
        modal.show();
    };
    
    // Process Payment
    window.processPayment = function() {
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
        const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
        const total = parseFloat(totalEl.textContent.replace(/[^0-9.]/g, '')) || 0;
        
        if (!paymentMethod) {
            showToast('Please select a payment method', 'error');
            return;
        }
        
        if (paidAmount < total && paymentMethod.value !== 'credit') {
            showToast('Insufficient amount paid', 'error');
            return;
        }
        
        const items = cart.map(item => ({
            id: item.id,
            name: item.name,
            price: item.price,
            quantity: item.quantity,
            tax_rate: item.tax_rate,
            total: item.price * item.quantity
        }));
        
        const formData = new FormData();
        formData.append('<?php echo CSRF_TOKEN_NAME; ?>', CSRF_TOKEN);
        formData.append('customer_id', customerId || '');
        formData.append('items', JSON.stringify(items));
        formData.append('subtotal', subtotalEl.textContent.replace(/[^0-9.]/g, ''));
        formData.append('discount', discount);
        formData.append('discount_type', discountType);
        formData.append('tax_amount', taxEl.textContent.replace(/[^0-9.]/g, ''));
        formData.append('total', total);
        formData.append('paid', paidAmount);
        formData.append('payment_method', paymentMethod.value);
        
        showLoading();
        
        fetch('index.php?route=pos&action=process', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                // Close payment modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('paymentModal'));
                if (modal) modal.hide();
                
                // Clear cart
                cart = [];
                discount = 0;
                updateCart();
                
                // Show receipt
                showReceipt(data.data.sale_id);
                
                showToast('Sale completed successfully', 'success');
            } else {
                showToast(data.message || 'Failed to process sale', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error processing payment:', error);
            showToast('An error occurred', 'error');
        });
    };
    
    // Show Receipt
    function showReceipt(saleId) {
        window.open('index.php?route=pos&action=receipt&id=' + saleId, '_blank');
    }
    
    // Hold Sale
    window.holdSale = function() {
        if (cart.length === 0) {
            showToast('Cart is empty', 'warning');
            return;
        }
        
        const formData = new FormData();
        formData.append('<?php echo CSRF_TOKEN_NAME; ?>', CSRF_TOKEN);
        formData.append('cart', JSON.stringify(cart));
        formData.append('customer_id', customerId || '');
        
        fetch('index.php?route=pos&action=hold', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                cart = [];
                updateCart();
                showToast('Sale held successfully', 'success');
            }
        });
    };
    
    // Resume Held Sale
    window.resumeHeldSale = function(holdId) {
        fetch('index.php?route=pos&action=resume&id=' + holdId)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    cart = JSON.parse(data.data.cart);
                    customerId = data.data.customer_id;
                    updateCart();
                    
                    const modal = bootstrap.Modal.getInstance(document.getElementById('heldSalesModal'));
                    if (modal) modal.hide();
                    
                    showToast('Sale resumed', 'success');
                }
            });
    };
    
    // Format Currency
    function formatCurrency(amount) {
        const currency = typeof POS_SETTINGS !== 'undefined' ? POS_SETTINGS.currency : 'MAD';
        return parseFloat(amount).toFixed(2) + ' ' + currency;
    }
    
    // Show Toast
    function showToast(message, type = 'info') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
        } else {
            alert(message);
        }
    }
    
    // Show/Hide Loading
    function showLoading() {
        if (typeof window.showLoading === 'function') {
            window.showLoading();
        }
    }
    
    function hideLoading() {
        if (typeof window.hideLoading === 'function') {
            window.hideLoading();
        }
    }
    
});
