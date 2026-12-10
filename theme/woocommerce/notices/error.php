<?php
/**
 * WooCommerce — notices/error.php
 * @version 8.6.0
 */
defined( 'ABSPATH' ) || exit;
if ( ! $notices ) return;
?>
<div role="alert" class="woocommerce-error pemu-notice-error w-full max-w-4xl mx-auto mt-6 mb-6 px-4 space-y-3 z-50 relative focus:outline-none" tabindex="-1">
	<?php foreach ( $notices as $notice ) : ?>
	<div class="pemu-glass flex items-start sm:items-center gap-4 border-l-4 border-red-600 rounded-2xl p-4 sm:p-5">
		<span class="shrink-0 text-red-600 bg-red-600/10 rounded-full p-2">
			<span class="block text-base sm:text-lg font-black leading-none" aria-hidden="true">!</span>
		</span>
		<div class="flex-1 text-slate-800 dark:text-slate-200 text-sm sm:text-base font-medium leading-relaxed [&_a]:text-amber-700 dark:[&_a]:text-amber-300 [&_a]:font-semibold [&_a]:underline [&_a:hover]:text-amber-800 dark:[&_a:hover]:decoration-2">
			<?php echo wp_kses_post( $notice['notice'] ); ?>
		</div>
	</div>
	<?php endforeach; ?>
</div>
