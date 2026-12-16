<?php

/**
 * Pemu Ventures — functions.php
 */
defined('ABSPATH') || exit;

$pemu_modules = ['inc/helpers.php','inc/setup.php','inc/enqueue.php','inc/woocommerce.php','inc/admin.php','inc/seo.php','inc/whatsapp.php','inc/customizer.php','inc/updater.php'];
foreach ($pemu_modules as $m) {
    $path = get_theme_file_path($m);
    if (file_exists($path)) require_once $path;
}

/* Auto-create FAQ, Terms & Conditions pages on theme activation */
add_action('after_switch_theme','pemu_create_default_pages');
function pemu_create_default_pages(): void {
    $pages = [
        'faq'                => ['title'=>'FAQ',                 'template'=>'page-faq.php'],
        'privacy-policy'     => ['title'=>'Privacy Policy',     'template'=>''],
        'terms-and-conditions'=> ['title'=>'Terms & Conditions', 'template'=>'page-terms.php'],
    ];
    foreach ($pages as $slug => $data) {
        if (!get_page_by_path($slug)) {
            $id = wp_insert_post(['post_title'=>$data['title'],'post_name'=>$slug,'post_status'=>'publish','post_type'=>'page','comment_status'=>'closed']);
            if ($id && $data['template']) update_post_meta($id,'_wp_page_template',$data['template']);
        }
    }
    // Store business info defaults
    $defaults = ['pemu_whatsapp_number'=>'254715631147','pemu_email'=>'Pemuherbalsupplements@gmail.com','pemu_address'=>'Nairobi, Kenya','pemu_social_tiktok'=>'https://tiktok.com/@pemuventures','pemu_social_instagram'=>'https://instagram.com/pesh_muturi'];
    foreach ($defaults as $k=>$v) { if (!get_option($k)) update_option($k,$v); }
}

/*
 * Use the classic WooCommerce cart and checkout templates.
 *
 * The block versions ship their own styles, and this theme turns the
 * WooCommerce core styles off. Switching the two pages to the classic
 * shortcodes keeps the theme's custom cart and checkout design working.
 * Runs once, and only when a page still contains the block version.
 */
add_action( 'init', 'pemu_use_classic_woocommerce_pages', 20 );
function pemu_use_classic_woocommerce_pages(): void {
	if ( '2' === get_option( 'pemu_classic_pages' ) ) {
		return;
	}

	$pages = [
		'cart'     => [ 'block' => 'wp:woocommerce/cart',     'shortcode' => '[woocommerce_cart]' ],
		'checkout' => [ 'block' => 'wp:woocommerce/checkout', 'shortcode' => '[woocommerce_checkout]' ],
	];

	foreach ( $pages as $slug => $data ) {
		$page = get_page_by_path( $slug );
		if ( ! $page instanceof WP_Post ) {
			continue;
		}
		if ( false !== strpos( $page->post_content, $data['block'] ) ) {
			wp_update_post( [
				'ID'           => $page->ID,
				'post_content' => $data['shortcode'],
			] );
		}
	}

	update_option( 'pemu_classic_pages', '2' );
}

/* Set Terms & Conditions page for WooCommerce */
add_filter('woocommerce_checkout_terms_and_conditions_page_id','pemu_wc_terms_page_id');
function pemu_wc_terms_page_id(): int {
    $page = get_page_by_path('terms-and-conditions');
    return $page ? $page->ID : 0;
}


/* Single product: link to Health Tip article (hooked late so inc/woocommerce.php need not change) */
add_action( 'woocommerce_single_product_summary', 'pemu_single_product_article_link', 45 );
if ( ! function_exists( 'pemu_single_product_article_link' ) ) {
    function pemu_single_product_article_link(): void {
        global $product;
        if ( ! ( $product instanceof WC_Product ) ) {
            $product = wc_get_product( get_the_ID() );
        }
        if ( ! ( $product instanceof WC_Product ) ) {
            return;
        }
        $pid = (int) get_the_ID();
        $post_id = 0;
        $q = new WP_Query( [
            'post_type'      => 'post',
            'posts_per_page' => 1,
            'post_status'    => ['publish','future'],
            'meta_key'       => '_pemu_product_id',
            'meta_value'     => $pid,
            'meta_compare'   => '=',
            'meta_type'      => 'NUMERIC',
            'no_found_rows'  => true,
        ] );
        if ( $q->have_posts() ) {
            $q->the_post();
            $post_id = get_the_ID();
            wp_reset_postdata();
        }
        if ( ! $post_id ) {
            global $wpdb;
            $like = '%' . $wpdb->esc_like( home_url( '/product/' . $product->get_slug() . '/' ) ) . '%';
            $post_id = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type='post' AND post_status IN ('publish','future') AND post_content LIKE %s LIMIT 1",
                $like
            ) );
        }
        if ( ! $post_id ) {
            return;
        }
        $p = get_post( $post_id );
        if ( ! $p ) {
            return;
        }
        $url = get_permalink( $p );
        echo '<a href="' . esc_url( $url ) . '" class="flex items-center gap-3 p-4 rounded-2xl bg-brand-green/5 dark:bg-brand-green/10 border border-brand-green/20 hover:bg-brand-green/10 transition-colors group mt-4">';
        echo '<span class="flex-shrink-0 w-10 h-10 rounded-full bg-brand-green/15 text-brand-green flex items-center justify-center">';
        echo '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>';
        echo '</span>';
        echo '<span class="flex-1 min-w-0">';
        echo '<span class="block text-xs font-bold uppercase tracking-widest text-brand-green mb-0.5">Health Tip article</span>';
        echo '<span class="block text-sm font-semibold text-slate-800 dark:text-slate-200 group-hover:text-brand-green transition-colors line-clamp-2">' . esc_html( $p->post_title ) . '</span>';
        echo '</span>';
        echo '<svg class="w-4 h-4 text-slate-400 group-hover:text-brand-green transition-colors flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>';
        echo '</a>';
    }
}

/* TEMP MIGRATION v2: fix corrupted phone 254254715631147 -> 254715631147. Runs once. */
add_action('init', 'pemu_fix_wrong_phone_migration', 5);
function pemu_fix_wrong_phone_migration(): void {
    if ( get_option('pemu_phone_migration_v2') ) {
        return;
    }
    global $wpdb;
    $rows = $wpdb->get_results("SELECT option_id, option_name, option_value FROM {$wpdb->options} WHERE option_value LIKE '%254254715631147%'", ARRAY_A);
    foreach ( $rows as $r ) {
        $val = maybe_unserialize( $r['option_value'] );
        $new = pemu_recursive_replace_phone( $val );
        if ( $new !== $val ) {
            update_option( $r['option_name'], $new );
        }
    }
    update_option( 'pemu_phone_migration_v2', '1' );
}
function pemu_recursive_replace_phone( $data ) {
    if ( is_string( $data ) ) {
        return str_replace( '254254715631147', '254715631147', $data );
    }
    if ( is_array( $data ) ) {
        $out = [];
        foreach ( $data as $k => $v ) {
            $out[ $k ] = pemu_recursive_replace_phone( $v );
        }
        return $out;
    }
    if ( is_object( $data ) ) {
        foreach ( get_object_vars( $data ) as $k => $v ) {
            $data->$k = pemu_recursive_replace_phone( $v );
        }
        return $data;
    }
    return $data;
}

/* Remove SmartCrawl's Organization/MedicalOrganization schema (wrong phone) and let theme's schema win. */
add_action('plugins_loaded', function () {
    if (!defined('SMARTCRAWL_VERSION')) {
        return;
    }
    add_filter('wds_schema_printer_schema_data', function ($data, $entity) {
        if (!is_array($data)) {
            return $data;
        }
        $out = [];
        foreach ($data as $item) {
            if (is_array($item) && isset($item['@type'])) {
                $type = strtolower((string) $item['@type']);
                if (in_array($type, ['organization', 'medicalorganization', 'healthandbeautybusiness', 'localbusiness'], true)) {
                    continue;
                }
            }
            $out[] = $item;
        }
        return $out;
    }, 10, 2);
});

add_filter( 'the_content', 'pemu_content_images_seo', 20 );
function pemu_content_images_seo( string $content ): string {
    if ( '' === $content || ! preg_match_all( '/<img\b[^>]*>/i', $content, $matches, PREG_OFFSET_CAPTURE ) ) {
        return $content;
    }

    $offset = 0;
    foreach ( $matches[0] as $match ) {
        $tag = $match[0];
        $pos = $match[1];

        // Resolve src.
        if ( ! preg_match( '/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $src_m ) ) {
            continue;
        }
        $src = $src_m[1];

        // Add loading="lazy" if missing.
        if ( ! preg_match( '/\bloading\s*=/i', $tag ) ) {
            $tag = preg_replace( '/<img\b/i', '<img loading="lazy"', $tag, 1 );
        }
        // Add decoding="async" if missing.
        if ( ! preg_match( '/\bdecoding\s*=/i', $tag ) ) {
            $tag = preg_replace( '/<img\b/i', '<img decoding="async"', $tag, 1 );
        }

        // Add width/height from attachment metadata if missing.
        if ( ! preg_match( '/\bwidth\s*=/i', $tag ) || ! preg_match( '/\bheight\s*=/i', $tag ) ) {
            $attachment_id = 0;
            if ( function_exists( 'attachment_url_to_postid' ) ) {
                $attachment_id = (int) attachment_url_to_postid( $src );
            }
            if ( $attachment_id ) {
                $meta = wp_get_attachment_metadata( $attachment_id );
                if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
                    if ( ! preg_match( '/\bwidth\s*=/i', $tag ) ) {
                        $tag = preg_replace( '/<img\b/i', '<img width="' . (int) $meta['width'] . '"', $tag, 1 );
                    }
                    if ( ! preg_match( '/\bheight\s*=/i', $tag ) ) {
                        $tag = preg_replace( '/<img\b/i', '<img height="' . (int) $meta['height'] . '"', $tag, 1 );
                    }
                }
            }
        }

        // Replace in content at the right offset.
        $len = strlen( $match[0] );
        $content = substr_replace( $content, $tag, $pos + $offset, $len );
        $offset += strlen( $tag ) - $len;
    }

    return $content;
}
