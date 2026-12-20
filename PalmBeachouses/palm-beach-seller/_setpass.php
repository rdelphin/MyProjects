<?php
define('WP_USE_THEMES', true);
require '/var/www/html/wp-load.php';
// Set a known password for the admin user (ID 1) and print it.
$u = get_user_by('id', 1);
$u->set_pass('PbrE2eTest!2026');
echo "ADMIN_PASS=PbrE2eTest!2026\n";
echo "admin login: {$u->user_login}\n";
