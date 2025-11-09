<?php
if (!defined('ABSPATH')) { exit; }

// Limit checkout fields to first name, last name, and phone
add_filter('woocommerce_checkout_fields', function($fields) {
    if (!isset($fields['billing'])) return $fields;
    $keep = ['billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email'];
    foreach ($fields['billing'] as $key => $cfg) {
        if (!in_array($key, $keep, true)) {
            unset($fields['billing'][$key]);
        }
    }
    // Optional: remove other sections
    if (isset($fields['shipping'])) { $fields['shipping'] = []; }
    if (isset($fields['account'])) { $fields['account'] = []; }
    if (isset($fields['order'])) { unset($fields['order']); }

    // Labels and required flags
    if (isset($fields['billing']['billing_first_name'])) {
        $fields['billing']['billing_first_name']['label'] = 'نام';
        $fields['billing']['billing_first_name']['required'] = true;
        $fields['billing']['billing_first_name']['priority'] = 10;
    }
    if (isset($fields['billing']['billing_last_name'])) {
        $fields['billing']['billing_last_name']['label'] = 'نام خانوادگی';
        $fields['billing']['billing_last_name']['required'] = true;
        $fields['billing']['billing_last_name']['priority'] = 20;
    }
    if (isset($fields['billing']['billing_phone'])) {
        $fields['billing']['billing_phone']['label'] = 'شماره موبایل';
        $fields['billing']['billing_phone']['required'] = true;
        $fields['billing']['billing_phone']['priority'] = 30;
        $fields['billing']['billing_phone']['placeholder'] = '0912...';
    }
    if (isset($fields['billing']['billing_email'])) {
        $fields['billing']['billing_email']['label'] = 'ایمیل (اختیاری)';
        $fields['billing']['billing_email']['required'] = false;
        $fields['billing']['billing_email']['priority'] = 40;
        $fields['billing']['billing_email']['placeholder'] = 'your@email.com';
    }

    return $fields;
}, 20);

// Disable order notes and shipping to simplify checkout in modal
add_filter('woocommerce_enable_order_notes_field', '__return_false');
add_filter('woocommerce_shipping_enabled', '__return_false');

// Ensure guests can checkout and registration is optional
add_filter('woocommerce_checkout_registration_required', '__return_false');

// Auto-create account for guest orders after successful payment
add_action('woocommerce_payment_complete', function($order_id) {
    if (!function_exists('wc_get_order')) { return; }
    $order = wc_get_order($order_id);
    if (!$order) { return; }
    $customer_id = $order->get_user_id();
    if ($customer_id) { return; } // Already has an account

    $email = $order->get_billing_email();
    $phone = $order->get_billing_phone();
    if (!$email) { $email = 'guest-' . $order_id . '@example.com'; }

    // Priority: attach by phone if a user exists with matching billing_phone
    $attached = false;
    if ($phone) {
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
            $order->save();
            $attached = true;
        }
    }

    // If not attached by phone, attach by email if user exists
    if (!$attached && $email) {
        $user = get_user_by('email', $email);
        if ($user && isset($user->ID)) {
            $order->set_customer_id($user->ID);
            $order->save();
            return;
        }
    }

    // Create new customer
    $username = $phone ? preg_replace('/[^0-9]/', '', $phone) : '';
    if (!$username) { $username = 'guest' . $order_id; }
    $password = wp_generate_password(12, false);
    if (function_exists('wc_create_new_customer')) {
        $result = wc_create_new_customer($email, $username, $password);
        if (!is_wp_error($result)) {
            $order->set_customer_id($result);
            $order->save();
            // Store basic meta
            update_user_meta($result, 'billing_first_name', $order->get_billing_first_name());
            update_user_meta($result, 'billing_last_name', $order->get_billing_last_name());
            update_user_meta($result, 'billing_phone', $phone);
            // Optionally email credentials to user if email is provided
            if ($email && strpos($email, '@example.com') === false) {
                wp_new_user_notification($result, null, 'user');
            }
        }
    }
}, 20);

// Always set successful payments to completed (not processing)
add_filter('woocommerce_payment_complete_order_status', function($status, $order_id, $order){
    // Force to completed for all gateways/products once payment is successful
    return 'completed';
}, 10, 3);

// Safety: if gateway reaches thank-you and order is paid, mark completed
add_action('woocommerce_thankyou', function($order_id) {
    if (!function_exists('wc_get_order')) { return; }
    $order = wc_get_order($order_id);
    if (!$order) { return; }
    if ($order->has_status(array('processing','on-hold','pending'))) {
        $is_paid = method_exists($order, 'is_paid') ? $order->is_paid() : (bool) $order->get_date_paid();
        if ($is_paid) {
            $order->update_status('completed', 'Auto-completed on thank-you after successful payment');
        }
    }
}, 5);

// Auto-login on Thank You page using valid order key (improves order visibility)
add_action('template_redirect', function() {
    if (!function_exists('is_order_received_page') || !is_order_received_page()) { return; }
    $order_id = absint(get_query_var('order-received'));
    $order_key = isset($_GET['key']) ? wc_clean(wp_unslash($_GET['key'])) : '';
    // If order_id missing but key present, resolve by key
    if (!$order_id && $order_key && function_exists('wc_get_order_id_by_order_key')) {
        $resolved_id = wc_get_order_id_by_order_key($order_key);
        if ($resolved_id) { $order_id = absint($resolved_id); }
    }
    if (!$order_id) { return; }
    $order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
    if (!$order) { return; }
    $real_key = $order->get_order_key();
    // If thank-you URL lacks key, append canonical key via redirect
    if (!$order_key && $real_key) {
        $thankyou_url = $order->get_checkout_order_received_url();
        if ($thankyou_url) {
            wp_safe_redirect($thankyou_url);
            exit;
        }
    }
    // If key provided but mismatched, bail
    if ($order_key && $real_key && $real_key !== $order_key) { return; }
    $user_id = $order->get_user_id();
    if ($user_id && !is_user_logged_in()) {
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);
    }
    // Ensure order details are viewable even if user isn't logged-in, when key matches
    add_filter('woocommerce_order_is_viewable', function($is_viewable, $order_to_check) use ($order) {
        if ($order_to_check && (int) $order_to_check->get_id() === (int) $order->get_id()) {
            return true;
        }
        return $is_viewable;
    }, 10, 2);
}, 9);