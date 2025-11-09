<?php
if (!defined('ABSPATH')) { exit; }

// Refresh cart HTML
function elihamid_render_cart_html() {
    if (!function_exists('WC')) { return '<p>سبد خرید خالی است.</p>'; }
    $cart = WC()->cart;
    ob_start();
    if ($cart && !empty($cart->get_cart())) {
        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            $product = $cart_item['data'];
            if (!$product) { continue; }
            $title = $product->get_name();
            $price = wc_price($product->get_price());
            $image = $product->get_image('thumbnail');
            ?>
            <div class="cart-item">
              <button class="cart-item__remove" title="حذف" data-cart-key="<?php echo esc_attr($cart_item_key); ?>">×</button>
              <div class="cart-item__content">
                <div class="cart-item__details">
                  <div class="cart-item__title"><?php echo esc_html($title); ?></div>
                  <div class="cart-item__price"><?php echo wp_kses_post($price); ?></div>
                </div>
                <div class="cart-item__image" aria-hidden="true"><?php echo $image; ?></div>
              </div>
            </div>
            <?php
        }
    } else {
        echo '<p>سبد خرید خالی است.</p>';
    }
    ?>
    <div class="coupon">
      <input class="input" type="text" placeholder="کد تخفیف" aria-label="کد تخفیف" id="easyCouponInput" />
      <button class="btn btn-muted" id="easyApplyCoupon">اعمال</button>
    </div>
    <?php
    return ob_get_clean();
}

function elihamid_ajax_get_cart() {
    // Suppress PHP notices/warnings that could corrupt JSON
    if (function_exists('ini_set')) {
        @ini_set('display_errors', '0');
        @ini_set('zlib.output_compression', 'Off');
    }
    check_ajax_referer('elihamid_nonce', 'nonce');
    if (!function_exists('WC')) {
        wp_send_json_error(['message' => 'woocommerce not active']);
    }
    $cart = WC()->cart;
    $html = elihamid_render_cart_html();
    $total = $cart ? $cart->get_cart_total() : wc_price(0);
    $count = $cart ? $cart->get_cart_contents_count() : 0;
    wp_send_json_success([
        'html'  => $html,
        'total' => $total,
        'count' => $count,
    ]);
}
add_action('wp_ajax_elihamid_get_cart', 'elihamid_ajax_get_cart');
add_action('wp_ajax_nopriv_elihamid_get_cart', 'elihamid_ajax_get_cart');

// Apply coupon
function elihamid_ajax_apply_coupon() {
    // Suppress PHP notices/warnings that could corrupt JSON
    if (function_exists('ini_set')) {
        @ini_set('display_errors', '0');
        @ini_set('zlib.output_compression', 'Off');
    }
    check_ajax_referer('elihamid_nonce', 'nonce');
    if (!function_exists('WC')) {
        wp_send_json_error(['message' => 'woocommerce not active']);
    }
    $code = isset($_POST['code']) ? wc_clean(wp_unslash($_POST['code'])) : '';
    if (!$code) {
        wp_send_json_error(['message' => 'کد تخفیف نامعتبر است']);
    }
    $success = WC()->cart->apply_coupon($code);
    if (!$success) {
        $message = 'اعمال کد تخفیف ناموفق بود';
        if (function_exists('wc_get_notices')) {
            $errors = wc_get_notices('error');
            if (!empty($errors)) {
                $first = reset($errors);
                if (is_array($first) && isset($first['notice'])) {
                    $message = wp_strip_all_tags($first['notice']);
                }
            }
            if (function_exists('wc_clear_notices')) { wc_clear_notices(); }
        }
        wp_send_json_error(['message' => $message]);
    }
    WC()->cart->calculate_totals();
    wp_send_json_success(['message' => 'کد تخفیف اعمال شد']);
}
add_action('wp_ajax_elihamid_apply_coupon', 'elihamid_ajax_apply_coupon');
add_action('wp_ajax_nopriv_elihamid_apply_coupon', 'elihamid_ajax_apply_coupon');

// Remove cart item
function elihamid_ajax_remove_item() {
    // Suppress PHP notices/warnings that could corrupt JSON
    if (function_exists('ini_set')) {
        @ini_set('display_errors', '0');
        @ini_set('zlib.output_compression', 'Off');
    }
    check_ajax_referer('elihamid_nonce', 'nonce');
    if (!function_exists('WC')) {
        wp_send_json_error(['message' => 'woocommerce not active']);
    }
    $key = isset($_POST['key']) ? wc_clean(wp_unslash($_POST['key'])) : '';
    if (!$key) {
        wp_send_json_error(['message' => 'آیتم نامعتبر']);
    }
    $removed = WC()->cart->remove_cart_item($key);
    if (!$removed) {
        wp_send_json_error(['message' => 'حذف انجام نشد']);
    }
    WC()->cart->calculate_totals();
    wp_send_json_success(['message' => 'آیتم حذف شد']);
}
add_action('wp_ajax_elihamid_remove_item', 'elihamid_ajax_remove_item');
add_action('wp_ajax_nopriv_elihamid_remove_item', 'elihamid_ajax_remove_item');

// Pay now: create order, apply wallet deduction (full/partial), and redirect to gateway
function elihamid_ajax_pay_now() {
    // Suppress PHP notices/warnings that could corrupt JSON
    if (function_exists('ini_set')) {
        @ini_set('display_errors', '0');
        @ini_set('zlib.output_compression', 'Off');
    }
    check_ajax_referer('elihamid_nonce', 'nonce');
    if (!function_exists('WC')) {
        wp_send_json_error(['message' => 'woocommerce not active']);
    }
    $cart = WC()->cart;
    if (!$cart || $cart->is_empty()) {
        wp_send_json_error(['message' => 'سبد خرید خالی است']);
    }

    // Read minimal billing fields
    $first_name = isset($_POST['billing_first_name']) ? wc_clean(wp_unslash($_POST['billing_first_name'])) : '';
    $last_name  = isset($_POST['billing_last_name']) ? wc_clean(wp_unslash($_POST['billing_last_name'])) : '';
    $phone      = isset($_POST['billing_phone']) ? wc_clean(wp_unslash($_POST['billing_phone'])) : '';
    $email      = isset($_POST['billing_email']) ? sanitize_email(wp_unslash($_POST['billing_email'])) : '';
    if (!$email) { $email = 'guest-' . time() . '@example.com'; }

    $use_wallet = !empty($_POST['use_wallet']) ? (int) $_POST['use_wallet'] : 0;

    // Build order from cart
    $order = wc_create_order();
    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        $product = $cart_item['data'];
        if (!$product) { continue; }
        $order->add_product($product, $cart_item['quantity']);
    }
    if (is_user_logged_in()) { $order->set_customer_id(get_current_user_id()); }
    // If guest and phone provided, try attach to existing user by phone meta
    if (!is_user_logged_in() && $phone) {
        $phone_raw = preg_replace('/[^0-9+]/', '', $phone);
        $users = get_users([
            'meta_key'   => 'billing_phone',
            'meta_value' => $phone,
            'number'     => 1,
            'fields'     => ['ID'],
        ]);
        if (empty($users) && $phone_raw && $phone_raw !== $phone) {
            $users = get_users([
                'meta_key'   => 'billing_phone',
                'meta_value' => $phone_raw,
                'number'     => 1,
                'fields'     => ['ID'],
            ]);
        }
        if (!empty($users)) {
            $order->set_customer_id($users[0]->ID);
        }
    }
    // Minimal billing data
    $order->set_billing_first_name($first_name ?: '');
    $order->set_billing_last_name($last_name ?: '');
    $order->set_billing_phone($phone ?: '');
    $order->set_billing_email($email ?: '');
    $order->calculate_totals();

    $wallet_deducted = 0.0;
    if ($use_wallet && is_user_logged_in()) {
        $balance = null;
        try {
            if (function_exists('woo_wallet')) {
                $balance = floatval(woo_wallet()->wallet->get_wallet_balance(get_current_user_id(), 'edit'));
            } elseif (is_callable('get_wallet_balance')) {
                $balance = floatval(call_user_func('get_wallet_balance', get_current_user_id()));
            }
        } catch (Throwable $e) {
            $balance = null;
        }

        if ($balance !== null && $balance > 0) {
            $total = floatval($order->get_total());
            if ($balance >= $total) {
                // Full cover by wallet
                try {
                    if (function_exists('woo_wallet')) {
                        woo_wallet()->wallet->debit(get_current_user_id(), $total, __('Wallet payment', 'easy-login-ihamid'), $order->get_id());
                    }
                } catch (Throwable $e) { /* ignore */ }

                $order->add_order_note('پرداخت کامل با کیف پول');
                $order->payment_complete();
                WC()->cart->empty_cart();
                wp_send_json_success([
                    'completed' => true,
                    'redirect_url' => $order->get_checkout_order_received_url(),
                ]);
            } else {
                // Partial: deduct wallet and reduce order total via negative fee
                $wallet_deducted = $balance;
                try {
                    if (function_exists('woo_wallet')) {
                        woo_wallet()->wallet->debit(get_current_user_id(), $wallet_deducted, __('Wallet partial payment', 'easy-login-ihamid'), $order->get_id());
                    }
                } catch (Throwable $e) { /* ignore */ }
                $fee = new WC_Order_Item_Fee();
                $fee->set_name('Wallet deduction');
                $fee->set_total(-$wallet_deducted);
                $order->add_item($fee);
                $order->calculate_totals();
            }
        }
    }

    // Choose default available gateway
    $gateways_obj = WC()->payment_gateways();
    $gateways = is_object($gateways_obj) ? $gateways_obj->get_available_payment_gateways() : [];
    if (empty($gateways)) {
        wp_send_json_error(['message' => 'هیچ درگاه پرداختی فعال نیست']);
    }
    $chosen_id = isset($_POST['payment_method']) ? wc_clean(wp_unslash($_POST['payment_method'])) : '';
    $gateway = null;
    // Prefer explicitly chosen non-wallet gateway
    if ($chosen_id && isset($gateways[$chosen_id]) && stripos($chosen_id, 'wallet') === false) {
        $gateway = $gateways[$chosen_id];
    }
    // Fallback: pick first non-wallet gateway
    if (!$gateway) {
        foreach ($gateways as $gw) {
            if (stripos($gw->id, 'wallet') === false) { $gateway = $gw; break; }
        }
    }
    if (!$gateway) { wp_send_json_error(['message' => 'درگاه پرداخت در دسترس نیست']); }

    $order->set_payment_method($gateway);
    $order->save();
    // Initiate gateway payment to get redirect
    $result = $gateway->process_payment($order->get_id());
    if (is_array($result) && !empty($result['redirect'])) {
        WC()->cart->empty_cart();
        wp_send_json_success(['redirect_url' => $result['redirect']]);
    }
    wp_send_json_error(['message' => 'امکان انتقال به درگاه پرداخت وجود ندارد']);
}
add_action('wp_ajax_elihamid_pay_now', 'elihamid_ajax_pay_now');
add_action('wp_ajax_nopriv_elihamid_pay_now', 'elihamid_ajax_pay_now');

// Fetch checkout form HTML for modal (fixes initial render timing)
function elihamid_ajax_get_checkout() {
    // Suppress PHP notices/warnings that could corrupt JSON
    if (function_exists('ini_set')) {
        @ini_set('display_errors', '0');
        @ini_set('zlib.output_compression', 'Off');
    }
    check_ajax_referer('elihamid_nonce', 'nonce');
    if (!function_exists('WC')) {
        wp_send_json_error(['message' => 'woocommerce not active']);
    }
    // Ensure totals are up-to-date
    if (WC()->cart) { WC()->cart->calculate_totals(); }
    $html = do_shortcode('[woocommerce_checkout]');
    wp_send_json_success(['html' => $html]);
}
add_action('wp_ajax_elihamid_get_checkout', 'elihamid_ajax_get_checkout');
add_action('wp_ajax_nopriv_elihamid_get_checkout', 'elihamid_ajax_get_checkout');