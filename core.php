<?php
/*
Plugin Name: افزونه اختصاصی ثبت سفارش سریع
Description: پاپ‌آپ سبد خرید و پرداخت سریع سازگار با ووکامرس و کیف‌پول.
Version: 0.1.0
Author: Arash Fadaee
Text Domain: Easy-Sell-Arash
*/

if (!defined('ABSPATH')) { exit; }

// Define constants
define('ELIHAMID_PLUGIN_FILE', __FILE__);
define('ELIHAMID_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ELIHAMID_PLUGIN_URL', plugin_dir_url(__FILE__));

// Check WooCommerce dependency
add_action('plugins_loaded', function() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-error"><p>افزونه Easy Quick Checkout نیاز به ووکامرس دارد.</p></div>';
        });
        return;
    }

    // Includes
    require_once ELIHAMID_PLUGIN_DIR . 'inc/assets.php';
    require_once ELIHAMID_PLUGIN_DIR . 'inc/shortcodes.php';
    require_once ELIHAMID_PLUGIN_DIR . 'inc/templates.php';
    require_once ELIHAMID_PLUGIN_DIR . 'inc/checkout.php';
    require_once ELIHAMID_PLUGIN_DIR . 'inc/ajax.php';
});