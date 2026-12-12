<?php
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "OPCACHE RESET OK";
} else {
    echo "NO OPCACHE";
}
// Also clear the stat cache
clearstatcache(true);
echo "\nSTAT CACHE CLEARED";
