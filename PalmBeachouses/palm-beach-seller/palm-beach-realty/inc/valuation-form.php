<?php
/**
 * Palm Beach Realty — free home valuation form.
 *
 * Handles rendering, server-side validation, spam protection (honeypot +
 * rate limiting), lead creation, and the two outbound emails:
 *   1. Confirmation to the homeowner.
 *   2. New-lead notification to the agent.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* --------------------------------------------------------------------------
 * Render the form (used by page-valuation.php)
 * ------------------------------------------------------------------------ */
function pbr_render_valuation_form( $lead_id = 0 ) {

	// The page template calls this with no args — pick up the lead id from
	// the post-submit redirect (?pbr_done=1&lead=ID) so the confirmation
	// panel can render.
	if (
		empty( $lead_id )
		&& isset( $_GET['pbr_done'] ) && '1' === $_GET['pbr_done']
		&& isset( $_GET['lead'] )
	) {
		$lead_id = absint( $_GET['lead'] );
	}

	// If a lead id is passed and it's valid, show the confirmation panel.
	if ( $lead_id && pbr_lead_is_valid( $lead_id ) ) {
		pbr_render_confirmation( $lead_id );
		return;
	}

	// Rate-limited: show a clear message instead of the form.
	if ( isset( $_GET['pbr_rate_limited'] ) && '1' === $_GET['pbr_rate_limited'] ) {
		?>
		<div class="confirm-panel" role="status">
			<h2><?php esc_html_e( 'You have already submitted a valuation request', 'palmbeach' ); ?></h2>
			<p>
				<?php esc_html_e( 'To avoid duplicate requests, we limit submissions to one per email address every 12 hours. Your previous request is still being reviewed. If you need to make changes, please contact us directly and we will update your existing request.', 'palmbeach' ); ?>
			</p>
			<p class="mt-2">
				<a class="btn btn--navy" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact Me', 'palmbeach' ); ?></a>
			</p>
		</div>
		<?php
		return;
	}

	$errors = array();
	$old    = array();

	// Repopulate after a failed submit. The POST handler does a
	// Post/Redirect/Get, so $_POST is empty on the follow-up GET request —
	// the old values + errors travel with the redirect via a one-time
	// transient keyed by a random token.
	if ( isset( $_GET['pbr_errors'] ) && '1' === $_GET['pbr_errors'] && isset( $_GET['pbr_token'] ) ) {
		$token  = sanitize_text_field( wp_unslash( $_GET['pbr_token'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$stored = get_transient( 'pbr_form_' . $token );
		if ( is_array( $stored ) ) {
			$errors = $stored['errors'] ?? array();
			$old    = $stored['old'] ?? array();
			delete_transient( 'pbr_form_' . $token ); // one-time use
		}
	}

	$opts = pbr_lead_select_options();
	$agent = pbr_agent_name();
	?>
	<form class="form" method="post" action="<?php echo esc_url( home_url( '/free-home-valuation/' ) ); ?>">
		<input type="hidden" name="pbr_action" value="submit_valuation">
		<?php wp_nonce_field( 'pbr_valuation', 'pbr_valuation_nonce' ); ?>

		<?php if ( $errors ) : ?>
			<div class="form-errors" role="alert">
				<strong><?php esc_html_e( 'Please fix the following:', 'palmbeach' ); ?></strong>
				<ul>
				<?php foreach ( $errors as $e ) : ?>
					<li><?php echo esc_html( $e ); ?></li>
				<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<div class="field">
			<label for="pbr_address"><?php esc_html_e( 'Property Address', 'palmbeach' ); ?> <span class="req">*</span></label>
			<input class="input" type="text" id="pbr_address" name="pbr_address" required value="<?php echo esc_attr( $old['pbr_address'] ?? '' ); ?>" placeholder="123 Ocean Blvd">
			<div class="hint"><?php esc_html_e( 'The home you want valued.', 'palmbeach' ); ?></div>
		</div>

		<div class="form__row">
			<div class="field">
				<label for="pbr_name"><?php esc_html_e( 'Your Name', 'palmbeach' ); ?> <span class="req">*</span></label>
				<input class="input" type="text" id="pbr_name" name="pbr_name" required value="<?php echo esc_attr( $old['pbr_name'] ?? '' ); ?>">
			</div>
			<div class="field">
				<label for="pbr_phone"><?php esc_html_e( 'Phone Number', 'palmbeach' ); ?> <span class="req">*</span></label>
				<input class="input" type="tel" id="pbr_phone" name="pbr_phone" required inputmode="tel" value="<?php echo esc_attr( $old['pbr_phone'] ?? '' ); ?>" placeholder="(561) 555-0123">
			</div>
		</div>

		<div class="field">
			<label for="pbr_email"><?php esc_html_e( 'Email Address', 'palmbeach' ); ?> <span class="req">*</span></label>
			<input class="input" type="email" id="pbr_email" name="pbr_email" required value="<?php echo esc_attr( $old['pbr_email'] ?? '' ); ?>" placeholder="you@example.com">
		</div>

		<div class="form__row">
			<div class="field">
				<label for="pbr_property_type"><?php esc_html_e( 'Property Type', 'palmbeach' ); ?> <span class="req">*</span></label>
				<select class="select" id="pbr_property_type" name="pbr_property_type" required>
					<option value=""><?php esc_html_e( 'Select…', 'palmbeach' ); ?></option>
					<?php foreach ( $opts['pbr_property_type'] as $o ) : ?>
						<option value="<?php echo esc_attr( $o ); ?>" <?php selected( $old['pbr_property_type'] ?? '', $o ); ?>><?php echo esc_html( $o ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="pbr_timeframe"><?php esc_html_e( 'When are you hoping to sell?', 'palmbeach' ); ?> <span class="req">*</span></label>
				<select class="select" id="pbr_timeframe" name="pbr_timeframe" required>
					<option value=""><?php esc_html_e( 'Select…', 'palmbeach' ); ?></option>
					<?php foreach ( $opts['pbr_timeframe'] as $o ) : ?>
						<option value="<?php echo esc_attr( $o ); ?>" <?php selected( $old['pbr_timeframe'] ?? '', $o ); ?>><?php echo esc_html( $o ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="form__row">
			<div class="field">
				<label for="pbr_bedrooms"><?php esc_html_e( 'Bedrooms', 'palmbeach' ); ?> <span class="req">*</span></label>
				<input class="input" type="number" id="pbr_bedrooms" name="pbr_bedrooms" required min="0" max="20" inputmode="numeric" value="<?php echo esc_attr( $old['pbr_bedrooms'] ?? '' ); ?>" placeholder="3">
			</div>
			<div class="field">
				<label for="pbr_bathrooms"><?php esc_html_e( 'Bathrooms', 'palmbeach' ); ?> <span class="req">*</span></label>
				<input class="input" type="number" id="pbr_bathrooms" name="pbr_bathrooms" required min="0" max="20" step="0.5" inputmode="decimal" value="<?php echo esc_attr( $old['pbr_bathrooms'] ?? '' ); ?>" placeholder="2">
			</div>
		</div>

		<div class="field">
			<label for="pbr_sqft"><?php esc_html_e( 'Approximate Square Footage', 'palmbeach' ); ?> <span class="opt">(optional)</span></label>
			<input class="input" type="number" id="pbr_sqft" name="pbr_sqft" min="0" max="20000" inputmode="numeric" value="<?php echo esc_attr( $old['pbr_sqft'] ?? '' ); ?>" placeholder="2,100">
		</div>

		<div class="field">
			<label for="pbr_comments"><?php esc_html_e( 'Anything else we should know?', 'palmbeach' ); ?> <span class="opt">(optional)</span></label>
			<textarea class="textarea" id="pbr_comments" name="pbr_comments" placeholder="Recent updates, lot size, HOA, motivation for selling…"><?php echo esc_textarea( $old['pbr_comments'] ?? '' ); ?></textarea>
		</div>

		<!-- Honeypot: humans never see or fill this. -->
		<div class="hp-field" aria-hidden="true">
			<label for="pbr_website">Leave this field empty</label>
			<input type="text" id="pbr_website" name="pbr_website" tabindex="-1" autocomplete="off">
		</div>

		<label class="form__privacy">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3zm0 10.9h5c-.5 3.2-2.7 5.9-5 6.9V13z"/></svg>
			<span>
				<?php
				printf(
					/* translators: %s: site name */
					esc_html__( 'By submitting, you agree to be contacted about your free home valuation. Your information is kept private and is never shared. %s', 'palmbeach' ),
					esc_html( pbr_site_name() )
				);
				?>
			</span>
		</label>

		<button type="submit" class="btn btn--lg btn-block"><?php esc_html_e( 'Request My Free Home Valuation', 'palmbeach' ); ?></button>
	</form>
	<?php
}

/* --------------------------------------------------------------------------
 * Validation
 * ------------------------------------------------------------------------ */
function pbr_validate_submission( $data ) {
	$errors = array();

	$address = sanitize_text_field( $data['pbr_address'] ?? '' );
	$name    = sanitize_text_field( $data['pbr_name'] ?? '' );
	$email   = sanitize_email( $data['pbr_email'] ?? '' );
	$phone   = sanitize_text_field( $data['pbr_phone'] ?? '' );
	$ptype   = sanitize_text_field( $data['pbr_property_type'] ?? '' );
	$time    = sanitize_text_field( $data['pbr_timeframe'] ?? '' );
	$beds    = sanitize_text_field( $data['pbr_bedrooms'] ?? '' );
	$baths   = sanitize_text_field( $data['pbr_bathrooms'] ?? '' );

	if ( '' === $address ) {
		$errors[] = __( 'Please enter the property address.', 'palmbeach' );
	}
	if ( '' === $name ) {
		$errors[] = __( 'Please enter your name.', 'palmbeach' );
	}
	if ( ! is_email( $email ) ) {
		$errors[] = __( 'Please enter a valid email address.', 'palmbeach' );
	}
	if ( '' === $phone || 6 > preg_match_all( '/[0-9]/', $phone ) ) {
		$errors[] = __( 'Please enter a valid phone number.', 'palmbeach' );
	}
	if ( ! in_array( $ptype, pbr_lead_select_options()['pbr_property_type'], true ) ) {
		$errors[] = __( 'Please select a property type.', 'palmbeach' );
	}
	if ( ! in_array( $time, pbr_lead_select_options()['pbr_timeframe'], true ) ) {
		$errors[] = __( 'Please select your selling timeframe.', 'palmbeach' );
	}
	if ( '' === $beds || ! is_numeric( $beds ) || (int) $beds < 0 ) {
		$errors[] = __( 'Please enter the number of bedrooms.', 'palmbeach' );
	}
	if ( '' === $baths || ! is_numeric( $baths ) || (float) $baths < 0 ) {
		$errors[] = __( 'Please enter the number of bathrooms.', 'palmbeach' );
	}

	return $errors;
}

/* --------------------------------------------------------------------------
 * Spam / rate limiting
 * ------------------------------------------------------------------------ */

/**
 * Honeypot: if the hidden field has a value, it's a bot.
 */
function pbr_honeypot_failed( $data ) {
	return ! empty( $data['pbr_website'] );
}

/**
 * Rate limit: one submission per email per 12 hours.
 */
function pbr_rate_limited( $email ) {
	$key  = 'pbr_rl_' . md5( $email );
	$last = get_option( $key, 0 );
	if ( $last && ( time() - $last ) < 12 * HOUR_IN_SECONDS ) {
		return true;
	}
	update_option( $key, time(), false );
	return false;
}

/* --------------------------------------------------------------------------
 * Lead creation
 * ------------------------------------------------------------------------ */
function pbr_create_lead( $data ) {
	$address = sanitize_text_field( $data['pbr_address'] );
	$name    = sanitize_text_field( $data['pbr_name'] );

	$title = sprintf(
		/* translators: 1: address, 2: name */
		__( 'Valuation: %1$s — %2$s', 'palmbeach' ),
		$address,
		$name
	);

	$post_id = wp_insert_post(
		array(
			'post_title'  => $title,
			'post_status' => 'publish', // private CPT; never public
			'post_type'   => 'lead',
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	$meta = array(
		'pbr_address'         => $address,
		'pbr_name'            => $name,
		'pbr_email'           => sanitize_email( $data['pbr_email'] ),
		'pbr_phone'           => sanitize_text_field( $data['pbr_phone'] ),
		'pbr_property_type'   => sanitize_text_field( $data['pbr_property_type'] ),
		'pbr_bedrooms'        => sanitize_text_field( $data['pbr_bedrooms'] ),
		'pbr_bathrooms'       => sanitize_text_field( $data['pbr_bathrooms'] ),
		'pbr_sqft'            => sanitize_text_field( $data['pbr_sqft'] ?? '' ),
		'pbr_timeframe'       => sanitize_text_field( $data['pbr_timeframe'] ),
		'pbr_comments'        => wp_kses_post( $data['pbr_comments'] ?? '' ),
		'pbr_status'          => 'new',
		'pbr_notes'           => '',
		'pbr_estimated_value' => '',
		'pbr_cma_sent_date'   => '',
	);
	foreach ( $meta as $k => $v ) {
		if ( '' !== $v ) {
			update_post_meta( $post_id, $k, $v );
		}
	}

	update_post_meta( $post_id, 'pbr_submitted_at', current_time( 'mysql' ) );

	return $post_id;
}

/* --------------------------------------------------------------------------
 * Emails
 * ------------------------------------------------------------------------ */
function pbr_send_homeowner_confirmation( $lead_id, $data ) {
	$to      = sanitize_email( $data['pbr_email'] );
	$agent   = pbr_agent_name();
	$address = sanitize_text_field( $data['pbr_address'] );
	$subject = sprintf(
		/* translators: %s: site name */
		__( 'We received your free home valuation request — %s', 'palmbeach' ),
		pbr_site_name()
	);

	$body = array();
	$body[] = sprintf( /* translators: %s: name */ __( 'Hi %s,', 'palmbeach' ), $data['pbr_name'] );
	$body[] = '';
	$body[] = sprintf(
		/* translators: %s: address */
		__( "Thanks for requesting a free, personalized home valuation for %s. Your request has been received.", 'palmbeach' ),
		$address
	);
	$body[] = '';
	$body[] = __( 'Here is what happens next:', 'palmbeach' );
	$body[] = sprintf( '1. %s', __( 'I will personally review comparable homes and recent local market research for your area.', 'palmbeach' ) );
	$body[] = '2. ' . __( 'I will prepare your Comparative Market Analysis (CMA) and estimated value.', 'palmbeach' );
	$body[] = '3. ' . __( 'I will personally send your valuation to you and follow up to answer any questions.', 'palmbeach' );
	$body[] = '';
	$body[] = __( 'Your information is kept private and is never shared.', 'palmbeach' );
	$body[] = '';
	$body[] = __( '—', 'palmbeach' ) . ' ' . $agent;
	$body[] = pbr_site_name();
	if ( pbr_agent_phone() ) {
		$body[] = pbr_agent_phone();
	}

	wp_mail( $to, $subject, implode( "\n", $body ) );
}

function pbr_send_agent_notification( $lead_id, $data ) {
	$to      = pbr_notification_email();
	$subject = sprintf(
		/* translators: 1: name, 2: address */
		__( 'New home valuation request: %1$s — %2$s', 'palmbeach' ),
		$data['pbr_name'],
		$data['pbr_address']
	);

	$lines = array();
	$lines[] = __( 'You have a new home valuation request.', 'palmbeach' );
	$lines[] = '';
	$lines[] = '• ' . __( 'Homeowner', 'palmbeach' ) . ': ' . $data['pbr_name'];
	$lines[] = '• ' . __( 'Address', 'palmbeach' ) . ': ' . $data['pbr_address'];
	$lines[] = '• ' . __( 'Email', 'palmbeach' ) . ': ' . $data['pbr_email'];
	$lines[] = '• ' . __( 'Phone', 'palmbeach' ) . ': ' . $data['pbr_phone'];
	$lines[] = '• ' . __( 'Property type', 'palmbeach' ) . ': ' . $data['pbr_property_type'];
	$lines[] = '• ' . __( 'Bed / Bath', 'palmbeach' ) . ': ' . $data['pbr_bedrooms'] . ' / ' . $data['pbr_bathrooms'];
	if ( ! empty( $data['pbr_sqft'] ) ) {
		$lines[] = '• ' . __( 'Approx. sq ft', 'palmbeach' ) . ': ' . $data['pbr_sqft'];
	}
	$lines[] = '• ' . __( 'Timeframe', 'palmbeach' ) . ': ' . $data['pbr_timeframe'];
	if ( ! empty( $data['pbr_comments'] ) ) {
		$lines[] = '• ' . __( 'Notes', 'palmbeach' ) . ': ' . wp_strip_all_tags( $data['pbr_comments'] );
	}
	$lines[] = '';
	$lines[] = __( 'Open the lead in your dashboard to review details, prepare your CMA, and update the status.', 'palmbeach' );
	$lines[] = '';
	$lines[] = __( 'Lead dashboard:', 'palmbeach' ) . ' ' . admin_url( 'admin.php?page=pbr-leads&lead=' . $lead_id );

	wp_mail( $to, $subject, implode( "\n", $lines ) );
}

/* --------------------------------------------------------------------------
 * POST handler (runs before the page template renders)
 * ------------------------------------------------------------------------ */
function pbr_handle_valuation_submission() {
	if ( ! isset( $_POST['pbr_action'] ) || 'submit_valuation' !== $_POST['pbr_action'] ) {
		return;
	}
	if ( ! is_page( 'free-home-valuation' ) ) {
		return;
	}
	if ( ! isset( $_POST['pbr_valuation_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pbr_valuation_nonce'] ) ), 'pbr_valuation' ) ) {
		wp_safe_redirect( add_query_arg( 'pbr_errors', '1', home_url( '/free-home-valuation/' ) ) );
		exit;
	}

	$data = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	// Honeypot.
	if ( pbr_honeypot_failed( $data ) ) {
		// Silently "succeed" to not tip off bots.
		wp_safe_redirect( add_query_arg( array( 'pbr_done' => '1', 'lead' => '0' ), home_url( '/free-home-valuation/' ) ) );
		exit;
	}

	$errors = pbr_validate_submission( $data );
	if ( $errors ) {
		// Pass the old values + errors back through the redirect via a
		// one-time transient so the form can repopulate and list the issues.
		$token = wp_generate_password( 24, false, false );
		set_transient(
			'pbr_form_' . $token,
			array(
				'errors' => $errors,
				'old'    => $data,
			),
		 5 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( array( 'pbr_errors' => '1', 'pbr_token' => $token ), home_url( '/free-home-valuation/' ) ) );
		exit;
	}

	// Rate limit.
	if ( pbr_rate_limited( sanitize_email( $data['pbr_email'] ) ) ) {
		wp_safe_redirect( add_query_arg( 'pbr_rate_limited', '1', home_url( '/free-home-valuation/' ) ) );
		exit;
	}

	$lead_id = pbr_create_lead( $data );
	if ( is_wp_error( $lead_id ) ) {
		wp_safe_redirect( add_query_arg( 'pbr_errors', '1', home_url( '/free-home-valuation/' ) ) );
		exit;
	}

	pbr_send_homeowner_confirmation( $lead_id, $data );
	pbr_send_agent_notification( $lead_id, $data );

	wp_safe_redirect( add_query_arg( array( 'pbr_done' => '1', 'lead' => $lead_id ), home_url( '/free-home-valuation/' ) ) );
	exit;
}
add_action( 'template_redirect', 'pbr_handle_valuation_submission' );

/* --------------------------------------------------------------------------
 * Confirmation panel
 * ------------------------------------------------------------------------ */
function pbr_render_confirmation( $lead_id ) {
	$lead = get_post( $lead_id );
	if ( ! $lead ) {
		return;
	}
	$name = get_post_meta( $lead_id, 'pbr_name', true );
	?>
	<div class="confirm-panel" role="status">
		<div class="check">
			<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</div>
		<h2><?php esc_html_e( 'Thank you — your request is in!', 'palmbeach' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: %s: name */
				esc_html__( 'Hi %s, we received your free home valuation request. A confirmation email is on its way to you.', 'palmbeach' ),
				esc_html( $name )
			);
			?>
		</p>
		<p class="lead">
			<?php esc_html_e( 'Next, I will personally review comparable homes and local market research, prepare your Comparative Market Analysis, and send your personalized valuation to you.', 'palmbeach' ); ?>
		</p>
		<p class="mt-2">
			<a class="btn btn--navy" href="<?php echo esc_url( home_url( '/selling-your-home/' ) ); ?>"><?php esc_html_e( 'Read: Selling Your Home', 'palmbeach' ); ?></a>
			<a class="btn btn--outline" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact Me', 'palmbeach' ); ?></a>
		</p>
	</div>
	<?php
}

/* --------------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------------ */
function pbr_lead_is_valid( $lead_id ) {
	$post = get_post( $lead_id );
	return $post && 'lead' === $post->post_type;
}
