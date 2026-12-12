<?php
echo "OPCACHE_ENABLED:" . (extension_loaded('Zend OPcache') ? 'YES' : 'NO') . "\n";
echo "VALIDATE_TIMESTAMPS:" . ini_get('opcache.validate_timestamps') . "\n";
echo "REVALIDATE_FREQ:" . ini_get('opcache.revalidate_freq') . "\n";
echo "CACHE_FULL:" . (opcache_get_status(false)['cache_full'] ?? 'N/A') . "\n";
echo "NUM_CACHED:" . (opcache_get_status(false)['opcache_statistics']['num_cached_scripts'] ?? 'N/A') . "\n";
echo "FUNC_SIZE:" . filesize(__DIR__ . '/../functions.php') . "\n";
echo "FUNC_MTIME:" . filemtime(__DIR__ . '/../functions.php') . "\n";
echo "FUNC_HAS_ARTICLE:" . (strpos(file_get_contents(__DIR__ . '/../functions.php'), 'pemu_single_product_article_link') !== false ? 'YES' : 'NO') . "\n";
