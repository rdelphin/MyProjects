<?php
define('WP_USE_THEMES', true);
require '/var/www/html/wp-load.php';
// set pretty permalinks
update_option('permalink_structure', '/%postname%/');
flush_rewrite_rules();
echo "permalinks flushed: " . get_option('permalink_structure') . "\n";
