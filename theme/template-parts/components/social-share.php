<?php
/**
 * Template part: Social share buttons for a product/page.
 * Args: $args['url'] (defaults to current permalink), $args['title'] (defaults to current title).
 */
defined( 'ABSPATH' ) || exit;

$url   = $args['url']   ?? ( is_singular() ? (string) get_permalink() : home_url( '/' ) );
$title = $args['title'] ?? ( is_singular() ? get_the_title() : get_bloginfo( 'name' ) );

$encoded_url   = rawurlencode( $url );
$encoded_title = rawurlencode( $title );

$wa_url  = 'https://wa.me/?text=' . $encoded_title . '%20' . $encoded_url;
$fb_url  = 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url;
$x_url   = 'https://twitter.com/intent/tweet?text=' . $encoded_title . '&url=' . $encoded_url;
?>
<div class="pemu-social-share flex flex-wrap items-center gap-2" aria-label="<?php esc_attr_e( 'Share this product', 'pemu' ); ?>">
    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400"><?php esc_html_e( 'Share:', 'pemu' ); ?></span>
    <a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer"
       class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-green-500 hover:bg-green-600 text-white transition-colors"
       aria-label="<?php esc_attr_e( 'Share on WhatsApp', 'pemu' ); ?>">
        <?php echo pemu_icon( 'whatsapp', [ 'class' => 'w-4 h-4' ] ); ?>
    </a>
    <a href="<?php echo esc_url( $fb_url ); ?>" target="_blank" rel="noopener noreferrer"
       class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#1877F2] hover:bg-[#166FE5] text-white transition-colors"
       aria-label="<?php esc_attr_e( 'Share on Facebook', 'pemu' ); ?>">
        <?php echo pemu_icon( 'facebook', [ 'class' => 'w-4 h-4' ] ); ?>
    </a>
    <a href="<?php echo esc_url( $x_url ); ?>" target="_blank" rel="noopener noreferrer"
       class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-black hover:bg-slate-800 text-white transition-colors"
       aria-label="<?php esc_attr_e( 'Share on X', 'pemu' ); ?>">
        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
    </a>
    <button type="button"
            class="pemu-copy-link inline-flex items-center justify-center w-9 h-9 rounded-full bg-gray-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-brand-green hover:text-brand-green transition-colors"
            data-url="<?php echo esc_attr( $url ); ?>"
            aria-label="<?php esc_attr_e( 'Copy link', 'pemu' ); ?>">
        <?php echo pemu_icon( 'share', [ 'class' => 'w-4 h-4' ] ); ?>
    </button>
    <script>
    (function(){
        document.querySelectorAll('.pemu-copy-link').forEach(function(btn){
            if (btn.dataset.bound) return; btn.dataset.bound='1';
            btn.addEventListener('click', function(){
                var u = btn.getAttribute('data-url');
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(u).then(function(){
                        btn.setAttribute('aria-label','<?php echo esc_js( __( 'Copied!', 'pemu' ) ); ?>');
                        setTimeout(function(){ btn.setAttribute('aria-label','<?php echo esc_js( __( 'Copy link', 'pemu' ) ); ?>'); }, 1500);
                    });
                } else {
                    var t = document.createElement('textarea'); t.value = u; document.body.appendChild(t); t.select(); document.execCommand('copy'); document.body.removeChild(t);
                }
            });
        });
    })();
    </script>
</div>
