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
		'agent_broker'       => '',
		'agent_bio'          => '',
		'agent_photo'        => 0,
		'notification_email' => get_option( 'admin_email' ),
		// Homepage hero.
		'hero_eyebrow'       => __( 'Free & Personalized', 'palmbeach' ),
		'hero_headline'      => __( 'Discover What Your Home Is Worth', 'palmbeach' ),
		'hero_subheading'    => __( 'Get a personalized property valuation based on comparable homes and local market research. Submit your information, and I will personally review your property and prepare a valuation.', 'palmbeach' ),
		'hero_note'          => __( 'Prepared personally by a local agent. No automated estimates, no obligation.', 'palmbeach' ),
		'hero_primary_label' => __( 'Request My Free Home Valuation', 'palmbeach' ),
		'hero_primary_url'   => '#valuation-form',
		'hero_secondary_label' => __( 'How Selling Works', 'palmbeach' ),
		'hero_secondary_url'   => get_option( 'home_url', home_url( '/selling-your-home/' ) ),
		// Hero background: none | image | video.
		'hero_media_type'    => 'none',
		'hero_image'         => 0,
		'hero_video'         => 0,
		'hero_video_poster'  => 0,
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
	$int_keys = array( 'hero_image', 'hero_video', 'hero_video_poster', 'agent_photo' );
	$media_type = isset( $_POST['hero_media_type'] ) ? sanitize_key( wp_unslash( $_POST['hero_media_type'] ) ) : 'none';
	if ( ! in_array( $media_type, array( 'none', 'image', 'video' ), true ) ) {
		$media_type = 'none';
	}
	foreach ( array_keys( $defaults ) as $key ) {
		$val = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( in_array( $key, $int_keys, true ) ) {
			$val = absint( $val );
		} elseif ( in_array( $key, array( 'agent_email', 'notification_email' ), true ) ) {
			$val = sanitize_email( $val );
		} elseif ( 'agent_bio' === $key || 'hero_subheading' === $key ) {
			$val = wp_kses_post( $val );
		} else {
			$val = sanitize_text_field( $val );
		}
		$out[ $key ] = $val;
	}
	$out['hero_media_type'] = $media_type;
	// Ignore media ids when the background type doesn't use them.
	if ( 'image' !== $media_type ) {
		$out['hero_image']      = 0;
		$out['hero_video_poster'] = 0;
	}
	if ( 'video' !== $media_type ) {
		$out['hero_video'] = 0;
	}
	update_option( 'pbr_options', $out );
}
add_action( 'admin_init', 'pbr_save_options' );

function pbr_render_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_media();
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
					<th scope="row"><label for="agent_broker"><?php esc_html_e( 'Brokerage (optional)', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="agent_broker" name="agent_broker" value="<?php echo esc_attr( $opts['agent_broker'] ); ?>" class="regular-text" placeholder="e.g. Coastal Realty Group"></td>
				</tr>
				<tr>
					<th scope="row"><label for="agent_bio"><?php esc_html_e( 'Short Bio (About page)', 'palmbeach' ); ?></label></th>
					<td><textarea id="agent_bio" name="agent_bio" rows="5" class="large-text"><?php echo esc_textarea( $opts['agent_bio'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'A few honest sentences about you. Do not list credentials you do not hold.', 'palmbeach' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Profile Photo', 'palmbeach' ); ?></th>
						<td>
							<input type="hidden" id="agent_photo" name="agent_photo" value="<?php echo esc_attr( $opts['agent_photo'] ); ?>">
							<img id="agent_photo_preview" src="<?php echo $opts['agent_photo'] ? esc_url( wp_get_attachment_image_url( (int) $opts['agent_photo'], 'medium' ) ) : ''; ?>" style="max-width:140px;max-height:140px;object-fit:cover;border-radius:50%;margin-bottom:8px;" <?php echo $opts['agent_photo'] ? '' : 'hidden'; ?>>
							<button type="button" class="button" id="pbr-pick-agent-photo"><?php esc_html_e( 'Choose Photo', 'palmbeach' ); ?></button>
							<button type="button" class="button" id="pbr-clear-agent-photo"><?php esc_html_e( 'Remove', 'palmbeach' ); ?></button>
							<p class="description"><?php esc_html_e( 'A square headshot works best. Shown on the About page.', 'palmbeach' ); ?></p>
						</td>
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

			<h2 class="title"><?php esc_html_e( 'Homepage Hero', 'palmbeach' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="hero_eyebrow"><?php esc_html_e( 'Eyebrow (small line above the headline)', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="hero_eyebrow" name="hero_eyebrow" value="<?php echo esc_attr( $opts['hero_eyebrow'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="hero_headline"><?php esc_html_e( 'Headline', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="hero_headline" name="hero_headline" value="<?php echo esc_attr( $opts['hero_headline'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="hero_subheading"><?php esc_html_e( 'Subheading', 'palmbeach' ); ?></label></th>
					<td><textarea id="hero_subheading" name="hero_subheading" rows="4" class="large-text"><?php echo esc_textarea( $opts['hero_subheading'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="hero_note"><?php esc_html_e( 'Note under the buttons', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="hero_note" name="hero_note" value="<?php echo esc_attr( $opts['hero_note'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="hero_primary_label"><?php esc_html_e( 'Primary button label', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="hero_primary_label" name="hero_primary_label" value="<?php echo esc_attr( $opts['hero_primary_label'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="hero_primary_url"><?php esc_html_e( 'Primary button link', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="hero_primary_url" name="hero_primary_url" value="<?php echo esc_attr( $opts['hero_primary_url'] ); ?>" class="regular-text" placeholder="#valuation-form"></td>
				</tr>
				<tr>
					<th scope="row"><label for="hero_secondary_label"><?php esc_html_e( 'Secondary button label (leave blank to hide)', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="hero_secondary_label" name="hero_secondary_label" value="<?php echo esc_attr( $opts['hero_secondary_label'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="hero_secondary_url"><?php esc_html_e( 'Secondary button link', 'palmbeach' ); ?></label></th>
					<td><input type="text" id="hero_secondary_url" name="hero_secondary_url" value="<?php echo esc_attr( $opts['hero_secondary_url'] ); ?>" class="regular-text"></td>
				</tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'Hero Background', 'palmbeach' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Background type', 'palmbeach' ); ?></th>
					<td>
						<label><input type="radio" name="hero_media_type" value="none" <?php checked( $opts['hero_media_type'], 'none' ); ?>> <?php esc_html_e( 'None (solid color)', 'palmbeach' ); ?></label><br>
						<label><input type="radio" name="hero_media_type" value="image" <?php checked( $opts['hero_media_type'], 'image' ); ?>> <?php esc_html_e( 'Image', 'palmbeach' ); ?></label><br>
						<label><input type="radio" name="hero_media_type" value="video" <?php checked( $opts['hero_media_type'], 'video' ); ?>> <?php esc_html_e( 'Video', 'palmbeach' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Background image', 'palmbeach' ); ?></th>
					<td>
						<input type="hidden" id="hero_image" name="hero_image" value="<?php echo esc_attr( $opts['hero_image'] ); ?>">
						<img id="hero_image_preview" src="<?php echo $opts['hero_image'] ? esc_url( wp_get_attachment_image_url( (int) $opts['hero_image'], 'medium' ) ) : ''; ?>" style="max-width:220px;max-height:120px;object-fit:cover;border-radius:6px;margin-bottom:8px;" <?php echo $opts['hero_image'] ? '' : 'hidden'; ?>>
						<button type="button" class="button" id="pbr-pick-hero-image"><?php esc_html_e( 'Choose Image', 'palmbeach' ); ?></button>
						<button type="button" class="button" id="pbr-clear-hero-image"><?php esc_html_e( 'Remove', 'palmbeach' ); ?></button>
						<p class="description"><?php esc_html_e( 'A wide photo works best (e.g. 1920px or wider).', 'palmbeach' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Background video', 'palmbeach' ); ?></th>
					<td>
						<input type="hidden" id="hero_video" name="hero_video" value="<?php echo esc_attr( $opts['hero_video'] ); ?>">
						<p class="description" id="hero_video_preview" style="margin-bottom:8px;"><?php echo $opts['hero_video'] ? esc_html( get_the_title( (int) $opts['hero_video'] ) ) : ''; ?></p>
						<button type="button" class="button" id="pbr-pick-hero-video"><?php esc_html_e( 'Choose Video', 'palmbeach' ); ?></button>
						<button type="button" class="button" id="pbr-clear-hero-video"><?php esc_html_e( 'Remove', 'palmbeach' ); ?></button>
						<p class="description"><?php esc_html_e( 'Upload an MP4 to the Media Library first, then choose it here. It plays muted, looping, behind the text.', 'palmbeach' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Video poster image', 'palmbeach' ); ?></th>
					<td>
						<input type="hidden" id="hero_video_poster" name="hero_video_poster" value="<?php echo esc_attr( $opts['hero_video_poster'] ); ?>">
						<img id="hero_video_poster_preview" src="<?php echo $opts['hero_video_poster'] ? esc_url( wp_get_attachment_image_url( (int) $opts['hero_video_poster'], 'medium' ) ) : ''; ?>" style="max-width:220px;max-height:120px;object-fit:cover;border-radius:6px;margin-bottom:8px;" <?php echo $opts['hero_video_poster'] ? '' : 'hidden'; ?>>
						<button type="button" class="button" id="pbr-pick-hero-poster"><?php esc_html_e( 'Choose Poster', 'palmbeach' ); ?></button>
						<button type="button" class="button" id="pbr-clear-hero-poster"><?php esc_html_e( 'Remove', 'palmbeach' ); ?></button>
						<p class="description"><?php esc_html_e( 'Shown before the video loads. Optional.', 'palmbeach' ); ?></p>
					</td>
				</tr>
			</table>

			<script>
			( function () {
				var frames = {};
				function picker( id, title, library ) {
					var btn = document.getElementById( id );
					if ( ! btn ) { return; }
					btn.addEventListener( 'click', function () {
						if ( frames[ id ] ) { frames[ id ].open(); return; }
						frames[ id ] = wp.media( {
							title: title,
							library: { type: library },
							multiple: false,
							button: { text: 'Use this media' }
						} );
						frames[ id ].on( 'select', function () {
							var att = frames[ id ].state().get( 'selection' ).first().toJSON();
							var field = btn.getAttribute( 'data-field' );
							var preview = btn.getAttribute( 'data-preview' );
							document.getElementById( field ).value = att.id;
							if ( preview ) {
								var img = document.getElementById( preview );
								if ( att.url && preview.indexOf( 'image' ) !== -1 || ( att.url && preview.indexOf( 'poster' ) !== -1 ) ) {
									img.src = att.url;
								}
								img.hidden = false;
								if ( preview.indexOf( 'video_preview' ) !== -1 ) {
									img.textContent = att.title || att.url;
								}
							}
						} );
						frames[ id ].open();
					} );
				}
				document.getElementById( 'pbr-pick-hero-image' ).setAttribute( 'data-field', 'hero_image' );
				document.getElementById( 'pbr-pick-hero-image' ).setAttribute( 'data-preview', 'hero_image_preview' );
				document.getElementById( 'pbr-pick-hero-video' ).setAttribute( 'data-field', 'hero_video' );
				document.getElementById( 'pbr-pick-hero-video' ).setAttribute( 'data-preview', 'hero_video_preview' );
				document.getElementById( 'pbr-pick-hero-poster' ).setAttribute( 'data-field', 'hero_video_poster' );
				document.getElementById( 'pbr-pick-hero-poster' ).setAttribute( 'data-preview', 'hero_video_poster_preview' );
				document.getElementById( 'pbr-pick-agent-photo' ).setAttribute( 'data-field', 'agent_photo' );
				document.getElementById( 'pbr-pick-agent-photo' ).setAttribute( 'data-preview', 'agent_photo_preview' );
				picker( 'pbr-pick-hero-image', 'Choose Background Image', 'image' );
				picker( 'pbr-pick-hero-video', 'Choose Background Video', 'video' );
				picker( 'pbr-pick-hero-poster', 'Choose Video Poster', 'image' );
				picker( 'pbr-pick-agent-photo', 'Choose Profile Photo', 'image' );
				function clearBtn( id, field, preview ) {
					var btn = document.getElementById( id );
					if ( ! btn ) { return; }
					btn.addEventListener( 'click', function () {
						document.getElementById( field ).value = 0;
						var p = document.getElementById( preview );
						if ( p ) {
							if ( p.tagName === 'IMG' ) { p.hidden = true; p.src = ''; }
							else { p.textContent = ''; }
						}
					} );
				}
				clearBtn( 'pbr-clear-hero-image', 'hero_image', 'hero_image_preview' );
				clearBtn( 'pbr-clear-hero-video', 'hero_video', 'hero_video_preview' );
				clearBtn( 'pbr-clear-hero-poster', 'hero_video_poster', 'hero_video_poster_preview' );
				clearBtn( 'pbr-clear-agent-photo', 'agent_photo', 'agent_photo_preview' );
			} )();
			</script>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
