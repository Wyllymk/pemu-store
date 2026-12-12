<?php
/**
 * Template Name: Returns Policy Page
 * Pemu Ventures — Returns & Refunds Policy
 */
defined('ABSPATH') || exit;

get_header();
?>

<main id="main-content" class="min-h-screen bg-gray-100 dark:bg-slate-800 relative overflow-hidden">

    <div class="absolute top-0 right-0 w-[500px] h-[500px] rounded-full bg-brand-green/5 blur-3xl pointer-events-none" aria-hidden="true"></div>
    <div class="absolute bottom-0 left-0 w-[400px] h-[400px] rounded-full bg-brand-navy/10 blur-3xl pointer-events-none" aria-hidden="true"></div>

    <div class="max-w-4xl mx-auto px-4 py-12 lg:py-16 relative z-10">

        <div class="text-center mb-12">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-brand-green/10 border border-brand-green/20 mb-5">
                <span class="w-2 h-2 rounded-full bg-brand-green shrink-0" aria-hidden="true"></span>
                <span class="text-brand-green text-xs font-bold tracking-wide uppercase"><?php esc_html_e('Legal', 'pemu'); ?></span>
            </div>
            <h1 class="font-display font-extrabold text-4xl lg:text-5xl text-slate-800 dark:text-slate-200 tracking-tight">
                <?php esc_html_e('Returns & Refunds Policy', 'pemu'); ?>
            </h1>
            <p class="mt-4 text-lg text-slate-500 dark:text-slate-400 max-w-xl mx-auto leading-relaxed">
                <?php esc_html_e('We want you to be happy with your purchase. If something is not right, we are here to help.', 'pemu'); ?>
            </p>
            <p class="mt-2 text-sm text-slate-400 dark:text-slate-500">
                <?php esc_html_e('Last updated:', 'pemu'); ?> <?php echo esc_html(date_i18n('F j, Y')); ?>
            </p>
        </div>

        <div class="space-y-8">

            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-6 sm:p-8 shadow-sm">
                <h2 class="font-display font-bold text-xl text-slate-800 dark:text-slate-200 mb-3 flex items-center gap-2">
                    <span class="w-1.5 h-6 rounded-full bg-brand-green shrink-0"></span>
                    <?php esc_html_e('1. Eligibility', 'pemu'); ?>
                </h2>
                <div class="text-slate-500 dark:text-slate-400 text-[15px] leading-relaxed space-y-3">
                    <p><?php esc_html_e('You may request a return within 7 days of receiving your order, provided the product is unopened, unused and in its original packaging.', 'pemu'); ?></p>
                    <p><?php esc_html_e('Opened or used products cannot be returned for hygiene and safety reasons, unless they arrive damaged or defective.', 'pemu'); ?></p>
                </div>
            </section>

            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-6 sm:p-8 shadow-sm">
                <h2 class="font-display font-bold text-xl text-slate-800 dark:text-slate-200 mb-3 flex items-center gap-2">
                    <span class="w-1.5 h-6 rounded-full bg-brand-green shrink-0"></span>
                    <?php esc_html_e('2. How to Request a Return', 'pemu'); ?>
                </h2>
                <div class="text-slate-500 dark:text-slate-400 text-[15px] leading-relaxed space-y-3">
                    <p><?php esc_html_e('Contact us on WhatsApp with your order number and photos of the item. We will guide you through the next steps.', 'pemu'); ?></p>
                    <p>
                        <a href="<?php echo esc_url(pemu_whatsapp_url('Hi! I would like to request a return for my order.')); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 bg-brand-green hover:bg-brand-green-dark text-white font-bold px-5 py-2.5 rounded-xl transition-colors shadow-lg shadow-brand-green/30 no-underline">
                            <?php esc_html_e('Start a Return on WhatsApp', 'pemu'); ?>
                        </a>
                    </p>
                </div>
            </section>

            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-6 sm:p-8 shadow-sm">
                <h2 class="font-display font-bold text-xl text-slate-800 dark:text-slate-200 mb-3 flex items-center gap-2">
                    <span class="w-1.5 h-6 rounded-full bg-brand-green shrink-0"></span>
                    <?php esc_html_e('3. Refunds', 'pemu'); ?>
                </h2>
                <div class="text-slate-500 dark:text-slate-400 text-[15px] leading-relaxed space-y-3">
                    <p><?php esc_html_e('Once we receive and inspect the returned item, we will process your refund within 5-7 business days.', 'pemu'); ?></p>
                    <p><?php esc_html_e('Refunds are issued to the original payment method. Shipping costs are non-refundable.', 'pemu'); ?></p>
                    <p><?php esc_html_e('If the item is defective or damaged on arrival, we will replace it or refund you in full, including shipping.', 'pemu'); ?></p>
                </div>
            </section>

            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-6 sm:p-8 shadow-sm">
                <h2 class="font-display font-bold text-xl text-slate-800 dark:text-slate-200 mb-3 flex items-center gap-2">
                    <span class="w-1.5 h-6 rounded-full bg-brand-green shrink-0"></span>
                    <?php esc_html_e('4. Contact', 'pemu'); ?>
                </h2>
                <div class="text-slate-500 dark:text-slate-400 text-[15px] leading-relaxed space-y-3">
                    <p><?php esc_html_e('Questions about returns? Reach us on WhatsApp or email.', 'pemu'); ?></p>
                    <ul class="space-y-2 list-none p-0">
                        <li class="flex items-center gap-2">
                            <span class="text-brand-green font-semibold"><?php esc_html_e('WhatsApp:', 'pemu'); ?></span>
                            <a href="<?php echo esc_url(pemu_whatsapp_url('Hi! I have a question about returns.')); ?>" target="_blank" rel="noopener noreferrer" class="text-brand-green hover:underline">+254 715 631 147</a>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-brand-green font-semibold"><?php esc_html_e('Email:', 'pemu'); ?></span>
                            <a href="mailto:<?php echo esc_attr(get_option('pemu_email', 'Pemuherbalsupplements@gmail.com')); ?>" class="text-brand-green hover:underline"><?php echo esc_html(get_option('pemu_email', 'Pemuherbalsupplements@gmail.com')); ?></a>
                        </li>
                    </ul>
                </div>
            </section>

        </div>

        <div class="text-center mt-12">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="inline-flex items-center gap-2 bg-brand-green hover:bg-brand-green-dark text-white font-bold px-8 py-4 rounded-xl transition-colors shadow-lg shadow-brand-green/30 no-underline">
                <?php esc_html_e('Back to Home', 'pemu'); ?>
            </a>
        </div>

    </div>
</main>

<?php get_footer(); ?>