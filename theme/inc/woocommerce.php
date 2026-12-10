<?php
/**
 * Pemu Health — inc/woocommerce.php  (v2 – comprehensive fix)
 */
defined( 'ABSPATH' ) || exit;

/* 1. WRAPPERS */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content',  'woocommerce_output_content_wrapper_end', 10 );
add_action( 'woocommerce_before_main_content', function(){ echo '<main id="main-content" class="pemu-wc-main min-h-screen">'; }, 10 );
add_action( 'woocommerce_after_main_content',  function(){ echo '</main>'; }, 10 );

/* 1b. DEQUEUE WC TAB SCRIPT — we use Alpine.js tabs instead of jQuery UI tabs */
add_action( 'wp_enqueue_scripts', function() {
    if ( is_product() ) {
        // wc-single-product handles jQuery tab switching & sticky add-to-cart — we handle both ourselves
        wp_dequeue_script( 'wc-single-product' );
    }
}, 99 );

/* 2. BREADCRUMB – remove from default hook; our templates output it manually */
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

/* 2a. TOOLBAR – archive-product.php renders its own result count and sort menu */
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );

/* 2b. NOTICES – remove default placement (above breadcrumb on single product);
 * our single-product.php manually calls woocommerce_output_all_notices after breadcrumb */
remove_action( 'woocommerce_before_single_product', 'woocommerce_output_all_notices', 10 );

/* 3. LOOP SETTINGS */
add_filter( 'loop_shop_columns',  fn() => 4 );
add_filter( 'loop_shop_per_page', fn() => 12 );

/* REMOVE price from default loop hook – content-product.php handles it */
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );

/* 4. SALE BADGE */
add_filter( 'woocommerce_sale_flash', function( $html, $post, $product ){
    $reg = (float)$product->get_regular_price();
    $sal = (float)$product->get_sale_price();
    $pct = ($reg>0&&$sal>0) ? ' -'.round((($reg-$sal)/$reg)*100).'%' : '';
    return '<span class="inline-flex items-center gap-0.5 bg-red-600 text-white text-[10px] font-black tracking-wide px-2.5 py-1 rounded-full shadow-sm shadow-red-500/30 uppercase">SALE'.esc_html($pct).'</span>';
}, 10, 3 );

/* 5. CART FRAGMENTS */
add_filter( 'woocommerce_add_to_cart_fragments', 'pemu_cart_fragments' );
function pemu_cart_fragments( array $fragments ): array {
    $count = WC()->cart->get_cart_contents_count();
    // NOTE: Do NOT add a .pemu-cart-count fragment here.
    // The cart badge is fully managed by Alpine.js ($store.cart.count).
    // Returning it as a WC fragment causes WooCommerce's jQuery to swap the
    // DOM node, destroying Alpine's x-data binding and overriding CSS positioning.
    // Instead, we pass the count via a hidden data element that pemuApplyFragments reads.
    $fragments['span[data-pemu-cart-count]'] = '<span data-pemu-cart-count="' . esc_attr( $count ) . '" style="display:none;" aria-hidden="true"></span>';
    ob_start();
    echo '<div class="pemu-mini-cart-inner">';
    woocommerce_mini_cart();
    echo '</div>';
    $fragments['.pemu-mini-cart-inner'] = ob_get_clean();
    return $fragments;
}


/* 6. BREADCRUMB STYLING */
add_filter( 'woocommerce_breadcrumb_defaults', function( array $d ): array {
    $d['delimiter']   = '<span class="mx-2 text-slate-500 dark:text-slate-400 select-none" aria-hidden="true">/</span>';
    $d['wrap_before'] = '<nav aria-label="Breadcrumb" class="pemu-breadcrumb py-3"><ol class="flex flex-wrap items-center gap-1 text-sm text-slate-500 dark:text-slate-400">';
    $d['wrap_after']  = '</ol></nav>';
    $d['before']      = '<li class="breadcrumb-item">';
    $d['after']       = '</li>';
    return $d;
});

/* 7. CHECKOUT FIELDS — Tailwind classes only */
add_filter( 'woocommerce_form_field_args', function( array $args, string $key ): array {
    $args['class']       = ['form-row','mb-4'];
    $args['label_class'] = ['block','text-sm','font-semibold','mb-1.5','text-slate-800','dark:text-slate-200'];
    $args['input_class'] = ['w-full','px-4','py-3','rounded-xl','border','border-slate-200','dark:border-slate-700','bg-gray-50','dark:bg-slate-800','text-sm','text-slate-800','dark:text-slate-200','focus:outline-none','focus:border-brand-green','focus:ring-3','focus:ring-brand-green/15','transition-all','duration-200'];
    return $args;
}, 10, 2 );

/*
 * Keep the checkout short: first name, last name, county, email, phone and an
 * optional street address. Country stays as a hidden field set to Kenya so
 * shipping, taxes and payment gateways still have what they need.
 */
add_filter( 'woocommerce_checkout_fields', 'pemu_simplify_checkout_fields', 20 );
function pemu_simplify_checkout_fields( array $fields ): array {
    $billing = $fields['billing'] ?? [];
    $keep    = [];

    $order = [ 'billing_first_name', 'billing_last_name', 'billing_email', 'billing_phone', 'billing_city', 'billing_address_1' ];

    foreach ( $order as $key ) {
        if ( ! isset( $billing[ $key ] ) ) {
            continue;
        }
        $keep[ $key ] = $billing[ $key ];
        $keep[ $key ]['class'] = [ 'form-row-wide' ];
    }

    /* Explicit priorities set the visual order of the short form. */
    $priorities = [
        'billing_first_name' => 10,
        'billing_last_name'  => 20,
        'billing_city'       => 30,
        'billing_email'      => 40,
        'billing_phone'      => 50,
        'billing_address_1'  => 60,
    ];
    foreach ( $priorities as $key => $priority ) {
        if ( isset( $keep[ $key ] ) ) {
            $keep[ $key ]['priority'] = $priority;
        }
    }

    if ( isset( $keep['billing_first_name'] ) ) {
        $keep['billing_first_name']['class']       = [ 'form-row-first' ];
        $keep['billing_first_name']['placeholder'] = __( 'e.g. Jane', 'pemu' );
    }
    if ( isset( $keep['billing_last_name'] ) ) {
        $keep['billing_last_name']['class']       = [ 'form-row-last' ];
        $keep['billing_last_name']['placeholder'] = __( 'e.g. Wanjiku', 'pemu' );
    }
    if ( isset( $keep['billing_email'] ) ) {
        $keep['billing_email']['placeholder']       = __( 'you@example.com', 'pemu' );
        $keep['billing_email']['custom_attributes'] = [ 'inputmode' => 'email', 'autocomplete' => 'email' ];
    }
    if ( isset( $keep['billing_phone'] ) ) {
        $keep['billing_phone']['label']             = __( 'Phone number', 'pemu' );
        $keep['billing_phone']['placeholder']       = __( '07XX XXX XXX', 'pemu' );
        $keep['billing_phone']['required']          = true;
        $keep['billing_phone']['custom_attributes'] = [ 'inputmode' => 'tel', 'autocomplete' => 'tel' ];
    }
    if ( isset( $keep['billing_city'] ) ) {
        $keep['billing_city']['label']       = __( 'County', 'pemu' );
        $keep['billing_city']['placeholder'] = __( 'e.g. Nairobi', 'pemu' );
        $keep['billing_city']['required']    = true;
    }
    if ( isset( $keep['billing_address_1'] ) ) {
        $keep['billing_address_1']['label']       = __( 'Street address', 'pemu' );
        $keep['billing_address_1']['placeholder'] = __( 'House number, street or landmark', 'pemu' );
        $keep['billing_address_1']['required']    = false;
    }

    if ( isset( $billing['billing_country'] ) ) {
        $country                    = $billing['billing_country'];
        $country['type']            = 'hidden';
        $country['required']        = false;
        $country['label']           = '';
        $country['class']           = [];
        $country['default']         = 'KE';
        $country['custom_attributes'] = [ 'value' => 'KE' ];
        $keep['billing_country']    = $country;
    }

    $fields['billing'] = $keep;

    /* No separate shipping form: the order ships to the billing details. */
    $fields['shipping'] = [];

    return $fields;
}

/* The order ships to the billing details, so no separate shipping form. */
add_filter( 'woocommerce_ship_to_billing_address_only', '__return_true' );

add_filter( 'default_checkout_billing_country', fn() => 'KE' );
add_filter( 'default_checkout_shipping_country', fn() => 'KE' );
add_filter( 'woocommerce_checkout_get_value', function ( $value, $input ) {
    if ( 'billing_country' === $input && '' === $value ) {
        return 'KE';
    }
    return $value;
}, 10, 2 );

/* 8. CHECKOUT: Style order review table + state/country selects */
add_action( 'woocommerce_review_order_before_cart_contents', function() {
	?>
<style>
/* Order review table — styled via Tailwind-compatible CSS */
.woocommerce-checkout-review-order-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}

.woocommerce-checkout-review-order-table thead th {
    padding: 0.75rem 0.5rem;
    text-align: left;
    font-weight: 700;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    border-bottom: 1px solid #e2e8f0;
}

.dark .woocommerce-checkout-review-order-table thead th {
    color: #94a3b8;
    border-color: #334155;
}

.woocommerce-checkout-review-order-table td {
    padding: 0.75rem 0.5rem;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
    vertical-align: middle;
}

.dark .woocommerce-checkout-review-order-table td {
    color: #e2e8f0;
    border-color: #1e293b;
}

.woocommerce-checkout-review-order-table .product-name {
    font-weight: 600;
}

.woocommerce-checkout-review-order-table .product-total {
    text-align: right;
    font-weight: 700;
}

.woocommerce-checkout-review-order-table .product-quantity {
    font-weight: 500;
    color: #64748b;
}

.dark .woocommerce-checkout-review-order-table .product-quantity {
    color: #94a3b8;
}

/* Cart subtotal / shipping / total — now rendered as .pemu-summary-card blocks in review-order.php */

/* State / Country select fields */
.select2-container .select2-selection--single {
    height: auto;
    padding: 0.625rem 1rem;
    border-radius: 0.75rem;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    font-size: 0.875rem;
    color: #1e293b;
}

.dark .select2-container .select2-selection--single {
    background: #1e293b;
    border-color: #334155;
    color: #e2e8f0;
}

.select2-container .select2-selection--single .select2-selection__rendered {
    padding: 0;
    line-height: 1.5;
    color: inherit;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    top: 50%;
    transform: translateY(-50%);
    right: 0.75rem;
}

.select2-dropdown {
    border-radius: 0.75rem;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.dark .select2-dropdown {
    background: #1e293b;
    border-color: #334155;
}

.select2-results__option {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background: #6DB33F !important;
}

/* Fix WooCommerce select2 dark mode on options */
.dark .select2-results__option {
    color: #e2e8f0;
}

.dark .select2-results__option[aria-selected="true"] {
    background: #334155;
}
</style>
<?php
});

/* 9. TRUST BADGES IN CHECKOUT are printed by checkout/form-checkout.php. */

/* 9. WHATSAPP BUTTON ON PRODUCT PAGE */
/* Open flex row before qty input */
add_action( 'woocommerce_before_add_to_cart_quantity', function() {
    echo '<div class="pemu-atc-row">';
}, 10 );
/* Close flex row right after ATC button (before WA button at priority 10) */
add_action( 'woocommerce_after_add_to_cart_button', function() {
    echo '</div>';
}, 1 );

add_action( 'woocommerce_after_add_to_cart_button', 'pemu_product_whatsapp_button', 10 );
function pemu_product_whatsapp_button(): void {
    global $product;
    if ( !$product instanceof WC_Product ) return;
    $msg = "Hi Pemu Ventures! 👋\n\nI'd like to order:\n\n*{$product->get_name()}*\n".strip_tags($product->get_price_html())."\n".get_permalink()."\n\nPlease confirm. Thank you!";
    ?>
<a href="<?php echo esc_url(pemu_whatsapp_url($msg)); ?>" target="_blank" rel="noopener noreferrer"
    class="pemu-wa-btn-product flex items-center justify-center gap-2 w-full py-3 px-6 rounded-xl border-2 border-green-500 dark:border-green-400 text-green-500 dark:text-green-400 font-semibold hover:bg-green-500 dark:hover:bg-green-400 hover:text-white dark:hover:text-slate-900 transition-all duration-200">
    <?php echo pemu_icon('whatsapp',['class'=>'w-5 h-5 shrink-0']); ?>
    <?php esc_html_e('Order via WhatsApp','pemu'); ?>
</a>
<?php
}

/* 10. WHATSAPP ON CART */
remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );

add_action( 'woocommerce_proceed_to_checkout', 'pemu_cart_whatsapp_cta', 5 );
function pemu_cart_whatsapp_cta(): void {
    if (!function_exists('pemu_cart_whatsapp_message')) return;
    $url = pemu_whatsapp_url(pemu_cart_whatsapp_message());
    ?>
<a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer"
    class="flex items-center justify-center gap-2 w-full mb-3 py-3 px-6 rounded-xl border-2 border-green-500 dark:border-green-400 text-green-600 dark:text-green-400 font-semibold hover:bg-green-500 dark:hover:bg-green-400 hover:!text-white dark:hover:!text-slate-900 transition-all duration-200">
    <?php echo pemu_icon('whatsapp',['class'=>'w-5 h-5 shrink-0']); ?>
    <?php esc_html_e('Order via WhatsApp','pemu'); ?>
</a>
<?php
}

/* 11. THANK YOU PAGE CTA */
add_action( 'woocommerce_thankyou', 'pemu_thankyou_whatsapp_cta', 15 );
function pemu_thankyou_whatsapp_cta( int $order_id ): void {
    $order = wc_get_order($order_id);
    if (!$order) return;
    $msg = "Hi Pemu Ventures! 👋 I just placed Order #{$order->get_order_number()}. Please confirm and update me on delivery.";
    ?>
<div class="mt-8 p-6 rounded-2xl border border-green-500/30 bg-green-500/5 text-center">
    <p class="font-medium mb-3 text-slate-800 dark:text-slate-200">
        <?php esc_html_e('Get order updates on WhatsApp','pemu'); ?></p>
    <a href="<?php echo esc_url(pemu_whatsapp_url($msg)); ?>" target="_blank" rel="noopener noreferrer"
        class="inline-flex items-center gap-2 py-3 px-8 rounded-xl bg-green-500 text-white! font-bold hover:bg-green-600 transition-colors">
        <?php echo pemu_icon('whatsapp',['class'=>'w-5 h-5']); ?>
        <?php esc_html_e('Track Order via WhatsApp','pemu'); ?>
    </a>
</div>
<?php
}

/* 12. CUSTOM FILTER PARAMS (price handled by WC natively; add stock/sale) */
add_action( 'woocommerce_product_query', 'pemu_apply_custom_filters' );
function pemu_apply_custom_filters( WP_Query $q ): void {
    if ( !empty($_GET['instock']) ) {
        $meta   = (array)$q->get('meta_query');
        $meta[] = ['key'=>'_stock_status','value'=>'instock','compare'=>'='];
        $q->set('meta_query',$meta);
    }
    if ( !empty($_GET['onsale']) ) {
        $sale_ids = wc_get_product_ids_on_sale();
        $existing = (array)$q->get('post__in');
        $ids      = empty($existing) ? $sale_ids : array_intersect($existing,$sale_ids);
        $q->set('post__in', empty($ids) ? [0] : $ids);
    }
}

/* 13. DISABLE DEFAULT SIDEBAR */
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/* 14. NO PRODUCTS FOUND */
add_filter( 'woocommerce_no_products_found_text', fn() =>
    wp_kses(sprintf(__('No products found. <a href="%s" class="text-brand-green underline">Browse all →</a>','pemu'), esc_url(wc_get_page_permalink('shop'))),
    ['a'=>['href'=>[],'class'=>[]]])
);

/* 15. STYLE: Added-to-cart "View cart" link in product loops */
add_action( 'wp_head', function() {
    if ( ! function_exists( 'is_shop' ) ) return;
    if ( ! is_shop() && ! is_product_category() && ! is_product_tag() && ! is_product() && ! is_front_page() ) return;
    ?>
<style>
/* WooCommerce "View cart" link that appears after add-to-cart */
a.added_to_cart.wc-forward {
    display: inline-flex !important;
    align-items: center !important;
    gap: 0.375rem !important;
    padding: 0.375rem 0.75rem !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    line-height: 1 !important;
    border-radius: 9999px !important;
    background: #6db33f !important;
    color: #fff !important;
    text-decoration: none !important;
    white-space: nowrap !important;
    transition: all 0.15s ease !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12) !important;
}

.dark a.added_to_cart.wc-forward {
    background: #2d5f7e !important;
    color: #fff !important;
}

a.added_to_cart.wc-forward::before {
    content: '';
    display: inline-block;
    width: 0.75rem;
    height: 0.75rem;
    background: currentColor;
    mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'%3E%3Cpath d='M5 13l4 4L19 7' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center/contain no-repeat;
    -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'%3E%3Cpath d='M5 13l4 4L19 7' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center/contain no-repeat;
    flex-shrink: 0;
}

a.added_to_cart.wc-forward:hover {
    background: #153a52 !important;
    transform: translateY(-1px);
}

.dark a.added_to_cart.wc-forward:hover {
    background: #3a7090 !important;
}

</style>
<?php
}, 99 );

/* 16. RELATED PRODUCTS */
add_filter( 'woocommerce_output_related_products_args', function(array $a): array {
    $a['posts_per_page'] = 4; $a['columns'] = 4; return $a;
});

/* 16. REMOVE WOOCOMMERCE DEFAULT ADD-TO-CART BUTTON from loop (we have our own + button in content-product.php) */
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );

/* 17. ADD-TO-CART REDIRECT: keep users on shop page when adding via URL param */
add_filter( 'woocommerce_add_to_cart_redirect', function( $url ) {
    /* If a product is being added via ?add-to-cart=ID on a non-cart/checkout page
       (e.g. shop, home), stay put so the user sees the success notice right where they are.
       This is primarily for marketing/email links like /shop/?add-to-cart=123. */
    if ( ! is_cart() && ! is_checkout() && ! empty( $_REQUEST['add-to-cart'] ) ) {
        return remove_query_arg( [ 'add-to-cart', 'quantity', 'variation_id' ] );
    }
    return $url;
}, 10, 1 );

/* 18. STOCK URGENCY IN LOOP */
add_action( 'woocommerce_after_shop_loop_item_title', 'pemu_loop_stock_indicator', 15 );
function pemu_loop_stock_indicator(): void {
    global $product;
    if (!$product instanceof WC_Product) return;
    $ind = pemu_stock_indicator($product);
    if (!empty($ind) && in_array($ind['class'],['text-red-500','text-amber-500'],true)) {
        echo '<span class="block text-xs mt-0.5 '.esc_attr($ind['class']).'">'.esc_html($ind['label']).'</span>';
    }
}

/* 19. AJAX: Update cart item quantity */
add_action( 'wp_ajax_pemu_update_cart_qty', 'pemu_ajax_update_cart_qty' );
add_action( 'wp_ajax_nopriv_pemu_update_cart_qty', 'pemu_ajax_update_cart_qty' );
function pemu_ajax_update_cart_qty(): void {
    check_ajax_referer( 'pemu-nonce', 'nonce' );
    $key = sanitize_text_field( $_POST['cart_item_key'] ?? '' );
    $qty = absint( $_POST['quantity'] ?? 1 );
    if ( $key ) {
        WC()->cart->set_quantity( $key, $qty );
    }
    WC_AJAX::get_refreshed_fragments();
}

/* 20. AJAX: Remove cart item */
add_action( 'wp_ajax_pemu_remove_cart_item', 'pemu_ajax_remove_cart_item' );
add_action( 'wp_ajax_nopriv_pemu_remove_cart_item', 'pemu_ajax_remove_cart_item' );
function pemu_ajax_remove_cart_item(): void {
    check_ajax_referer( 'pemu-nonce', 'nonce' );
    $key = sanitize_text_field( $_POST['cart_item_key'] ?? '' );
    if ( $key ) {
        WC()->cart->remove_cart_item( $key );
    }
    WC_AJAX::get_refreshed_fragments();
}
/* 12. CHECKOUT: Ways to pay card under the payment methods */
add_action( 'woocommerce_review_order_before_submit', 'pemu_checkout_payment_methods_note', 5 );
/**
 * Lists the shop payment methods under the payment box.
 *
 * @return void
 */
function pemu_checkout_payment_methods_note(): void {
	if ( ! apply_filters( 'pemu_show_payment_methods_note', true ) ) {
		return;
	}

	$methods = array(
		array(
			'icon'  => 'M-Pesa',
			'title' => __( 'M-Pesa', 'pemu' ),
			'text'  => __( 'STK push or Paybill. Paybill number is shown when you choose M-Pesa.', 'pemu' ),
		),
		array(
			'icon'  => 'Bank',
			'title' => __( 'Bank transfer', 'pemu' ),
			'text'  => __( 'Pay into our National Bank account. We ship after the money clears.', 'pemu' ),
		),
		array(
			'icon'  => 'COD',
			'title' => __( 'Cash on delivery', 'pemu' ),
			'text'  => __( 'Available in selected Nairobi areas. Pay when the package arrives.', 'pemu' ),
		),
	);
	?>
	<div class="mt-4 mb-4 rounded-2xl border border-slate-200/70 dark:border-white/10 bg-white/60 dark:bg-slate-900/40 p-4">
		<p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">
			<?php esc_html_e( 'Ways to pay', 'pemu' ); ?>
		</p>
		<ul class="space-y-2.5">
			<?php foreach ( $methods as $method ) : ?>
			<li class="flex items-start gap-2.5">
				<span class="shrink-0 mt-0.5 inline-flex items-center justify-center rounded-md bg-brand-green/10 text-brand-green dark:text-brand-green-light text-[9px] font-bold px-1.5 py-1 min-w-[38px]">
					<?php echo esc_html( $method['icon'] ); ?>
				</span>
				<span class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
					<strong class="text-slate-800 dark:text-slate-100 font-semibold"><?php echo esc_html( $method['title'] ); ?></strong>
					&mdash; <?php echo esc_html( $method['text'] ); ?>
				</span>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( function_exists( 'pemu_whatsapp_url' ) ) : ?>
		<p class="mt-3 pt-3 border-t border-slate-200/70 dark:border-white/10 text-xs text-slate-500 dark:text-slate-400">
			<?php esc_html_e( 'Prefer WhatsApp?', 'pemu' ); ?>
			<a href="<?php echo esc_url( pemu_whatsapp_url( __( 'Hi Pemu Ventures! I need help paying for my order.', 'pemu' ) ) ); ?>"
			   target="_blank" rel="noopener noreferrer"
			   class="font-semibold text-brand-green dark:text-brand-green-light underline">
				<?php esc_html_e( 'Order or ask us here', 'pemu' ); ?>
			</a>
		</p>
		<?php endif; ?>
	</div>
	<?php
}
