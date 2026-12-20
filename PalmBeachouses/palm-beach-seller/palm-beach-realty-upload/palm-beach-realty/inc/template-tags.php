<?php
/**
 * Palm Beach Realty — template tags & helpers.
 *
 * Small utilities used across templates.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* --------------------------------------------------------------------------
 * Excerpt length
 * ------------------------------------------------------------------------ */
function pbr_excerpt_length() {
	return 22;
}
add_filter( 'excerpt_length', 'pbr_excerpt_length' );

function pbr_excerpt_more( $more ) {
	return '…';
}
add_filter( 'excerpt_more', 'pbr_excerpt_more' );

/* --------------------------------------------------------------------------
 * Breadcrumbs (simple, no plugin needed)
 * ------------------------------------------------------------------------ */
function pbr_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}

	$items = array();
	$items[] = array(
		'label' => __( 'Home', 'palmbeach' ),
		'url'   => home_url( '/' ),
	);

	if ( is_page() ) {
		$items[] = array( 'label' => get_the_title() );
	} elseif ( is_single() ) {
		$items[] = array(
			'label' => __( 'Blog', 'palmbeach' ),
			'url'   => home_url( '/blog/' ),
		);
		$items[] = array( 'label' => get_the_title() );
	} elseif ( is_post_type_archive( 'market_report' ) ) {
		$items[] = array( 'label' => __( 'Market Insights', 'palmbeach' ) );
	} elseif ( is_post_type_archive( 'neighborhood' ) ) {
		$items[] = array( 'label' => __( 'Neighborhoods', 'palmbeach' ) );
	} elseif ( is_singular( 'market_report' ) ) {
		$items[] = array(
			'label' => __( 'Market Insights', 'palmbeach' ),
			'url'   => home_url( '/market-insights/' ),
		);
		$items[] = array( 'label' => get_the_title() );
	} elseif ( is_singular( 'neighborhood' ) ) {
		$items[] = array(
			'label' => __( 'Neighborhoods', 'palmbeach' ),
			'url'   => home_url( '/neighborhoods/' ),
		);
		$items[] = array( 'label' => get_the_title() );
	}

	if ( count( $items ) < 2 ) {
		return;
	}

	echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'palmbeach' ) . '">';
	echo '<ol>';
	foreach ( $items as $i => $item ) {
		echo '<li>';
		if ( isset( $item['url'] ) && $i < count( $items ) - 1 ) {
			echo '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['label'] ) . '</a>';
		} else {
			echo esc_html( $item['label'] );
		}
		echo '</li>';
	}
	echo '</ol>';
	echo '</nav>';
}

/* --------------------------------------------------------------------------
 * Market report cards (for archive + front page)
 * ------------------------------------------------------------------------ */
function pbr_market_cards( $limit = 3 ) {
	$reports = get_posts(
		array(
			'post_type'      => 'market_report',
			'posts_per_page' => $limit,
			'post_status'    => 'publish',
		)
	);

	if ( ! $reports ) {
		echo '<p class="empty-note">' . esc_html__( 'Market reports will appear here once published.', 'palmbeach' ) . '</p>';
		return;
	}

	echo '<div class="grid grid--3">';
	foreach ( $reports as $report ) {
		$src  = get_post_meta( $report->ID, 'pbr_report_source', true );
		$date = get_post_meta( $report->ID, 'pbr_report_date', true );
		?>
		<article class="card card--icon">
			<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M3 3v18h18M7 16l4-4 3 3 5-6"/></svg></div>
			<h3><a href="<?php echo esc_url( get_permalink( $report->ID ) ); ?>"><?php echo esc_html( $report->post_title ); ?></a></h3>
			<p><?php echo esc_html( wp_trim_words( $report->post_excerpt, 20 ) ); ?></p>
			<?php if ( $src || $date ) : ?>
				<div class="meta">
					<?php if ( $date ) : ?><span><?php echo esc_html( $date ); ?></span><?php endif; ?>
					<?php if ( $src ) : ?><span>· <?php echo esc_html( $src ); ?></span><?php endif; ?>
				</div>
			<?php endif; ?>
		</article>
		<?php
	}
	echo '</div>';
}

/* --------------------------------------------------------------------------
 * Neighborhood cards
 * ------------------------------------------------------------------------ */
function pbr_neighborhood_cards( $limit = 6 ) {
	$hoods = get_posts(
		array(
			'post_type'      => 'neighborhood',
			'posts_per_page' => $limit,
			'post_status'    => 'publish',
		)
	);

	if ( ! $hoods ) {
		echo '<p class="empty-note">' . esc_html__( 'Neighborhood guides will appear here once published.', 'palmbeach' ) . '</p>';
		return;
	}

	echo '<div class="grid grid--3">';
	foreach ( $hoods as $hood ) {
		$thumb_id = get_post_thumbnail_id( $hood->ID );
		?>
		<article class="card card--image">
			<div class="card__image">
				<?php if ( $thumb_id ) : ?>
					<?php echo wp_get_attachment_image( $thumb_id, 'medium', false, array( 'loading' => 'lazy' ) ); ?>
				<?php endif; ?>
			</div>
			<h3><a href="<?php echo esc_url( get_permalink( $hood->ID ) ); ?>"><?php echo esc_html( $hood->post_title ); ?></a></h3>
			<p><?php echo esc_html( wp_trim_words( $hood->post_excerpt, 18 ) ); ?></p>
		</article>
		<?php
	}
	echo '</div>';
}

/* --------------------------------------------------------------------------
 * Form select options (used by the valuation form)
 * ------------------------------------------------------------------------ */
function pbr_select_options( $field, $selected = '' ) {
	$selected = sanitize_text_field( $selected );
	$map = array(
		'property_type' => array(
			'single_family'   => __( 'Single-family home', 'palmbeach' ),
			'condo'          => __( 'Condominium', 'palmbeach' ),
			'townhouse'      => __( 'Townhouse', 'palmbeach' ),
			'waterfront'      => __( 'Waterfront property', 'palmbeach' ),
			'other'           => __( 'Other', 'palmbeach' ),
		),
		'bedrooms' => array(
			'' => __( 'Select…', 'palmbeach' ),
			'1' => '1',
			'2' => '2',
			'3' => '3',
			'4' => '4',
			'5' => '5+',
		),
		'bathrooms' => array(
			'' => __( 'Select…', 'palmbeach' ),
			'1' => '1',
			'2' => '2',
			'3' => '3',
			'4' => '4',
			'5' => '5+',
		),
		'timeframe' => array(
			'asap'          => __( 'As soon as possible', 'palmbeach' ),
			'1_3_months'    => __( 'Within 1–3 months', 'palmbeach' ),
			'3_6_months'    => __( 'In 3–6 months', 'palmbeach' ),
			'6_12_months'   => __( 'In 6–12 months', 'palmbeach' ),
			'just_exploring' => __( 'Just exploring', 'palmbeach' ),
		),
	);

	$options = isset( $map[ $field ] ) ? $map[ $field ] : array();
	$html    = '';
	foreach ( $options as $value => $label ) {
		$sel = ( $value === $selected ) ? ' selected' : '';
		$html .= '<option value="' . esc_attr( $value ) . '"' . $sel . '>' . esc_html( $label ) . '</option>';
	}
	return $html;
}

/* Note: pbr_option() and all agent identity helpers (pbr_agent_name,
 * pbr_agent_initials, pbr_agent_title, pbr_agent_phone, pbr_agent_phone_href,
 * pbr_agent_email, pbr_agent_license, pbr_agent_bio, pbr_notification_email,
 * pbr_site_name) live in functions.php — the single source of truth. */

/* --------------------------------------------------------------------------
 * Page hero (reusable section opener)
 * ------------------------------------------------------------------------ */
function pbr_page_hero( $title, $subtitle = '' ) {
	?>
	<section class="page-hero">
		<div class="container">
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $subtitle ) : ?>
				<p class="lead"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/* --------------------------------------------------------------------------
 * Section URL helpers (used by templates, header, footer)
 * ------------------------------------------------------------------------ */
function pbr_valuation_url() {
	$page = get_page_by_path( 'valuation' );
	if ( $page ) {
		return get_permalink( $page->ID );
	}
	// Fallback: home page, which always carries the valuation form.
	return home_url( '/' );
}

function pbr_contact_url() {
	$page = get_page_by_path( 'contact' );
	if ( $page ) {
		return get_permalink( $page->ID );
	}
	return home_url( '/' );
}

function pbr_neighborhoods_url() {
	$page = get_page_by_path( 'neighborhoods' );
	if ( $page ) {
		return get_permalink( $page->ID );
	}
	// Fallback: the neighborhood CPT archive.
	return get_post_type_archive_link( 'neighborhood' );
}

function pbr_market_insights_url() {
	$page = get_page_by_path( 'market-insights' );
	if ( $page ) {
		return get_permalink( $page->ID );
	}
	// Fallback: the market report CPT archive.
	return get_post_type_archive_link( 'market_report' );
}

/* --------------------------------------------------------------------------
 * Market-report meta helpers (used by archive-market_report.php / single)
 * ------------------------------------------------------------------------ */
function pbr_report_source( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return esc_html( get_post_meta( $post_id, 'pbr_report_source', true ) );
}

function pbr_report_date( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$raw = get_post_meta( $post_id, 'pbr_report_date', true );
	if ( ! $raw ) {
		return '';
	}
	$ts = strtotime( $raw );
	if ( false === $ts ) {
		return esc_html( $raw );
	}
	return esc_html( date_i18n( get_option( 'date_format' ), $ts ) );
}

/* Note: pbr_cta_band() is defined in functions.php (loads first) and is the
 * single source of truth for the reusable CTA band. */
