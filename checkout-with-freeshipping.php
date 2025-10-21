// === 1. Add product selector above checkout ===
add_action('woocommerce_before_checkout_form', 'custom_product_selector_checkout', 5);
function custom_product_selector_checkout() {

    // Get product IDs for your two items
    $product_1_id = 59; // Replace with your first product ID
    $product_2_id = 65; // Replace with your second product ID

    // Get product data
    $product_1 = wc_get_product($product_1_id);
    $product_2 = wc_get_product($product_2_id);

    // Get images
    $product_1_img = wp_get_attachment_image_src($product_1->get_image_id(), 'medium')[0];
    $product_2_img = wp_get_attachment_image_src($product_2->get_image_id(), 'medium')[0];

    // Create nonce for security
    $nonce = wp_create_nonce('custom_product_selector_nonce');
    
    ?>
    <style>
        #custom-product-selector {
            background: #fff8e1;
            padding: 20px;
            border: 1px solid #ddd;
            margin-bottom: 25px;
            border-radius: 8px;
        }
        .product-option {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #fff;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            margin: 10px 0;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .product-option:hover {
            border-color: #c0c0c0;
            transform: translateY(-2px);
        }
        .product-option.active {
            border-color: #27ae60;
            background: #f0f9f0;
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.15);
        }
        .product-option img {
            width: 60px;
            height: 60px;
            border-radius: 6px;
            object-fit: cover;
            flex-shrink: 0;
        }
        .product-option label {
            flex: 1;
            font-weight: 600;
            cursor: pointer;
            margin: 0;
        }
        
        /* Updated Quantity Selector Styles */
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 0;
            margin-top: 10px;
            border: 2px solid #27ae60;
            border-radius: 8px;
            overflow: hidden;
            width: fit-content;
        }
        .quantity-btn {
            width: 45px;
            height: 45px;
            border: none;
            background: #27ae60;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 0;
        }
        .quantity-btn:hover {
            background: #219653;
        }
        .quantity-btn:disabled {
            background: #cccccc;
            cursor: not-allowed;
        }
        .quantity-btn:disabled:hover {
            background: #cccccc;
        }
        .quantity-display {
            width: 60px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 600;
            background: white;
            border-left: 1px solid #ddd;
            border-right: 1px solid #ddd;
        }
        
        .loading-placeholder {
            opacity: 0.7;
            pointer-events: none;
        }

        /* Hide default order summary */
        .cartflows-checkout-review-order, 
        .woocommerce-checkout-review-order-table { 
            display: none !important; 
        }

        /* Responsive */
        @media (max-width: 768px) {
            #custom-product-selector {
                padding: 15px;
            }
            .product-option {
                padding: 12px;
                flex-direction: column;
                text-align: center;
            }
            .product-option img {
                width: 80px;
                height: 80px;
            }
            .quantity-btn {
                width: 50px;
                height: 50px;
                font-size: 22px;
            }
            .quantity-display {
                width: 70px;
                height: 50px;
                font-size: 18px;
            }
        }
        
        /* Extra small devices */
        @media (max-width: 480px) {
            .quantity-btn {
                width: 55px;
                height: 55px;
                font-size: 24px;
            }
            .quantity-display {
                width: 80px;
                height: 55px;
                font-size: 20px;
            }
        }
    </style>

    <div id="custom-product-selector">
        <h3>🛍️ পণ্যটি বাছাই করুন</h3>

        <div class="product-option">
            <input type="radio" name="custom_product_choice" id="prod1" value="<?php echo esc_attr($product_1_id); ?>" checked>
            <img src="<?php echo esc_url($product_1_img); ?>" alt="<?php echo esc_attr($product_1->get_name()); ?>">
            <label for="prod1"><?php echo esc_html($product_1->get_name()); ?> — ৳<?php echo esc_html($product_1->get_price()); ?></label>
        </div>

        <div class="product-option">
            <input type="radio" name="custom_product_choice" id="prod2" value="<?php echo esc_attr($product_2_id); ?>">
            <img src="<?php echo esc_url($product_2_img); ?>" alt="<?php echo esc_attr($product_2->get_name()); ?>">
            <label for="prod2"><?php echo esc_html($product_2->get_name()); ?> — ৳<?php echo esc_html($product_2->get_price()); ?></label>
        </div>

        <div style="margin-top:15px;">
            <strong>পরিমাণ:</strong>
            <div class="quantity-selector">
                <button type="button" class="quantity-btn minus-btn" disabled>-</button>
                <div class="quantity-display">1</div>
                <button type="button" class="quantity-btn plus-btn">+</button>
            </div>
        </div>
    </div>

    <script>
    jQuery(function($){
        let updating = false;
        let currentQuantity = 1;
        
        // Function to update checkout automatically
        function updateCheckout() {
            if (updating) return;
            
            updating = true;
            let product_id = $('input[name="custom_product_choice"]:checked').val();
            let qty = currentQuantity;

            // Add loading state to place order button
            $('.woocommerce-checkout-place-order').addClass('loading-placeholder');
            
            $.ajax({
                type: 'POST',
                url: wc_checkout_params.ajax_url,
                data: {
                    action: 'custom_update_checkout_product',
                    product_id: product_id,
                    qty: qty,
                    nonce: '<?php echo $nonce; ?>'
                },
                success: function(response){
                    // Trigger WooCommerce to update checkout totals
                    $(document.body).trigger('update_checkout');
                },
                error: function(xhr, status, error){
                    console.log('Update failed: ' + error);
                },
                complete: function(){
                    updating = false;
                    // Remove loading state
                    setTimeout(function(){
                        $('.woocommerce-checkout-place-order').removeClass('loading-placeholder');
                    }, 1000);
                }
            });
        }

        // Function to update quantity display and buttons
        function updateQuantityDisplay() {
            $('.quantity-display').text(currentQuantity);
            
            // Disable minus button if quantity is 1
            if (currentQuantity <= 1) {
                $('.minus-btn').prop('disabled', true);
            } else {
                $('.minus-btn').prop('disabled', false);
            }
        }

        // Highlight selected option for products
        function highlightProductSelection() {
            $('.product-option').removeClass('active');
            $('input[name="custom_product_choice"]:checked').closest('.product-option').addClass('active');
        }

        // Initial highlight
        highlightProductSelection();
        updateQuantityDisplay();

        // AUTO-UPDATE ON PAGE LOAD
        $(document).ready(function(){
            setTimeout(function(){
                updateCheckout();
            }, 800);
        });

        // When product selection changes
        $(document).on('change', 'input[name="custom_product_choice"]', function(){
            highlightProductSelection();
            updateCheckout();
        });

        // Plus button click
        $(document).on('click', '.plus-btn', function(){
            currentQuantity++;
            updateQuantityDisplay();
            updateCheckout();
        });

        // Minus button click
        $(document).on('click', '.minus-btn', function(){
            if (currentQuantity > 1) {
                currentQuantity--;
                updateQuantityDisplay();
                updateCheckout();
            }
        });
        
        // Optional: Also allow direct input for accessibility
        $(document).on('click', '.quantity-display', function(){
            let newQty = prompt('পরিমাণ লিখুন:', currentQuantity);
            if (newQty !== null) {
                newQty = parseInt(newQty);
                if (!isNaN(newQty) && newQty >= 1) {
                    currentQuantity = newQty;
                    updateQuantityDisplay();
                    updateCheckout();
                } else {
                    alert('দয়া করে ১ বা তার বেশি সংখ্যা লিখুন।');
                }
            }
        });
    });
    </script>
    <?php
}

// === 2. Handle AJAX to update cart ===
add_action('wp_ajax_custom_update_checkout_product', 'custom_update_checkout_product');
add_action('wp_ajax_nopriv_custom_update_checkout_product', 'custom_update_checkout_product');
function custom_update_checkout_product() {
    // Check nonce for security
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'custom_product_selector_nonce')) {
        wp_die('Security check failed');
    }
    
    if (isset($_POST['product_id']) && isset($_POST['qty'])) {
        $product_id = intval($_POST['product_id']);
        $qty = intval($_POST['qty']);

        // Validate product exists and is purchasable
        $product = wc_get_product($product_id);
        if (!$product || !$product->is_purchasable()) {
            wp_send_json_error('Invalid product');
        }

        // Clear cart and add selected product
        WC()->cart->empty_cart();
        $added = WC()->cart->add_to_cart($product_id, $qty);
        
        if ($added) {
            wp_send_json_success('Cart updated successfully');
        } else {
            wp_send_json_error('Failed to add product to cart');
        }
    }
    wp_die();
}

// === 3. Pre-populate cart with default product on checkout page load ===
add_action('wp_head', 'custom_prepopulate_cart_on_checkout');
function custom_prepopulate_cart_on_checkout() {
    // Only run on checkout page
    if (!is_checkout()) return;
    
    // Only run if cart is empty
    if (WC()->cart && WC()->cart->is_empty()) {
        $default_product_id = 59; // Your default product ID
        
        // Add default product
        WC()->cart->empty_cart();
        WC()->cart->add_to_cart($default_product_id, 1);
    }
}

// === 4. Hide CartFlows default order summary ===
add_action('wp_head', function() {
    if (!is_checkout()) return;
    
    echo '<style>
        .cartflows-checkout-review-order, 
        .woocommerce-checkout-review-order-table { 
            display: none !important; 
        }
    </style>';
});