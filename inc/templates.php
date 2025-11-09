<?php
if (!defined('ABSPATH')) { exit; }

// Render modals in footer
add_action('wp_footer', function() {
    if (is_admin() || !function_exists('WC')) { return; }

    $cart = WC()->cart;
    $total_html = $cart ? $cart->get_cart_total() : wc_price(0);

    ?>
    <!-- Global Loader -->
    <div id="easyGlobalLoader" class="loader-overlay" aria-hidden="true">
      <div class="loader" role="status" aria-label="در حال پردازش"></div>
    </div>

    <!-- Easy Cart Modal -->
    <div class="overlay" id="easyCartModal" aria-hidden="true">
      <div class="modal" role="dialog" aria-labelledby="easyCartTitle" aria-modal="true">
        <div class="modal__header">
          <div class="modal__titlewrap">
            <button class="modal__close" data-close aria-label="بستن">×</button>
            <h2 class="modal__title" id="easyCartTitle">سبد خرید شما</h2>
          </div>
          <div class="modal__summary">
            <span>جمع کل:</span>
            <strong id="easyCartSummaryTotal"><?php echo wp_kses_post($total_html); ?></strong>
          </div>
        </div>

        <div class="divider"></div>

        <div class="modal__body" id="easyCartBody">
          <?php if ($cart && !empty($cart->get_cart())): ?>
            <?php foreach ($cart->get_cart() as $cart_item_key => $cart_item):
                $product = $cart_item['data'];
                if (!$product) continue;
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
            <?php endforeach; ?>
          <?php else: ?>
            <p>سبد خرید خالی است.</p>
          <?php endif; ?>

          <div class="coupon">
            <input class="input" type="text" placeholder="کد تخفیف" aria-label="کد تخفیف" id="easyCouponInput" />
            <button class="btn btn-muted" id="easyApplyCoupon">اعمال</button>
          </div>
        </div>

        <div class="modal__footer">
          <button class="btn btn-success btn-block" id="easyGoToCheckout">ثبت سفارش</button>
        </div>
      </div>
    </div>

    <!-- Easy Checkout Modal -->
    <div class="overlay" id="easyCheckoutModal" aria-hidden="true">
      <div class="modal" role="dialog" aria-labelledby="easyCheckoutTitle" aria-modal="true">
        <div class="modal__header">
          <h2 class="modal__title" id="easyCheckoutTitle">اطلاعات شما</h2>
          <button class="modal__close" data-close aria-label="بستن">×</button>
        </div>

        <div class="divider"></div>

        <div class="modal__body" id="easyCheckoutBody">
          <?php
          // Optional wallet balance display (supports multiple wallet plugins)
          $wallet_balance_html = '';
          $balance = null;
          if (function_exists('woo_wallet')) {
              try {
                  $balance = woo_wallet()->wallet->get_wallet_balance(get_current_user_id(), 'edit');
              } catch (Throwable $e) { /* ignore */ }
          } elseif (is_callable('get_wallet_balance')) {
              try {
                  $balance = call_user_func('get_wallet_balance', get_current_user_id());
              } catch (Throwable $e) { /* ignore */ }
          }
          // Show wallet selection ONLY for logged-in users
          if (is_user_logged_in() && $balance !== null && floatval($balance) > 0) {
              $wallet_balance_html = '<div class="payment-box">'
                . '<label class="payment-option">'
                . '<span>موجودی فعلی</span>'
                . '<strong>' . wc_price($balance) . '</strong>'
                . '</label>'
                . '<div class="payment-note">در صورت کافی نبودن موجودی، باقی مبلغ از درگاه پرداخت کسر می‌شود.</div>'
                . '</div>';
              echo $wallet_balance_html;
          }

          // Render WooCommerce checkout inside a replaceable container
          echo '<div id="easyCheckoutFormWrap">' . do_shortcode('[woocommerce_checkout]') . '</div>';
          ?>
        </div>

        <div class="modal__footer modal__footer--split">
          <button class="btn btn-success btn-block" id="easyPayNow">پرداخت در لحظه</button>
          <button class="btn btn-icon" id="easyBackToCart" aria-label="برگشت به سبد خرید">➜</button>
        </div>
      </div>
    </div>
    <?php
});