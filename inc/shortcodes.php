<?php
if (!defined('ABSPATH')) { exit; }

// [easy_cart_icon]
add_shortcode('easy_cart_icon', function($atts) {
    $atts = shortcode_atts([
        'show_count' => 'yes',
        'class'      => 'easy-cart-icon-ar',
    ], $atts, 'easy_cart_icon');

    $count = function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    $is_empty = ($count === 0);

    ob_start();
    ?>
    <button type="button" id="easyOpenCartAr" class="<?php echo esc_attr($atts['class']); ?>" aria-label="سبد خرید" <?php echo $is_empty ? 'disabled aria-disabled="true"' : ''; ?>>
        <svg class="easy-cart-icon-svg-ar" width="24" height="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <g fill="none" fill-rule="evenodd" stroke-linecap="round" stroke-linejoin="round">
                <g transform="translate(2.5, 1.5)" stroke="currentColor" stroke-width="1.5">
                    <path d="M14.01373,20.0000001 L5.66590392,20.0000001 C2.59954235,20.0000001 0.247139589,18.8924486 0.915331812,14.4347827 L1.69336385,8.39359272 C2.10526317,6.16933642 3.52402748,5.31807783 4.76887874,5.31807783 L14.9473685,5.31807783 C16.2105264,5.31807783 17.5469108,6.23340964 18.0228834,8.39359272 L18.8009154,14.4347827 C19.3684211,18.3890161 17.0800916,20.0000001 14.01373,20.0000001 Z"></path>
                    <path d="M14.1510298,5.09839819 C14.1510298,2.71232585 12.216736,0.7779932 9.83066366,0.7779932 L9.83066366,0.7779932 C8.68166274,0.773163349 7.57805185,1.22619323 6.76386233,2.03694736 C5.9496728,2.84770148 5.49199087,3.94938696 5.49199087,5.09839819 L5.49199087,5.09839819" opacity="0.4"></path>
                    <line x1="12.7963387" y1="9.60183071" x2="12.7505721" y2="9.60183071"></line>
                    <line x1="6.96567509" y1="9.60183071" x2="6.9199085" y2="9.60183071"></line>
                </g>
            </g>
        </svg>
        <?php if ($atts['show_count'] === 'yes'): ?>
            <span class="easy-cart-count-ar" aria-hidden="true"><?php echo (int) $count; ?></span>
        <?php endif; ?>
    </button>
    <style>
.easy-cart-icon-ar {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 8px 12px;
    border: none;
    border-radius: 10px;
    background-color: #ffffff00 !important;
    color: #3d3c3c !important;
    cursor: pointer;
    transition: background-color 0.2s ease, transform 0.1s ease;
	padding-bottom:12px !important
}
      .easy-cart-icon-ar:hover { background-color: #e8e8e8e9; }
      .easy-cart-icon-ar:active { transform: translateY(1px); }
      .easy-cart-icon-ar[disabled] {
        opacity: 0.6;
        cursor: not-allowed;
      }
      .easy-cart-icon-svg-ar { width: 24px; height: 24px; }
      .easy-cart-count-ar {
        position: absolute;
        top: -6px;
        right: -6px;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 9px;
        background-color: #dc3545;
        color: #fff;
        font-size: 12px;
        line-height: 18px;
        text-align: center;
        box-shadow: 0 0 0 2px #fff;
      }
    </style>
    <?php
    return ob_get_clean();
});