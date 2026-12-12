<?php
/**
 * Single blog post template — Pemu Ventures
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main-content" class="min-h-screen">
<?php while ( have_posts() ) : the_post(); ?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'pemu-single-post' ); ?>>

  <!-- Hero -->
  <header class="bg-gray-50/50 dark:bg-slate-900/50 border-b border-slate-200 dark:border-slate-800">
    <div class="max-w-3xl mx-auto px-4 py-10 lg:py-14">
      <?php
      $cats = get_the_category();
      if ( $cats ) :
      ?>
      <div class="flex flex-wrap gap-2 mb-4">
        <?php foreach ( $cats as $c ) : ?>
        <a href="<?php echo esc_url( get_category_link( $c->term_id ) ); ?>"
           class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-brand-green/10 text-brand-green hover:bg-brand-green/20 transition-colors">
          <?php echo esc_html( $c->name ); ?>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-800 dark:text-slate-200 leading-tight mb-4">
        <?php the_title(); ?>
      </h1>

      <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-500 dark:text-slate-400">
        <span class="flex items-center gap-1.5">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18" stroke-linecap="round"/></svg>
          <?php echo esc_html( get_the_date() ); ?>
        </span>
        <span class="flex items-center gap-1.5">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2" stroke-linecap="round"/></svg>
          <?php echo esc_html( ceil( str_word_count( strip_tags( get_the_content() ) ) / 200 ) . ' min read' ); ?>
        </span>
      </div>
    </div>
  </header>

  <?php if ( has_post_thumbnail() ) : ?>
  <div class="max-w-3xl mx-auto px-4 pt-6">
    <div class="rounded-3xl overflow-hidden shadow-xl bg-slate-100 dark:bg-slate-800 md:max-w-[50%] md:mx-auto">
      <?php
      $pemu_thumb_alt = get_post_meta( get_post_thumbnail_id(), '_wp_attachment_image_alt', true );
      if ( '' === (string) $pemu_thumb_alt ) {
          $pemu_thumb_alt = get_the_title();
      }
      the_post_thumbnail( 'medium_large', [
          'class'         => 'w-full max-h-[300px] object-cover',
          'loading'       => 'eager',
          'fetchpriority' => 'high',
          'decoding'      => 'async',
          'alt'           => $pemu_thumb_alt,
      ] );
      ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Content -->
  <div class="max-w-3xl mx-auto px-4 py-10 lg:py-14">
    <div class="prose prose-slate dark:prose-invert max-w-none
                prose-headings:font-display prose-headings:font-bold prose-headings:text-slate-800 dark:prose-headings:text-slate-200
                prose-p:text-slate-600 dark:prose-p:text-slate-300 prose-p:leading-relaxed
                prose-a:text-brand-green prose-a:no-underline hover:prose-a:underline
                prose-li:text-slate-600 dark:prose-li:text-slate-300
                prose-strong:text-slate-800 dark:prose-strong:text-slate-200">
      <?php the_content(); ?>
    </div>

    <!-- Share -->
    <div class="mt-10 pt-6 border-t border-slate-200 dark:border-slate-700">
      <?php get_template_part( 'template-parts/components/social-share', null, [ 'url' => (string) get_permalink(), 'title' => get_the_title() ] ); ?>
    </div>

    <!-- Author / disclaimer box -->
    <div class="mt-8 p-5 rounded-2xl bg-brand-green/5 dark:bg-brand-green/10 border border-brand-green/20">
      <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
        <strong class="text-slate-800 dark:text-slate-200">About Pemu Ventures:</strong>
        We are a Kenyan health supplements store. Our articles are written for education and are not medical advice.
        Always consult a qualified healthcare provider before starting any supplement.
      </p>
    </div>
  </div>

  <?php
  // Related posts (same category)
  $related = new WP_Query( [
    'post_type'      => 'post',
    'posts_per_page' => 3,
    'post__not_in'   => [ get_the_ID() ],
    'category__in'   => wp_get_post_categories( get_the_ID() ),
    'orderby'        => 'rand',
  ] );
  if ( $related->have_posts() ) :
  ?>
  <section class="max-w-7xl mx-auto px-4 pb-20">
    <h2 class="font-display font-extrabold text-2xl text-slate-800 dark:text-slate-200 mb-6">More Health Tips</h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php while ( $related->have_posts() ) : $related->the_post(); ?>
      <a href="<?php the_permalink(); ?>" class="group block bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
        <?php if ( has_post_thumbnail() ) : ?>
        <div class="aspect-[16/9] overflow-hidden bg-gray-100 dark:bg-slate-900">
          <?php the_post_thumbnail( 'medium_large', [ 'class' => 'w-full h-full object-cover group-hover:scale-105 transition-transform duration-500', 'loading' => 'lazy' ] ); ?>
        </div>
        <?php endif; ?>
        <div class="p-5">
          <p class="text-[10px] font-bold tracking-widest uppercase text-brand-green mb-2"><?php echo esc_html( get_the_date() ); ?></p>
          <h3 class="font-display font-bold text-base text-slate-800 dark:text-slate-200 line-clamp-2 group-hover:text-brand-green transition-colors"><?php the_title(); ?></h3>
        </div>
      </a>
      <?php endwhile; wp_reset_postdata(); ?>
    </div>
  </section>
  <?php endif; ?>

</article>
<?php endwhile; ?>
</main>

<?php get_footer(); ?>