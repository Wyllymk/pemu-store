<?php
/**
 * WooCommerce checkout/form-checkout.php — Pemu override
 * ALL WC hooks preserved.
 * @version 9.4.0
 */
defined('ABSPATH') || exit;

if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
  echo esc_html(apply_filters('woocommerce_checkout_must_be_logged_in_message', __('You must be logged in to checkout.','woocommerce')));
  get_footer(); return;
}

get_header();
?>
<main id="main-content" class="min-h-screen pemu-glass-bg">

    <!-- Progress steps -->
    <div class="pemu-glass border-b border-slate-900/10 dark:border-white/10">
        <div class="max-w-7xl mx-auto px-4 py-5">
            <ol class="list-none flex items-center justify-center gap-2 sm:gap-6 text-xs sm:text-sm"
                aria-label="Checkout progress">
                <li class="flex items-center gap-2 text-brand-green">
                    <span
                        class="w-7 h-7 rounded-full bg-brand-green text-white font-bold flex items-center justify-center text-xs">✓</span>
                    <span class="font-bold hidden sm:inline">Cart</span>
                </li>
                <li class="w-8 sm:w-16 h-0.5 bg-brand-green rounded"></li>
                <li class="flex items-center gap-2 text-brand-green" aria-current="step">
                    <span
                        class="w-7 h-7 rounded-full bg-brand-green text-white font-bold flex items-center justify-center text-xs">2</span>
                    <span class="font-bold hidden sm:inline">Checkout</span>
                </li>
                <li class="w-8 sm:w-16 h-0.5 bg-slate-200 dark:bg-slate-700 rounded"></li>
                <li class="flex items-center gap-2 text-slate-500 dark:text-slate-400">
                    <span
                        class="w-7 h-7 rounded-full bg-slate-200 dark:bg-slate-700 font-bold flex items-center justify-center text-xs">3</span>
                    <span class="font-bold hidden sm:inline">Confirmation</span>
                </li>
            </ol>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 py-8">
        <?php do_action('woocommerce_before_checkout_form', $checkout); ?>

        <form name="checkout" method="post" class="checkout woocommerce-checkout"
            action="<?php echo esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data" x-data="placeOrderBtn"
            x-init="init()">

            <div class="grid lg:grid-cols-[1fr_380px] gap-6 items-start">

                <!-- LEFT: FIELDS -->
                <div class="space-y-5">

                    <?php if ($checkout->get_checkout_fields()): ?>
                    <?php do_action('woocommerce_checkout_before_customer_details'); ?>

                    <!-- Contact -->
                    <section class="pemu-glass rounded-2xl p-6">
                        <?php if (!is_user_logged_in() && $checkout->is_registration_enabled()): ?>
                        <div class="flex items-center justify-between mb-5">
                            <h2 class="font-display font-bold text-xl text-slate-800 dark:text-slate-200">Contact</h2>

                            <a href="<?php echo esc_url(wc_get_account_endpoint_url('dashboard')); ?>"
                                class="text-xs text-brand-green font-semibold hover:underline">Have an account? Log
                                in</a>

                        </div>
                        <?php endif; ?>
                        <div id="customer_details">
                            <?php do_action('woocommerce_checkout_billing'); ?>
                        </div>
                    </section>

                    <?php do_action('woocommerce_checkout_after_customer_details'); ?>
                    <?php endif; ?>

                </div><!-- /left -->

                <!-- RIGHT: SUMMARY + PAYMENT -->
                <div class="space-y-5 lg:sticky lg:top-24">

                    <!-- Order review -->
                    <div class="pemu-glass rounded-2xl overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-900/10 dark:border-white/10">
                            <h2 class="font-display font-extrabold text-lg text-slate-900 dark:text-slate-100">Order Summary
                            </h2>
                        </div>
                        <div class="p-6" x-data="shippingMethods">
                            <?php do_action('woocommerce_checkout_before_order_review_heading'); ?>
                            <?php /* Core prints the review table and the payment methods here. */ ?>
                            <?php do_action('woocommerce_checkout_order_review'); ?>
                        </div>
                    </div>

                    <!-- Trust badges -->
                    <div class="pemu-glass rounded-2xl p-5">
                        <div class="grid grid-cols-2 gap-x-4 gap-y-4">
                            <?php
                            $pemu_badges = [
                                [ 'icon' => 'lock',  'title' => __( 'SSL Secured', 'pemu' ),      'sub' => __( '256-bit encryption', 'pemu' ) ],
                                [ 'icon' => 'refresh','title' => __( '7-Day Returns', 'pemu' ),   'sub' => __( 'Unopened items', 'pemu' ) ],
                                [ 'icon' => 'check', 'title' => __( '100% Authentic', 'pemu' ),   'sub' => __( 'Lab tested', 'pemu' ) ],
                                [ 'icon' => 'truck', 'title' => __( 'Fast Delivery', 'pemu' ),    'sub' => __( 'Same-day Nairobi', 'pemu' ) ],
                            ];
                            foreach ( $pemu_badges as $badge ) : ?>
                            <div class="flex items-start gap-2.5">
                                <span class="shrink-0 mt-0.5 w-8 h-8 rounded-full bg-brand-green/10 text-brand-green flex items-center justify-center">
                                    <?php echo pemu_icon( $badge['icon'], [ 'class' => 'w-4 h-4' ] ); ?>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-bold text-slate-800 dark:text-slate-100 leading-tight"><?php echo esc_html( $badge['title'] ); ?></span>
                                    <span class="block text-[11px] text-slate-600 dark:text-slate-300 leading-tight mt-0.5"><?php echo esc_html( $badge['sub'] ); ?></span>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Terms -->
                    <p class="text-[11px] text-slate-600 dark:text-slate-300 text-center leading-relaxed">
                        By placing your order you agree to our
                        <a href="<?php echo esc_url(get_privacy_policy_url() ?: '#'); ?>"
                            class="underline! hover:text-brand-green">Privacy Policy</a>.
                    </p>
                </div><!-- /right -->

            </div><!-- /grid -->
        </form>

        <?php do_action('woocommerce_after_checkout_form', $checkout); ?>
    </div>

</main>
<?php get_footer(); ?>