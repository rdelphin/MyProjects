<?php
/**
 * Palm Beach Realty — contact form.
 *
 * A simple, self-contained contact form for the Contact page.
 * Fields: name, email, phone (optional), message.
 * Server-side validation, honeypot, per-IP rate limiting, and an
 * agent notification email. No third-party service required.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* --------------------------------------------------------------------------
 * Rendering
 * ------------------------------------------------------------------------ */
function pbr_render_contact_form() {
	$errors   = pbr_contact_errors();
	$old     = pbr_contact_old();
	$success = pbr_contact_success();
	?>
	<div class="contact-form-wrap">
		<?php if ( $success ) : ?>
			<div class="form-notice form-notice--success" role="status">
				<?php esc_html_e( 'Thank you for reaching out. Your message has been sent and I will get back to you as soon as possible.', 'palmbeach' ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $errors ) : ?>
			<div class="form-notice form-notice--error" role="alert">
				<ul>
				<?php foreach ( $errors as $err ) : ?>
					<li><?php echo esc_html( $err ); ?></li>
				<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<form class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'pbr_contact', 'pbr_contact_nonce' ); ?>
			<input type="hidden" name="pbr_form" value="contact">

			<div class="field">
				<label for="c_name"><?php esc_html_e( 'Full Name', 'palmbeach' ); ?> <span class="req">*</span></label>
				<input class="input" type="text" id="c_name" name="c_name" required value="<?php echo esc_attr( $old['name'] ); ?>">
			</div>

			<div class="form__row">
				<div class="field">
					<label for="c_email"><?php esc_html_e( 'Email Address', 'palmbeach' ); ?> <span class="req">*</span></label>
					<input class="input" type="email" id="c_email" name="c_email" required value="<?php echo esc_attr( $old['email'] ); ?>" placeholder="you@example.com">
				</div>
				<div class="field">
					<label for="c_phone"><?php esc_html_e( 'Phone Number', 'palmbeach' ); ?> <span class="opt">(optional)</span></label>
					<input class="input" type="tel" id="c_phone" name="c_phone" inputmode="tel" value="<?php echo esc_attr( $old['phone'] ); ?>" placeholder="(561) 555-0123">
				</div>
			</div>

			<div class="field">
				<label for="c_message"><?php esc_html_e( 'Your Message', 'palmbeach' ); ?> <span class="req">*</span></label>
				<textarea class="textarea" id="c_message" name="c_message" required placeholder="How can I help?"><?php echo esc_textarea( $old['message'] ); ?></textarea>
			</div>

			<!-- Honeypot: humans never see or fill this. -->
			<div class="hp-field" aria-hidden="true">
				<label for="c_website">Leave this field empty</label>
				<input type="text" id="c_website" name="c_website" tabindex="-1" autocomplete="off">
			</div>

			<label class="form__privacy">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3zm0 10.9h5c-.5 3.2-2.7 5.9-5 6.9V13z"/></svg>
				<span><?php esc_html_e( 'By submitting, you agree to be contacted about your inquiry. Your information is kept private and is never shared.', 'palmbeach' ); ?></span>
			</label>

			<button type="submit" class="btn btn--lg btn-block"><?php esc_html_e( 'Send Message', 'palmbeach' ); ?></button>
		</form>
	</div>
	<?php
}

/* --------------------------------------------------------------------------
 * Handler (runs on admin_post / admin_post_nopriv)
 * ------------------------------------------------------------------------ */
function pbr_handle_contact() {
	// Only run when the form is actually posted.
	if ( ! isset( $_POST['pbr_form'] ) || 'contact' !== $_POST['pbr_form'] ) {
		return;
	}

	// Verify nonce.
	if ( ! wp_verify_nonce( isset( $_POST['pbr_contact_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['pbr_contact_nonce'] ) ) : '', 'pbr_contact' ) ) {
		pbr_contact_redirect( array( 'Security check failed. Please try again.' ) );
		return;
	}

	// Honeypot: bots fill the hidden field.
	if ( ! empty( $_POST['c_website'] ) ) {
		// Pretend success so bots don't retry.
		pbr_contact_redirect( null, true );
		return;
	}

	// Rate limit: max 3 submissions per IP per 10 minutes.
	if ( ! pbr_rate_ok( 'contact' ) ) {
		pbr_contact_redirect( array( 'You have sent too many messages in a short time. Please try again later.' ) );
		return;
	}

	$name    = isset( $_POST['c_name'] ) ? sanitize_text_field( wp_unslash( $_POST['c_name'] ) ) : '';
	$email   = isset( $_POST['c_email'] ) ? sanitize_email( wp_unslash( $_POST['c_email'] ) ) : '';
	$phone   = isset( $_POST['c_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['c_phone'] ) ) : '';
	$message = isset( $_POST['c_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['c_message'] ) ) : '';

	$errors = array();
	if ( '' === $name ) {
		$errors[] = __( 'Please enter your name.', 'palmbeach' );
	}
	if ( '' === $email || ! is_email( $email ) ) {
		$errors[] = __( 'Please enter a valid email address.', 'palmbeach' );
	}
	if ( '' === $message ) {
		$errors[] = __( 'Please enter a message.', 'palmbeach' );
	}

	if ( $errors ) {
		pbr_contact_redirect( $errors, false, array(
			'name'    => $name,
			'email'   => $email,
			'phone'   => $phone,
			'message' => $message,
		) );
		return;
	}

	// Send the agent notification email.
	$to      = pbr_agent_email();
	$subject = sprintf(
		/* translators: 1: site name, 2: submitter name */
		__( '[%1$s] New contact message from %2$s', 'palmbeach' ),
		get_bloginfo( 'name' ),
		$name
	);

	$body  = "New contact message received on " . get_bloginfo( 'name' ) . ".\n\n";
	$body .= "Name: " . $name . "\n";
	$body .= "Email: " . $email . "\n";
	if ( $phone ) {
		$body .= "Phone: " . $phone . "\n";
	}
	$body .= "\nMessage:\n" . $message . "\n";

	$headers = array(
		'Reply-To: ' . $name . ' <' . $email . '>',
		'Content-Type: text/plain; charset=UTF-8',
	);

	wp_mail( $to, $subject, $body, $headers );

	// Success: redirect back with a success flag (clears old data).
	pbr_contact_redirect( null, true );
}
add_action( 'admin_post_pbr_contact', 'pbr_handle_contact' );
add_action( 'admin_post_nopriv_pbr_contact', 'pbr_handle_contact' );

/* --------------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------------ */
function pbr_contact_redirect( $errors, $success = false, $old = array() ) {
	$url = home_url( '/contact/' );
	$qs  = array();
	if ( $success ) {
		$qs['pbr_ok'] = '1';
	}
	if ( $errors ) {
		$qs['pbr_err'] = '1';
		set_transient( 'pbr_contact_errors_' . pbr_contact_key(), $errors, 5 * MINUTE_IN_SECONDS );
	}
	if ( $old ) {
		set_transient( 'pbr_contact_old_' . pbr_contact_key(), $old, 5 * MINUTE_IN_SECONDS );
	}
	$redirect = add_query_arg( $qs, $url );
	wp_safe_redirect( $redirect );
	exit;
}

function pbr_contact_key() {
	return substr( md5( wp_salt() . 'contact' ), 0, 12 );
}

function pbr_contact_errors() {
	if ( ! isset( $_GET['pbr_err'] ) ) {
		return array();
	}
	$key = 'pbr_contact_errors_' . pbr_contact_key();
	$errs = get_transient( $key );
	delete_transient( $key );
	return is_array( $errs ) ? $errs : array();
}

function pbr_contact_old() {
	$key = 'pbr_contact_old_' . pbr_contact_key();
	$old = get_transient( $key );
	delete_transient( $key );
	$defaults = array( 'name' => '', 'email' => '', 'phone' => '', 'message' => '' );
	return is_array( $old ) ? wp_parse_args( $old, $defaults ) : $defaults;
}

function pbr_contact_success() {
	return isset( $_GET['pbr_ok'] ) && '1' === $_GET['pbr_ok'];
}

/* --------------------------------------------------------------------------
 * Shared rate limiting (used by contact form; valuation form has its own)
 * ------------------------------------------------------------------------ */
function pbr_rate_ok( $type ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key = 'pbr_rate_' . $type . '_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= 3 ) {
		return false;
	}
	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
	return true;
}
