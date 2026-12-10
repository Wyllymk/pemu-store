<?php
/**
 * WooCommerce — checkout/thankyou.php
 * Pemu override: polished order confirmation page.
 * @version 11.2.0
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main-content" class="min-h-screen pemu-glass-bg">
    <div class="max-w-3xl mx-auto px-4 py-12">

        <?php if ( $order ) : ?>

        <?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

        <?php if ( $order->has_status( 'failed' ) ) : ?>
        <?php
        $default_order_failed_text = esc_html__( 'Unfortunately your order cannot be processed as the originating bank/merchant has declined your transaction. Please attempt your purchase again.', 'woocommerce' );
        /**
         * Filters the message shown when an order has failed.
         *
         * @param string   $message The failed order message.
         * @param WC_Order $order   The failed order.
         * @since 11.2.0
         */
        $order_failed_text = apply_filters( 'woocommerce_thankyou_order_failed_text', $default_order_failed_text, $order );
        $order_failed_text = is_string( $order_failed_text ) ? $order_failed_text : $default_order_failed_text;
        ?>
        <div class="pemu-glass rounded-2xl p-6 text-center border-red-300 dark:border-red-700">
            <p class="text-sm font-medium text-red-700 dark:text-red-300 mb-4"><?php echo wp_kses_post( $order_failed_text ); ?></p>
            <p class="flex flex-wrap justify-center gap-3">
                <a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"
                    class="inline-flex items-center gap-2 bg-brand-green hover:bg-brand-green-dark text-white font-bold px-6 py-3 rounded-xl transition-colors">
                    <?php esc_html_e( 'Pay', 'woocommerce' ); ?></a>
                <?php if ( is_user_logged_in() ) : ?>
                <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"
                    class="inline-flex items-center gap-2 border border-slate-300 dark:border-slate-600 px-6 py-3 rounded-xl font-semibold text-slate-800 dark:text-slate-100 hover:border-brand-green transition-colors">
                    <?php esc_html_e( 'My account', 'woocommerce' ); ?></a>
                <?php endif; ?>
            </p>
        </div>
        <?php else : ?>

        <!-- Success header -->
        <div class="text-center mb-8">
            <div class="relative inline-flex items-center justify-center w-24 h-24 rounded-full bg-brand-green/10 mb-6 mx-auto">
                <div class="absolute inset-0 rounded-full bg-brand-green/25 animate-ping"></div>
                <div class="relative z-10 w-16 h-16 rounded-full bg-brand-green flex items-center justify-center shadow-lg shadow-brand-green/30"
                    aria-hidden="true">
                    <?php echo pemu_icon( 'check', [ 'class' => 'w-8 h-8 text-white!' ] ); ?>
                </div>
                <div class="absolute inset-0 rounded-full border-4 border-brand-green/20"></div>
            </div>
            <p class="text-xs font-bold tracking-widest uppercase text-brand-green mb-2">
                <?php esc_html_e( 'Order Confirmed', 'pemu' ); ?>
            </p>
            <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-slate-100">
                <?php
                printf(
                    /* translators: %s: customer first name. */
                    esc_html__( 'Thank you, %s!', 'pemu' ),
                    esc_html( $order->get_billing_first_name() ?: __( 'friend', 'pemu' ) )
                );
                ?>
            </h1>
            <p class="mt-3 text-slate-600 dark:text-slate-300 text-base sm:text-lg">
                <?php esc_html_e( 'Your order is confirmed and our team is preparing it now.', 'pemu' ); ?>
            </p>
        </div>

        <!-- Order facts -->
        <div class="grid sm:grid-cols-3 gap-4 mb-6">
            <div class="pemu-glass rounded-2xl p-5 text-center">
                <div class="text-2xl mb-2" aria-hidden="true">📦</div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300 mb-1">
                    <?php esc_html_e( 'Order Number', 'pemu' ); ?></p>
                <p class="font-display font-extrabold text-lg text-slate-900 dark:text-slate-100">
                    #<?php echo esc_html( $order->get_order_number() ); ?></p>
            </div>
            <div class="pemu-glass rounded-2xl p-5 text-center">
                <div class="text-2xl mb-2" aria-hidden="true">💰</div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300 mb-1">
                    <?php esc_html_e( 'Total', 'pemu' ); ?></p>
                <p class="font-display font-extrabold text-lg text-brand-green">
                    <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></p>
            </div>
            <div class="pemu-glass rounded-2xl p-5 text-center">
                <div class="text-2xl mb-2" aria-hidden="true">💳</div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300 mb-1">
                    <?php esc_html_e( 'Payment', 'pemu' ); ?></p>
                <?php
                $pemu_gateway_title = $order->get_payment_method_title();
                if ( ! $pemu_gateway_title && function_exists( 'wc_get_payment_gateway_by_order' ) ) {
                    $pemu_gateway = wc_get_payment_gateway_by_order( $order );
                    $pemu_gateway_title = $pemu_gateway ? $pemu_gateway->get_title() : '';
                }
                ?>
                <p class="font-semibold text-sm text-slate-900 dark:text-slate-100">
                    <?php echo wp_kses_post( $pemu_gateway_title ?: __( 'To be confirmed', 'pemu' ) ); ?></p>
            </div>
        </div>

        <!-- What happens next -->
        <div class="pemu-glass rounded-2xl p-6 mb-6">
            <h2 class="font-display font-extrabold text-lg text-slate-900 dark:text-slate-100 mb-4">
                <?php esc_html_e( 'What happens next', 'pemu' ); ?></h2>
            <ol class="space-y-4 list-none p-0 m-0">
                <?php
                $pemu_steps = [
                    [ 'title' => __( 'We confirm your order', 'pemu' ), 'text' => __( 'Our team checks the stock and calls or messages you on WhatsApp.', 'pemu' ) ],
                    [ 'title' => __( 'We pack it discreetly', 'pemu' ), 'text' => __( 'Your items travel in plain packaging with no branding on the outside.', 'pemu' ) ],
                    [ 'title' => __( 'We deliver to you', 'pemu' ), 'text' => __( 'Same-day delivery in Nairobi, 1 to 4 working days upcountry. Pay on delivery or by M-Pesa.', 'pemu' ) ],
                ];
                foreach ( $pemu_steps as $index => $step ) : ?>
                <li class="flex items-start gap-3">
                    <span class="shrink-0 w-7 h-7 rounded-full bg-brand-green text-white text-xs font-bold flex items-center justify-center">
                        <?php echo esc_html( $index + 1 ); ?>
                    </span>
                    <span>
                        <span class="block text-sm font-bold text-slate-900 dark:text-slate-100"><?php echo esc_html( $step['title'] ); ?></span>
                        <span class="block text-sm text-slate-600 dark:text-slate-300 mt-0.5 leading-relaxed"><?php echo esc_html( $step['text'] ); ?></span>
                    </span>
                </li>
                <?php endforeach; ?>
            </ol>
        </div>

        <!-- Order details (WooCommerce core hooks) -->
        <div class="pemu-glass rounded-2xl p-6 woocommerce-order-details-wrap">
            <?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
            <?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>
        </div>

        <!-- Email notice -->
        <?php if ( $order->get_billing_email() ) : ?>
        <div class="flex items-center gap-3 pemu-glass rounded-2xl p-5 mt-6">
            <?php echo pemu_icon( 'mail', [ 'class' => 'w-5 h-5 text-brand-green shrink-0' ] ); ?>
            <p class="text-sm text-slate-700 dark:text-slate-200">
                <?php
                printf(
                    /* translators: %s: customer email address. */
                    esc_html__( 'A confirmation email has been sent to %s', 'pemu' ),
                    '<strong class="text-brand-green">' . esc_html( $order->get_billing_email() ) . '</strong>'
                );
                ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- CTA buttons -->
        <div class="flex flex-col sm:flex-row gap-3 mt-6">
            <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"
                class="group flex-1 flex items-center justify-center gap-2 py-4 rounded-xl !no-underline !bg-brand-navy hover:!bg-brand-navy/90 !font-bold border-0 transition-colors">
                <?php echo pemu_icon( 'package', [ 'class' => 'w-5 h-5 !text-[#a5e075]' ] ); ?>
                <span class="!text-[#a5e075]">
                    <?php esc_html_e( 'View My Orders', 'pemu' ); ?>
                </span>
            </a>

            <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"
                class="group flex-1 flex items-center justify-center gap-2 py-4 rounded-xl !no-underline pemu-glass hover:!border-brand-green !font-bold transition-colors">
                <?php echo pemu_icon( 'arrow-left', [ 'class' => 'w-5 h-5 !text-slate-800 dark:!text-slate-100 group-hover:!text-brand-green transition-colors' ] ); ?>
                <span class="!text-slate-800 dark:!text-slate-100 group-hover:!text-brand-green transition-colors">
                    <?php esc_html_e( 'Continue Shopping', 'pemu' ); ?>
                </span>
            </a>
        </div>

        <?php endif; ?>

    <?php else : ?>

    <div class="text-center py-20">
        <div class="text-6xl mb-6" aria-hidden="true">✅</div>
        <h1 class="font-display font-extrabold text-3xl text-slate-900 dark:text-slate-100">
            <?php esc_html_e( 'Thank you for your order!', 'pemu' ); ?>
        </h1>
        <p class="mt-3 text-slate-600 dark:text-slate-300">
            <?php echo wp_kses_post( apply_filters( 'woocommerce_thankyou_order_received_text', esc_html__( 'Your order has been received. We\'ll be in touch shortly.', 'pemu' ), null ) ); ?>
        </p>
        <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"
            class="inline-flex items-center gap-2 mt-8 bg-brand-green hover:bg-brand-green-dark text-white font-bold px-8 py-4 rounded-xl transition-colors">
            <?php esc_html_e( 'Continue Shopping', 'pemu' ); ?>
        </a>
    </div>

    <?php endif; ?>

    </div>
</main>
<?php get_footer(); ?>
