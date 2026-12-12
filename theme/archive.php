<?php
/**
 * Archive pages — Pemu Ventures
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main-content" class="min-h-screen">
  <div class="max-w-7xl mx-auto px-4 py-10 lg:py-14">

    <header class="mb-10">
      <?php the_archive_title( '<h1 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-800 dark:text-slate-200 mb-2">', '</h1>' ); ?>
      <?php the_archive_description( '<p class="text-slate-500 dark:text-slate-400 max-w-2xl">', '</p>' ); ?>
    </header>

    <?php if ( have_posts() ) : ?>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php while ( have_posts() ) : the_post(); ?>
      <a href="<?php the_permalink(); ?>" class="group block bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
        <?php if ( has_post_thumbnail() ) : ?>
        <div class="aspect-[16/9] overflow-hidden bg-gray-100 dark:bg-slate-900">
          <?php the_post_thumbnail( 'medium_large', [ 'class' => 'w-full h-full object-cover group-hover:scale-105 transition-transform duration-500', 'loading' => 'lazy' ] ); ?>
        </div>
        <?php else : ?>
        <div class="aspect-[16/9] bg-gradient-to-br from-brand-green/10 to-brand-navy/10 flex items-center justify-center">
          <span class="text-4xl" aria-hidden="true">🌿</span>
        </div>
        <?php endif; ?>
        <div class="p-5">
          <p class="text-[10px] font-bold tracking-widest uppercase text-brand-green mb-2"><?php echo esc_html( get_the_date() ); ?></p>
          <h2 class="font-display font-bold text-lg text-slate-800 dark:text-slate-200 line-clamp-2 mb-2 group-hover:text-brand-green transition-colors"><?php the_title(); ?></h2>
          <p class="text-sm text-slate-500 dark:text-slate-400 line-clamp-3"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20, '…' ) ); ?></p>
        </div>
      </a>
      <?php endwhile; ?>
    </div>

    <div class="flex justify-center mt-10">
      <?php the_posts_pagination( [ 'mid_size' => 2, 'prev_text' => '←', 'next_text' => '→' ] ); ?>
    </div>

    <?php else : ?>
    <div class="text-center py-20">
      <p class="text-slate-500 dark:text-slate-400">No posts found.</p>
    </div>
    <?php endif; ?>

  </div>
</main>

<?php get_footer(); ?>