<?php
// E2E helper: bootstrap WP, list users, set a known password for the test admin.
define('ABSPATH', '/var/www/html/');
require ABSPATH . 'wp-load.php';
require ABSPATH . 'wp-admin/includes/user.php';

$users = get_users(['number' => 20, 'orderby' => 'ID', 'order' => 'ASC']);
echo "== users ==\n";
$first = null;
foreach ($users as $u) {
  echo "ID={$u->ID} login={$u->user_login} email={$u->user_email}\n";
  if (!$first) $first = $u;
}
if ($first) {
  $pass = 'E2eTestPass!2026';
  wp_set_password($pass, $first->ID);
  echo "password reset for ID={$first->ID} ({$first->user_login})\n";
}
