<?php
/**
 * Pemu — inc/enqueue.php
 * Alpine.js loaded via CDN in header.php (core + persist + mask plugins).
 * Only theme-specific JS assets are enqueued here.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'pemu_enqueue_assets' );
function pemu_enqueue_assets(): void {
	$ver = wp_get_theme()->get( 'Version' );


	/* 1. Theme-toggle — INLINE in <head> to prevent FOUC (loaded via wp_head hook) */
	wp_enqueue_style( 'pemu-css', get_stylesheet_uri(), array(), $ver );

	/* Fonts are self-hosted in assets/fonts and bundled into style.css. */
	/* Single unified JS file — all Alpine components + WC bridge */
	wp_enqueue_script( 'pemu-js', get_template_directory_uri() . '/js/script.min.js', array('jquery'), $ver, true );

	wp_localize_script( 'pemu-js', 'pemuData', [
		'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
		'wcAjaxUrl'   => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
		'homeUrl'     => home_url( '/' ),
		'shopUrl'     => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop' ),
		'cartUrl'     => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart' ),
		'checkoutUrl' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout' ),
		'nonce'       => wp_create_nonce( 'pemu-nonce' ),
		'wcNonce'     => wp_create_nonce( 'woocommerce-cart' ),
		'currency'    => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'KES',
		'cartCount'   => ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0,
	] );

	if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() || is_front_page() ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}

	if ( is_singular() && comments_open() ) {
		wp_enqueue_script( 'comment-reply' );
	}
}

/* Preload the two self-hosted variable fonts for a faster first paint. */
add_action( 'wp_head', 'pemu_font_preload', 1 );
function pemu_font_preload(): void {
	foreach ( [ 'dm-sans-latin.woff2', 'nunito-latin.woff2' ] as $font ) {
		$path = get_theme_file_path( 'assets/fonts/' . $font );
		if ( ! file_exists( $path ) ) {
			continue;
		}
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_theme_file_uri( 'assets/fonts/' . $font ) )
		);
	}
}

/* Remove WC default CSS — Tailwind CDN handles all styling */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/* Inline theme boot in <head> before any paint (prevents a light/dark flash). */
add_action( 'wp_head', 'pemu_inline_theme_toggle', 1 );
function pemu_inline_theme_toggle(): void {
	?>
<script id="pemu-theme-toggle">
(function () {
	var html = document.documentElement;
	var pref = 'system';
	try { pref = localStorage.getItem('pemu-theme') || 'system'; } catch (e) {}
	var isDark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
	html.classList.toggle('dark', isDark);
	html.classList.toggle('light', !isDark);
	html.setAttribute('data-theme', isDark ? 'dark' : 'light');
	html.style.colorScheme = isDark ? 'dark' : 'light';
})();
</script>
	<?php
}

/* Admin notice — outdated templates (safe version) */
add_action( 'admin_notices', 'pemu_wc_template_notice' );
function pemu_wc_template_notice(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'WC' ) ) return;
	if ( ! class_exists( 'WC_Admin_Status' ) ) return;
	$outdated = [];
	try {
		$core_templates = WC_Admin_Status::scan_template_files( WC()->plugin_path() . '/templates/' );
		foreach ( $core_templates as $file ) {
			$theme_file = locate_template( [ 'woocommerce/' . $file, $file ] );
			if ( ! $theme_file ) continue;
			$core_version  = WC_Admin_Status::get_file_version( WC()->plugin_path() . '/templates/' . $file );
			$theme_version = WC_Admin_Status::get_file_version( $theme_file );
			if ( $core_version && $theme_version && version_compare( $theme_version, $core_version, '<' ) ) {
				$outdated[] = $file;
			}
		}
	} catch ( \Throwable $e ) { return; }
	if ( ! empty( $outdated ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( 'Pemu Theme: %d WooCommerce template override(s) may be outdated.', 'pemu' ), count( $outdated ) ) ) . '</p></div>';
	}
}