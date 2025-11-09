<?php
if (!defined('ABSPATH')) { exit; }

add_action('wp_enqueue_scripts', function() {
    // Styles
    wp_enqueue_style('elihamid-styles', ELIHAMID_PLUGIN_URL . 'assets/css/styles.css', [], '0.1.0');

    // Scripts
    wp_enqueue_script('elihamid-script', ELIHAMID_PLUGIN_URL . 'assets/js/script.js', ['jquery'], '0.1.0', true);

    // Ensure WooCommerce checkout scripts are available inside the modal for guests
    if (class_exists('WooCommerce')) {
        wp_enqueue_script('wc-checkout');
    }

    $wc_ajax_base = class_exists('WC_AJAX') ? WC_AJAX::get_endpoint('') : add_query_arg('wc-ajax', '', home_url('/'));
    $wc_add_to_cart = class_exists('WC_AJAX') ? WC_AJAX::get_endpoint('add_to_cart') : add_query_arg('wc-ajax', 'add_to_cart', home_url('/'));
    $data = [
        'ajax_url'    => admin_url('admin-ajax.php'),
        'nonce'       => wp_create_nonce('elihamid_nonce'),
        'wc_ajax_url' => $wc_ajax_base,
        'wc_add_to_cart' => $wc_add_to_cart,
        'cart_count'  => function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0,
    ];
    wp_localize_script('elihamid-script', 'easyLoginIhamid', $data);
});