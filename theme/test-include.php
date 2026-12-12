<?php
// Test if functions.php can be included
error_reporting(E_ALL);
ini_set('display_errors', '1');

$fn = __DIR__ . '/functions.php';
echo "Attempting to include: " . $fn . "\n";
echo "File exists: " . (file_exists($fn) ? 'YES' : 'NO') . "\n";

// Try to include it
ob_start();
$result = include $fn;
$output = ob_get_clean();

echo "Include result: " . var_export($result, true) . "\n";
echo "Output captured: " . strlen($output) . " bytes\n";
echo "Output: " . $output . "\n";

// Check if file_put_contents worked
$debug_file = WP_CONTENT_DIR . '/fn-debug.txt';
echo "Debug file exists: " . (file_exists($debug_file) ? 'YES' : 'NO') . "\n";
if (file_exists($debug_file)) {
    echo "Debug file content: " . file_get_contents($debug_file) . "\n";
}
