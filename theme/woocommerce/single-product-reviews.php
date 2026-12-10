<?php
/**
 * Display single product reviews (comments)
 *
 * Pemu override: rating summary, review cards and a star-based review form.
 * All WooCommerce hooks, filters and field names are kept.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.2.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! comments_open() ) {
	return;
}

$pemu_count   = $product->get_review_count();
$pemu_average = (float) $product->get_average_rating();
?>
<div id="reviews" class="woocommerce-Reviews pemu-reviews">
	<div id="comments">

		<!-- Rating summary -->
		<div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6 pb-5 mb-6 border-b border-slate-900/10 dark:border-white/10">
			<div class="flex items-center gap-3">
				<span class="font-display font-extrabold text-4xl leading-none text-slate-900 dark:text-slate-100">
					<?php echo esc_html( $pemu_count ? number_format_i18n( $pemu_average, 1 ) : '—' ); ?>
				</span>
				<span class="leading-tight">
					<span class="flex items-center gap-0.5" aria-hidden="true">
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<?php echo pemu_icon( 'star-filled', [ 'class' => 'w-4 h-4 ' . ( $i <= round( $pemu_average ) ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600' ) ] ); ?>
						<?php endfor; ?>
					</span>
					<span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mt-1">
						<?php
						printf(
							/* translators: %s: number of reviews. */
							esc_html( _n( '%s review', '%s reviews', $pemu_count, 'pemu' ) ),
							esc_html( number_format_i18n( $pemu_count ) )
						);
						?>
					</span>
				</span>
			</div>
			<h2 class="woocommerce-Reviews-title font-display font-extrabold text-lg text-slate-900 dark:text-slate-100 sm:ml-auto sm:text-right">
				<?php
				if ( $pemu_count && wc_review_ratings_enabled() ) {
					/* translators: 1: reviews count 2: product name */
					$reviews_title = sprintf( esc_html( _n( '%1$s review for %2$s', '%1$s reviews for %2$s', $pemu_count, 'woocommerce' ) ), esc_html( $pemu_count ), '<span>' . wp_kses_post( get_the_title() ) . '</span>' );
					/** This filter is documented in woocommerce/templates/single-product-reviews.php */
					echo apply_filters( 'woocommerce_reviews_title', $reviews_title, $pemu_count, $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				} else {
					esc_html_e( 'Customer reviews', 'pemu' );
				}
				?>
			</h2>
		</div>

		<?php if ( have_comments() ) : ?>
			<ol class="commentlist space-y-3 list-none p-0 m-0">
				<?php wp_list_comments( apply_filters( 'woocommerce_product_review_list_args', array( 'callback' => 'woocommerce_comments' ) ) ); ?>
			</ol>

			<?php
			if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) :
				echo '<nav class="woocommerce-pagination mt-6">';
				paginate_comments_links(
					apply_filters(
						'woocommerce_comment_pagination_args',
						array(
							'prev_text' => is_rtl() ? '&rarr;' : '&larr;',
							'next_text' => is_rtl() ? '&larr;' : '&rarr;',
							'type'      => 'list',
						)
					)
				);
				echo '</nav>';
			endif;
			?>
		<?php else : ?>
			<p class="woocommerce-noreviews text-sm text-slate-600 dark:text-slate-300 bg-white/60 dark:bg-slate-900/40 border border-dashed border-slate-300 dark:border-slate-600 rounded-xl px-4 py-5 text-center">
				<?php esc_html_e( 'There are no reviews yet. Be the first to share your experience.', 'pemu' ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( get_option( 'woocommerce_review_rating_verification_required' ) === 'no' || wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ) : ?>
		<div id="review_form_wrapper" class="mt-8">
			<div id="review_form">
				<?php
				$commenter    = wp_get_current_commenter();
				$comment_form = array(
					/* translators: %s is product title */
					'title_reply'         => have_comments() ? esc_html__( 'Add a review', 'pemu' ) : sprintf( esc_html__( 'Be the first to review &ldquo;%s&rdquo;', 'pemu' ), get_the_title() ),
					/* translators: %s is product title */
					'title_reply_to'      => esc_html__( 'Leave a Reply to %s', 'pemu' ),
					'title_reply_before'  => '<span id="reply-title" class="comment-reply-title font-display font-extrabold text-lg text-slate-900 dark:text-slate-100 block mb-4" role="heading" aria-level="3">',
					'title_reply_after'   => '</span>',
					'comment_notes_after' => '',
					'label_submit'        => esc_html__( 'Submit review', 'pemu' ),
					'class_submit'        => 'pemu-review-submit',
					'logged_in_as'        => '',
					'comment_field'       => '',
				);

				$name_email_required = (bool) get_option( 'require_name_email', 1 );
				$fields              = array(
					'author' => array(
						'label'        => __( 'Name', 'pemu' ),
						'type'         => 'text',
						'value'        => $commenter['comment_author'],
						'required'     => $name_email_required,
						'autocomplete' => 'name',
					),
					'email'  => array(
						'label'        => __( 'Email', 'pemu' ),
						'type'         => 'email',
						'value'        => $commenter['comment_author_email'],
						'required'     => $name_email_required,
						'autocomplete' => 'email',
					),
				);

				$comment_form['fields'] = array();

				foreach ( $fields as $key => $field ) {
					$field_html  = '<p class="comment-form-' . esc_attr( $key ) . '">';
					$field_html .= '<label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] );

					if ( $field['required'] ) {
						$field_html .= '&nbsp;<span class="required" aria-hidden="true">*</span>';
					}

					$field_html .= '</label><input id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" type="' . esc_attr( $field['type'] ) . '" autocomplete="' . esc_attr( $field['autocomplete'] ) . '" value="' . esc_attr( $field['value'] ) . '" size="30" ' . ( $field['required'] ? 'required aria-required="true"' : '' ) . ' /></p>';

					$comment_form['fields'][ $key ] = $field_html;
				}

				$account_page_url = wc_get_page_permalink( 'myaccount' );
				if ( $account_page_url ) {
					/* translators: %s opening and closing link tags respectively */
					$comment_form['must_log_in'] = '<p class="must-log-in text-sm text-slate-600 dark:text-slate-300">' . sprintf( esc_html__( 'You must be %1$slogged in%2$s to post a review.', 'pemu' ), '<a class="text-brand-green font-semibold underline" href="' . esc_url( $account_page_url ) . '">', '</a>' ) . '</p>';
				}

				if ( wc_review_ratings_enabled() ) {
					$required = wc_review_ratings_required();

					$stars  = '<fieldset class="comment-form-rating pemu-rating">';
					$stars .= '<legend id="comment-form-rating-label" class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-2">' . esc_html__( 'Your rating', 'pemu' );
					if ( $required ) {
						$stars .= '&nbsp;<span class="required" aria-hidden="true">*</span>';
					}
					$stars .= '</legend>';
					$stars .= '<div class="flex items-center gap-1.5" role="radiogroup" aria-labelledby="comment-form-rating-label">';

					$labels = array(
						5 => __( 'Perfect', 'pemu' ),
						4 => __( 'Good', 'pemu' ),
						3 => __( 'Average', 'pemu' ),
						2 => __( 'Not that bad', 'pemu' ),
						1 => __( 'Very poor', 'pemu' ),
					);

					foreach ( $labels as $value => $label ) {
						$stars .= '<label class="pemu-star cursor-pointer" title="' . esc_attr( $label ) . '">';
						$stars .= '<input class="sr-only peer" type="radio" name="rating" value="' . esc_attr( $value ) . '" ' . ( $required ? 'required' : '' ) . '>';
						$stars .= '<span class="sr-only">' . esc_html( $label ) . '</span>';
						$stars .= '<span class="block text-slate-300 dark:text-slate-600 peer-checked:text-amber-500 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-green rounded" aria-hidden="true">';
						$stars .= pemu_icon( 'star-filled', [ 'class' => 'w-7 h-7' ] );
						$stars .= '</span></label>';
					}

					$stars .= '</div></fieldset>';

					$comment_form['comment_field'] = $stars;
				}

				$comment_form['comment_field'] .= '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Your review', 'pemu' ) . '&nbsp;<span class="required" aria-hidden="true">*</span></label><textarea id="comment" name="comment" cols="45" rows="6" required aria-required="true" placeholder="' . esc_attr__( 'What did you like or dislike about this product?', 'pemu' ) . '"></textarea></p>';

				comment_form( apply_filters( 'woocommerce_product_review_comment_form_args', $comment_form ) );
				?>
			</div>
		</div>
	<?php else : ?>
		<p class="woocommerce-verification-required mt-6 text-sm text-slate-600 dark:text-slate-300 bg-white/60 dark:bg-slate-900/40 border border-dashed border-slate-300 dark:border-slate-600 rounded-xl px-4 py-5 text-center">
			<?php esc_html_e( 'Only logged in customers who have purchased this product may leave a review.', 'woocommerce' ); ?></p>
	<?php endif; ?>

	<div class="clear"></div>
</div>
