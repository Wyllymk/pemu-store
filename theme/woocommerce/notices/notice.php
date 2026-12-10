<?php
/**
 * WooCommerce — notices/notice.php (info)
 * @version 10.4.0
 */
defined( 'ABSPATH' ) || exit;
if ( ! $notices ) return;
?>
<div role="status" class="woocommerce-info pemu-notice-info w-full max-w-4xl mx-auto mt-6 mb-6 px-4 space-y-3 z-50 relative" tabindex="-1">
	<?php foreach ( $notices as $notice ) : ?>
	<div class="pemu-glass flex items-start sm:items-center gap-4 border-l-4 border-brand-green rounded-2xl p-4 sm:p-5">
		<span class="shrink-0 text-brand-navy bg-brand-navy/10 dark:text-sky-300 dark:bg-sky-400/15 rounded-full p-2">
			<span class="block text-base sm:text-lg font-black leading-none" aria-hidden="true">i</span>
		</span>
		<div class="flex-1 text-slate-800 dark:text-slate-200 text-sm sm:text-base font-medium leading-relaxed [&_a]:text-brand-green dark:[&_a]:text-[#8ad35a] [&_a]:font-semibold [&_a]:underline [&_a:hover]:text-brand-green-dark [&_a:hover]:decoration-2">
			<?php echo wp_kses_post( $notice['notice'] ); ?>
		</div>
	</div>
	<?php endforeach; ?>
</div>
