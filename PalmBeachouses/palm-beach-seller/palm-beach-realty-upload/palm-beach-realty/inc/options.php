<?php
/**
 * Palm Beach Realty — theme options (Settings → Palm Beach Realty).
 *
 * Agent identity, contact details, notification email, and a note about
 * reliable email delivery (SMTP). No paid services required.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pbr_register_options_page() {
	add_options_page(
		__( 'Palm Beach Realty Settings', 'palmbeach' ),
		__( 'Palm Beach Realty', 'palmbeach' ),
		'manage_options',
		'palm-beach-realty',
		'pbr_render_options_page'
	);
}
add_action( 'admin_menu', 'pbr_register_options_page' );

function pbr_options_defaults() {
	return array(
		'site_name'          => get_bloginfo( 'name' ),
		'agent_name'         => '',
		'agent_title'        => __( 'Real Estate Agent', 'palmbeach' ),
		'agent_phone'        => '',
		'agent_email'        => get_option( 'admin_email' ),
		'agent_license'      => '',
		'agent_bio'          => '',
		'notification_email' => get_option( 'admin_email' ),
	);
}

function pbr_save_options() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! isset( $_POST['pbr_options_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pbr_options_nonce'] ) ), 'pbr_save_options' ) ) {
		return;
	}

	$defaults = pbr_options_defaults();
	$out      = array();
	foreach ( array_keys( $defaults ) as $key ) {
		$val = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( in_array( $key, array( 'agent_email', 'notification_email' ), true ) ) {
			$val = sanitize_email( $val );
		} elseif ( 'agent_bio' === $key ) {
			$val = wp_kses_post( $val );
		} else {
			$val = sanitize_text_field( $val );
		}
		$out[ $key ] = $val;
	}
	update_option( 'pbr_options', $out );
}
add_action( 'admin_init', 'pbr_save_options' );

function pbr_render_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts = wp_parse_args( get_option( 'pbr_options', array() ), pbr_options_defaults() );
	$just_saved = isset( $_GET['updated'] ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Palm Beach Realty Settings', 'palmbeach' ); ?></h1>
		<?php if ( $just_saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'palmbeach' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="">
			<?php wp_nonce_field( 'pbr_save_options', 'pbr_options_nonce' ); ?>
			<h2 class="title"><?php esc_html_e( 'Your Details', 'palmbeach' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="site_name"><?php esc_html_e( 'Site / Business Name', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="site_name" name="site_name" value="<?php echo esc_attr( $opts['site_name'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="agent_name"><?php esc_html_e( 'Your Name', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="agent_name" name="agent_name" value="<?php echo esc_attr( $opts['agent_name'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="agent_title"><?php esc_html_e( 'Title', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="agent_title" name="agent_title" value="<?php echo esc_attr( $opts['agent_title'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Real Estate Agent', 'palmbeach' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="agent_phone"><?php esc_html_e( 'Phone', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="agent_phone" name="agent_phone" value="<?php echo esc_attr( $opts['agent_phone'] ); ?>" class="regular-text" placeholder="(561) 555-0123"></td>
				</tr>
				<tr>
					<th scope="row"><label for="agent_email"><?php esc_html_e( 'Public Email', 'palmbeach' ); ?></label></th>
					<td><input type="email" id="agent_email" name="agent_email" value="<?php echo esc_attr( $opts['agent_email'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="agent_license"><?php esc_html_e( 'License # (optional)', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="agent_license" name="agent_license" value="<?php echo esc_attr( $opts['agent_license'] ); ?>" class="regular-text" placeholder="FL License #RK000000"></td>
				</tr>
				<tr>
					<th scope="row"><label for="agent_bio"><?php esc_html_e( 'Short Bio (About page)', 'palmbeach' ); ?></label></th>
					<td><textarea id="agent_bio" name="agent_bio" rows="5" class="large-text"><?php echo esc_textarea( $opts['agent_bio'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'A few honest sentences about you. Do not list credentials you do not hold.', 'palmbeach' ); ?></p></td>
				</tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'Lead Notifications', 'palmbeach' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="notification_email"><?php esc_html_e( 'Send new-lead alerts to', 'palmbeach' ); ?></label></th>
					<td><input type="email" id="notification_email" name="notification_email" value="<?php echo esc_attr( $opts['notification_email'] ); ?>" class="regular-text"></td>
				</tr>
			</table>
			<p class="description">
				<?php esc_html_e( 'Tip: for reliable delivery of lead alerts and homeowner confirmations, install a free SMTP plugin (e.g. “WP Mail SMTP” with a free provider) and connect it to your email account. The theme works without it, but shared-hosting mail can be inconsistent.', 'palmbeach' ); ?>
			</p>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
