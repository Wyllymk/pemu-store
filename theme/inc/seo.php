<?php
/**
 * Pemu — inc/seo.php
 * JSON-LD, Open Graph, Twitter Card, canonical URLs and robots rules.
 */
defined( 'ABSPATH' ) || exit;

/* ── Shared SEO helpers ─────────────────────────────────────────── */

/**
 * Canonical URL for the current request.
 * WordPress core prints its own canonical on singular views, so this
 * helper is only used for archives and the shop.
 */
function pemu_seo_canonical_url(): string {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		$url = wp_get_canonical_url();
		return $url ? $url : (string) get_permalink();
	}
	if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_permalink' ) ) {
		return (string) wc_get_page_permalink( 'shop' );
	}
	if ( is_tax() || is_category() || is_tag() ) {
		$url = get_term_link( get_queried_object() );
		return is_wp_error( $url ) ? home_url( '/' ) : (string) $url;
	}
	if ( is_post_type_archive() ) {
		$url = get_post_type_archive_link( (string) get_query_var( 'post_type' ) );
		return $url ? (string) $url : home_url( '/' );
	}
	if ( is_search() || is_404() ) {
		return '';
	}
	return (string) get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) );
}

/**
 * Default social image, with real dimensions.
 *
 * @return array{url:string,width:int,height:int,alt:string}
 */
function pemu_seo_default_image(): array {
	$path = get_theme_file_path( 'assets/images/og-default.jpg' );
	$size = file_exists( $path ) ? @getimagesize( $path ) : false; // phpcs:ignore
	return [
		'url'    => get_theme_file_uri( 'assets/images/og-default.jpg' ),
		'width'  => $size ? (int) $size[0] : 1200,
		'height' => $size ? (int) $size[1] : 630,
		'alt'    => 'Pemu Ventures — natural health supplements',
	];
}

/* ── 1. Product JSON-LD ── */
add_action( 'wp_head', 'pemu_product_jsonld' );
function pemu_product_jsonld(): void {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	/* WooCommerce prints its own Product schema. Do not print a second one. */
	if ( class_exists( 'WC_Structured_Data' ) ) {
		return;
	}

	global $product;
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$tags = get_the_terms( get_the_ID(), 'product_tag' );
	if ( ! is_array( $tags ) ) {
		$tags = [];
	}

	$image = wp_get_attachment_image_url( $product->get_image_id(), 'full' );
	$price = $product->get_price();

	$schema = [
		'@context'    => 'https://schema.org',
		'@type'       => 'Product',
		'name'        => $product->get_name(),
		'image'       => $image ? $image : get_theme_file_uri( 'assets/images/fallback-product.webp' ),
		'description' => wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() ),
		'sku'         => $product->get_sku() ?: (string) $product->get_id(),
		'brand'       => [ '@type' => 'Brand', 'name' => 'Pemu Ventures' ],
		'keywords'    => implode( ', ', wp_list_pluck( $tags, 'name' ) ),
	];

	if ( '' !== $price ) {
		$schema['offers'] = [
			'@type'         => 'Offer',
			'priceCurrency' => get_woocommerce_currency(),
			'price'         => $price,
			'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			'url'           => get_permalink(),
			'seller'        => [ '@type' => 'Organization', 'name' => 'Pemu Ventures' ],
		];
	}

	if ( $product->get_rating_count() > 0 ) {
		$schema['aggregateRating'] = [
			'@type'       => 'AggregateRating',
			'ratingValue' => $product->get_average_rating(),
			'reviewCount' => $product->get_review_count(),
			'bestRating'  => '5',
			'worstRating' => '1',
		];
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}

/* ── 2. Organization JSON-LD ── */
add_action( 'wp_head', 'pemu_org_jsonld' );
function pemu_org_jsonld(): void {
	$socials = array_values( array_filter( [
		get_option( 'pemu_social_tiktok', '' ),
		get_option( 'pemu_social_instagram', '' ),
		get_option( 'pemu_social_facebook', '' ),
	] ) );

	$schema = [
		'@context'    => 'https://schema.org',
		'@type'       => 'Organization',
		'name'        => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'logo'        => get_theme_file_uri( 'assets/favicon/web-app-manifest-512x512.png' ),
		'description' => get_bloginfo( 'description' ),
		'contactPoint' => [
			'@type'             => 'ContactPoint',
			'telephone'         => '+' . pemu_sanitize_phone( (string) get_option( 'pemu_whatsapp_number', '' ) ),
			'contactType'       => 'customer service',
			'areaServed'        => 'KE',
			'availableLanguage' => [ 'English', 'Swahili' ],
		],
		'address'     => [
			'@type'           => 'PostalAddress',
			'addressLocality' => (string) get_option( 'pemu_address', 'Nairobi, Kenya' ),
			'addressCountry'  => 'KE',
		],
	];

	if ( $socials ) {
		$schema['sameAs'] = $socials;
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}

/* ── 2b. LocalBusiness JSON-LD (home page) ── */
add_action( 'wp_head', 'pemu_localbusiness_jsonld' );
function pemu_localbusiness_jsonld(): void {
	if ( ! is_front_page() ) {
		return;
	}

	$phone = '+' . pemu_sanitize_phone( (string) get_option( 'pemu_whatsapp_number', '254715631147' ) );
	$schema = [
		'@context'    => 'https://schema.org',
		'@type'       => 'HealthAndBeautyBusiness',
		'name'        => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'image'       => get_theme_file_uri( 'assets/images/og-default.jpg' ),
		'description' => get_bloginfo( 'description' ),
		'telephone'   => $phone,
		'priceRange'  => 'KES',
		'address'     => [
			'@type'           => 'PostalAddress',
			'streetAddress'   => (string) get_option( 'pemu_address', 'Nairobi, Kenya' ),
			'addressLocality'  => 'Nairobi',
			'addressRegion'    => 'Nairobi County',
			'postalCode'       => '00100',
			'addressCountry'   => 'KE',
		],
		'areaServed'  => [ '@type' => 'Country', 'name' => 'Kenya' ],
		'openingHoursSpecification' => [
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => [ 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ],
			'opens'     => '08:00',
			'closes'    => '18:00',
		],
		'sameAs'     => array_values( array_filter( [
			get_option( 'pemu_social_tiktok', '' ),
			get_option( 'pemu_social_instagram', '' ),
			get_option( 'pemu_social_facebook', '' ),
		] ) ),
	];

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}

/* ── 3. WebSite + Sitelinks Searchbox ── */
add_action( 'wp_head', 'pemu_website_jsonld' );
function pemu_website_jsonld(): void {
	if ( ! is_front_page() ) {
		return;
	}

	$schema = [
		'@context'        => 'https://schema.org',
		'@type'           => 'WebSite',
		'name'            => get_bloginfo( 'name' ),
		'url'             => home_url( '/' ),
		'description'     => get_bloginfo( 'description' ),
		'potentialAction' => [
			'@type'       => 'SearchAction',
			'target'      => [
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/?s={search_term_string}&post_type=product' ),
			],
			'query-input' => 'required name=search_term_string',
		],
	];

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}

/* ── 4. FAQ JSON-LD (on FAQ page) ── */
add_action( 'wp_head', 'pemu_faq_jsonld' );
function pemu_faq_jsonld(): void {
	if ( ! is_page( 'faq' ) && ! is_page_template( 'page-faq.php' ) ) {
		return;
	}

	$faqs = [
		[ 'q' => 'Do you deliver countrywide?', 'a' => 'Yes! We deliver to all 47 counties in Kenya. Nairobi same-day, nationwide 24–48 hours.' ],
		[ 'q' => 'Are your products genuine?', 'a' => 'Yes. All products are 100% authentic, lab-tested, natural, organic, non-GMO, gluten-free, and vegan.' ],
		[ 'q' => 'How do I pay?', 'a' => 'M-Pesa, Bank Transfer, or Cash on Delivery. Order via WhatsApp for payment guidance.' ],
		[ 'q' => 'How do I order via WhatsApp?', 'a' => 'Message us on WhatsApp. Tell us what you need, confirm payment, and we deliver.' ],
		[ 'q' => 'What is your return policy?', 'a' => '7-day returns on unopened items. Contact WhatsApp with your order number.' ],
	];

	$items  = array_map( static fn( $f ) => [
		'@type'          => 'Question',
		'name'           => $f['q'],
		'acceptedAnswer' => [ '@type' => 'Answer', 'text' => $f['a'] ],
	], $faqs );
	$schema = [ '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ];

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}

/* ── 4b. Article JSON-LD (single blog posts) ── */
add_action( 'wp_head', 'pemu_article_jsonld' );
function pemu_article_jsonld(): void {
	if ( ! is_single() || is_product() || ! ( get_post_type() === 'post' ) ) {
		return;
	}

	$post = get_post();
	if ( ! $post ) {
		return;
	}

	$thumb_id = get_post_thumbnail_id( $post->ID );
	$image    = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'full' ) : '';
	if ( ! $image ) {
		$image = get_theme_file_uri( 'assets/images/og-default.jpg' );
	}

	$images = [ $image ];
	if ( $thumb_id ) {
		$src = wp_get_attachment_image_src( $thumb_id, 'full' );
		if ( $src ) {
			$images = [
				[
					'@type'  => 'ImageObject',
					'url'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
				],
			];
		}
	}

	$excerpt = get_the_excerpt( $post );
	$desc    = $excerpt ? trim( wp_strip_all_tags( strip_shortcodes( $excerpt ) ) ) : '';
	if ( '' === $desc ) {
		$desc = wp_trim_words( wp_strip_all_tags( $post->post_content ), 30, '' );
	}

	$categories = get_the_category( $post->ID );
	$cat_names  = is_array( $categories ) ? wp_list_pluck( $categories, 'name' ) : [];
	$tag_names  = wp_get_post_tags( $post->ID, [ 'fields' => 'names' ] );
	$keywords   = implode( ', ', array_merge( $cat_names, is_array( $tag_names ) ? $tag_names : [] ) );

	$word_count = str_word_count( wp_strip_all_tags( $post->post_content ) );

	$schema = [
		'@context'         => 'https://schema.org',
		'@type'            => 'Article',
		'headline'         => get_the_title( $post ),
		'description'      => $desc,
		'image'            => $images,
		'datePublished'    => get_the_date( DATE_W3C, $post ),
		'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
		'author'           => [
			'@type' => 'Person',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		],
		'publisher'        => [
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'logo'  => [
				'@type' => 'ImageObject',
				'url'   => get_theme_file_uri( 'assets/favicon/web-app-manifest-512x512.png' ),
			],
		],
		'mainEntityOfPage' => [
			'@type' => 'WebPage',
			'@id'   => get_permalink( $post ),
		],
		'keywords'         => $keywords,
		'wordCount'        => $word_count,
		'inLanguage'       => get_bloginfo( 'language' ),
	];
	if ( $cat_names ) {
		$schema['articleSection'] = $cat_names[0];
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}

/* ── 5. Breadcrumb JSON-LD ── */
add_action( 'wp_head', 'pemu_breadcrumb_jsonld' );
function pemu_breadcrumb_jsonld(): void {
	if ( is_front_page() || is_home() ) {
		return;
	}

	/* WooCommerce prints BreadcrumbList for products, the shop and categories. */
	if ( class_exists( 'WC_Structured_Data' ) && function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		return;
	}

	$items = [ [ '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ] ];
	$pos   = 2;

	if ( function_exists( 'is_product' ) && is_product() ) {
		$terms = get_the_terms( get_the_ID(), 'product_cat' );
		if ( is_array( $terms ) && $terms ) {
			$term = reset( $terms );
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				$items[] = [ '@type' => 'ListItem', 'position' => $pos++, 'name' => $term->name, 'item' => $link ];
			}
		}
		$items[] = [ '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title(), 'item' => get_permalink() ];
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$items[] = [ '@type' => 'ListItem', 'position' => $pos, 'name' => woocommerce_page_title( false ), 'item' => (string) wc_get_page_permalink( 'shop' ) ];
	} elseif ( is_page() || is_single() || is_tax() ) {
		$items[] = [ '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title(), 'item' => pemu_seo_canonical_url() ];
	} else {
		return;
	}

	if ( count( $items ) < 2 ) {
		return;
	}

	$schema = [ '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items ];
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}

/* ── 6. Open Graph + Twitter Card ── */
add_action( 'wp_head', 'pemu_social_meta', 2 );
function pemu_social_meta(): void {
	global $product;

	$is_product = function_exists( 'is_product' ) && is_product();
	if ( $is_product && ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}
	if ( ! $product instanceof WC_Product ) {
		$is_product = false;
	}

	$default     = pemu_seo_default_image();
	$is_article  = false;

	if ( $is_product ) {
		$title = $product->get_name();
		$desc  = wp_strip_all_tags( strip_shortcodes( $product->get_short_description() ?: $product->get_description() ) );
		$url   = (string) get_permalink();
		$img   = $default;
		if ( $product->get_image_id() ) {
			$src = wp_get_attachment_image_src( $product->get_image_id(), 'pemu-og' );
			if ( $src ) {
				$img = [
					'url'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
					'alt'    => $product->get_name(),
				];
			}
		}
	} else {
		$title = wp_get_document_title();

		$is_article = is_single() && 'post' === get_post_type();

		/*
		 * Only use the excerpt on inner singular views. The front page and
		 * pages built with page-builder shortcodes have excerpts made of
		 * shortcode text, which made a useless meta description.
		 */
		$excerpt = ( is_singular() && ! is_front_page() ) ? get_the_excerpt() : '';
		$desc    = $excerpt ? trim( wp_strip_all_tags( strip_shortcodes( $excerpt ) ) ) : '';
		if ( '' === $desc && $is_article ) {
			$post_obj = get_post();
			if ( $post_obj ) {
				$desc = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post_obj->post_content ) ), 30, '' );
			}
		}
		if ( '' === $desc ) {
			$desc = get_bloginfo( 'description' );
		}
		$url   = is_front_page() ? home_url( '/' ) : pemu_seo_canonical_url();
		$img   = $default;

		/* Use the post's featured image for social sharing when available. */
		if ( $is_article && has_post_thumbnail() ) {
			$thumb_id = get_post_thumbnail_id();
			$src      = wp_get_attachment_image_src( $thumb_id, 'large' );
			if ( $src ) {
				$thumb_alt = get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
				if ( '' === (string) $thumb_alt ) {
					$thumb_alt = get_the_title();
				}
				$img = [
					'url'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
					'alt'    => $thumb_alt,
				];
			}
		}
	}

	$title = $title ?: get_bloginfo( 'name' );
	$fallback_desc = sprintf(
		__( 'Shop trusted natural supplements from %s. Organic, non-GMO products for energy, immunity, detox and hormone balance. Countrywide delivery in Kenya.', 'pemu' ),
		get_bloginfo( 'name' )
	);
	$desc = wp_trim_words( $desc ?: $fallback_desc, 26, '…' );
	if ( mb_strlen( $desc ) > 158 ) {
		$desc = mb_substr( $desc, 0, 155 ) . '…';
	}

	if ( $url && ! is_singular() ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}

	$og = [
		'og:type'        => $is_product ? 'product' : ( $is_article ? 'article' : 'website' ),
		'og:title'       => $title,
		'og:description' => $desc,
		'og:image'       => $img['url'],
		'og:image:width' => (string) $img['width'],
		'og:image:height' => (string) $img['height'],
		'og:image:alt'   => $img['alt'],
		'og:url'         => $url,
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:locale'      => str_replace( '-', '_', get_bloginfo( 'language' ) ),
	];

	if ( $is_product ) {
		$og['product:price:amount']   = $product->get_price();
		$og['product:price:currency'] = get_woocommerce_currency();
		$og['product:availability']   = $product->is_in_stock() ? 'in stock' : 'out of stock';
	}

	foreach ( $og as $prop => $content ) {
		if ( '' !== (string) $content ) {
			echo '<meta property="' . esc_attr( $prop ) . '" content="' . esc_attr( $content ) . '">' . "\n";
		}
	}

	/* Article-specific Open Graph metadata for blog posts. */
	if ( $is_article ) {
		$post_obj = get_post();
		if ( $post_obj ) {
			echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( DATE_W3C, $post_obj ) ) . '">' . "\n";
			echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( DATE_W3C, $post_obj ) ) . '">' . "\n";
			echo '<meta property="article:author" content="' . esc_url( home_url( '/' ) ) . '">' . "\n";
			$cats = get_the_category( $post_obj->ID );
			if ( $cats ) {
				echo '<meta property="article:section" content="' . esc_attr( $cats[0]->name ) . '">' . "\n";
			}
			$tags = wp_get_post_tags( $post_obj->ID, [ 'fields' => 'names' ] );
			if ( is_array( $tags ) ) {
				foreach ( $tags as $tag_name ) {
					echo '<meta property="article:tag" content="' . esc_attr( $tag_name ) . '">' . "\n";
				}
			}
		}
	}

	$twitter = [
		'twitter:card'        => 'summary_large_image',
		'twitter:title'       => $title,
		'twitter:description' => $desc,
		'twitter:image'       => $img['url'],
		'twitter:image:alt'   => $img['alt'],
	];
	foreach ( $twitter as $name => $content ) {
		if ( '' !== (string) $content ) {
			echo '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( $content ) . '">' . "\n";
		}
	}
}

/* ── 6b. Enrich WooCommerce's own Product schema ── */
add_filter( 'woocommerce_structured_data_product', 'pemu_enrich_product_schema' );
function pemu_enrich_product_schema( array $markup ): array {
	$markup['brand'] = [ '@type' => 'Brand', 'name' => 'Pemu Ventures' ];

	if ( empty( $markup['category'] ) ) {
		$terms = get_the_terms( get_the_ID(), 'product_cat' );
		if ( is_array( $terms ) && $terms ) {
			$markup['category'] = reset( $terms )->name;
		}
	}

	foreach ( (array) ( $markup['offers'] ?? [] ) as $index => $offer ) {
		if ( ! is_array( $offer ) ) {
			continue;
		}
		if ( empty( $offer['itemCondition'] ) ) {
			$markup['offers'][ $index ]['itemCondition'] = 'https://schema.org/NewCondition';
		}
		if ( empty( $offer['priceValidUntil'] ) ) {
			$markup['offers'][ $index ]['priceValidUntil'] = gmdate( 'Y-12-31' );
		}
		if ( empty( $offer['shippingDetails'] ) ) {
			$markup['offers'][ $index ]['shippingDetails'] = [
				'@type'               => 'OfferShippingDetails',
				'shippingRate'        => [
					'@type'    => 'MonetaryAmount',
					'value'    => '250',
					'currency' => get_woocommerce_currency(),
				],
				'shippingDestination' => [
					'@type'          => 'DefinedRegion',
					'addressCountry' => 'KE',
				],
				'deliveryTime'        => [
					'@type'         => 'ShippingDeliveryTime',
					'handlingTime'  => [ '@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 2, 'unitCode' => 'DAY' ],
					'transitTime'   => [ '@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 5, 'unitCode' => 'DAY' ],
				],
			];
		}
	}

	return $markup;
}

/* ── 6c. Product titles for search results ── */
add_filter( 'document_title_parts', 'pemu_product_title_parts' );
function pemu_product_title_parts( array $parts ): array {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$parts['title'] = sprintf(
			/* translators: %s: product name. */
			__( '%s – Buy in Kenya', 'pemu' ),
			get_the_title()
		);
	}

	return $parts;
}

/* ── 7. Robots: keep search results and 404 pages out of the index ── */
add_filter( 'wp_robots', 'pemu_robots' );
function pemu_robots( array $robots ): array {
	if ( is_search() || is_404() ) {
		unset( $robots['index'], $robots['follow'] );
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}

/* ── 8. Business / local signals ── */
add_action( 'wp_head', 'pemu_local_meta', 3 );
function pemu_local_meta(): void {
	echo '<meta name="author" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta name="geo.region" content="KE-30">' . "\n";
	echo '<meta name="geo.placename" content="Nairobi, Kenya">' . "\n";
}
