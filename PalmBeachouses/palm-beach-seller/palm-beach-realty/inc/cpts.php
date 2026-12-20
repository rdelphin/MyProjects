<?php
/**
 * Palm Beach Realty — custom post types.
 *
 * CPTs:
 *  - lead           (private seller-valuation leads — admin only)
 *  - market_report  (local market insights with source + date)
 *  - neighborhood   (local SEO community pages)
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* --------------------------------------------------------------------------
 * Registration
 * ------------------------------------------------------------------------ */
function pbr_register_cpts() {

	// Leads — private. Never public, never in menus, admin-only UI.
	register_post_type( 'lead', array(
		'labels'       => array(
			'name'               => __( 'Leads', 'palmbeach' ),
			'singular_name'      => __( 'Lead', 'palmbeach' ),
			'add_new'            => __( 'Add New Lead', 'palmbeach' ),
			'add_new_item'       => __( 'Add New Lead', 'palmbeach' ),
			'edit_item'          => __( 'Edit Lead', 'palmbeach' ),
			'new_item'           => __( 'New Lead', 'palmbeach' ),
			'view_item'          => __( 'View Lead', 'palmbeach' ),
			'search_items'       => __( 'Search Leads', 'palmbeach' ),
			'not_found'          => __( 'No leads found.', 'palmbeach' ),
			'menu_name'          => __( 'Leads', 'palmbeach' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => false, // hidden; we provide our own dashboard
		'show_in_rest' => false,
		'supports'     => array( 'title' ),
		'menu_icon'    => 'dashicons-megaphone',
		'menu_position' => 20,
		'can_export'   => true,
	) );

	// Market reports (local insights, carry source + date so nothing is invented).
	register_post_type( 'market_report', array(
		'labels'       => array(
			'name'          => __( 'Market Reports', 'palmbeach' ),
			'singular_name' => __( 'Market Report', 'palmbeach' ),
			'menu_name'     => __( 'Market Insights', 'palmbeach' ),
		),
		'public'       => true,
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'market-reports', 'with_front' => false ),
		'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'comments' ),
		'menu_icon'    => 'dashicons-chart-line',
		'menu_position' => 25,
		'show_in_rest' => true,
	) );

	// Neighborhoods (local SEO community pages).
	register_post_type( 'neighborhood', array(
		'labels'       => array(
			'name'          => __( 'Neighborhoods', 'palmbeach' ),
			'singular_name' => __( 'Neighborhood', 'palmbeach' ),
			'menu_name'     => __( 'Neighborhoods', 'palmbeach' ),
		),
		'public'       => true,
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'neighborhood-guides', 'with_front' => false ),
		'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
		'menu_icon'    => 'dashicons-location-alt',
		'menu_position' => 26,
		'show_in_rest' => true,
	) );
}
add_action( 'init', 'pbr_register_cpts' );

/* Give the default blog a real archive so /blog/ resolves (scoped to 'post'
 * only so it never clobbers the CPT rewrite slugs). */
function pbr_blog_archive_args( $args, $post_type ) {
	if ( 'post' !== $post_type ) {
		return $args;
	}
	$args['has_archive']   = true;
	$args['archive_title'] = __( 'News & Insights', 'palmbeach' );
	$args['rewrite']       = array( 'slug' => 'blog', 'with_front' => false );
	return $args;
}
add_filter( 'register_post_type_args', 'pbr_blog_archive_args', 10, 2 );

/* --------------------------------------------------------------------------
 * Lead meta box (fallback manual entry + the full detail fields)
 * ------------------------------------------------------------------------ */
function pbr_lead_meta_boxes( $post ) {
	if ( 'lead' !== $post->post_type ) {
		return;
	}
	add_meta_box( 'pbr_lead_details', __( 'Lead Details', 'palmbeach' ), 'pbr_render_lead_meta', 'lead', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'pbr_lead_meta_boxes' );

/**
 * Canonical lead meta keys (used by the form, dashboard, and export).
 */
function pbr_lead_meta_keys() {
	return array(
		'pbr_address'         => array( 'label' => __( 'Property Address', 'palmbeach' ), 'type' => 'text' ),
		'pbr_name'            => array( 'label' => __( 'Homeowner Name', 'palmbeach' ), 'type' => 'text' ),
		'pbr_email'           => array( 'label' => __( 'Email', 'palmbeach' ), 'type' => 'email' ),
		'pbr_phone'           => array( 'label' => __( 'Phone', 'palmbeach' ), 'type' => 'text' ),
		'pbr_property_type'   => array( 'label' => __( 'Property Type', 'palmbeach' ), 'type' => 'select' ),
		'pbr_bedrooms'        => array( 'label' => __( 'Bedrooms', 'palmbeach' ), 'type' => 'text' ),
		'pbr_bathrooms'       => array( 'label' => __( 'Bathrooms', 'palmbeach' ), 'type' => 'text' ),
		'pbr_sqft'            => array( 'label' => __( 'Approx. Sq Ft', 'palmbeach' ), 'type' => 'text' ),
		'pbr_timeframe'       => array( 'label' => __( 'Selling Timeframe', 'palmbeach' ), 'type' => 'select' ),
		'pbr_comments'        => array( 'label' => __( 'Comments', 'palmbeach' ), 'type' => 'textarea' ),
		'pbr_status'          => array( 'label' => __( 'Status', 'palmbeach' ), 'type' => 'select' ),
		'pbr_notes'           => array( 'label' => __( 'Private Notes', 'palmbeach' ), 'type' => 'textarea' ),
		'pbr_estimated_value' => array( 'label' => __( 'Preliminary Estimated Value', 'palmbeach' ), 'type' => 'text' ),
		'pbr_cma_sent_date'   => array( 'label' => __( 'Valuation Sent Date', 'palmbeach' ), 'type' => 'date' ),
	);
}

function pbr_lead_select_options() {
	return array(
		'pbr_property_type' => array(
			'Single Family', 'Condo', 'Townhouse', 'Multi-Family',
			'Land', 'Waterfront', 'New Construction', 'Other',
		),
		'pbr_timeframe' => array(
			'Just exploring', 'Within 3 months', '3–6 months',
			'6–12 months', 'Over a year',
		),
		'pbr_status' => pbr_lead_statuses(),
	);
}

function pbr_render_lead_meta( $post ) {
	wp_nonce_field( 'pbr_lead_save', 'pbr_lead_nonce' );
	$g = function ( $key ) use ( $post ) { return get_post_meta( $post->ID, $key, true ); };
	$opts = pbr_lead_select_options();

	foreach ( pbr_lead_meta_keys() as $key => $field ) {
		$cur = $g( $key );
		$cur = ( '' === $cur || null === $cur ) ? '' : $cur;
		echo '<div class="form-field">';
		echo '<label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $field['label'] ) . '</strong></label><br>';
		if ( 'textarea' === $field['type'] ) {
			echo '<textarea id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" rows="4" class="widefat">' . esc_textarea( $cur ) . '</textarea>';
		} elseif ( 'select' === $field['type'] ) {
			echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" class="widefat">';
			echo '<option value="">—</option>';
			foreach ( $opts[ $key ] ?? array() as $o ) {
				echo '<option value="' . esc_attr( $o ) . '"' . selected( $cur, $o, false ) . '>' . esc_html( $o ) . '</option>';
			}
			echo '</select>';
		} else {
			$extra = 'email' === $field['type'] ? ' type="email"' : ( 'date' === $field['type'] ? ' type="date"' : ( in_array( $key, array( 'pbr_bedrooms', 'pbr_bathrooms', 'pbr_sqft' ), true ) ? ' inputmode="numeric"' : '' ) );
			echo '<input' . $extra . ' id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $cur ) . '" class="widefat">';
		}
		echo '</div>';
	}
}

function pbr_save_lead_meta( $post_id ) {
	if ( ! isset( $_POST['pbr_lead_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pbr_lead_nonce'] ) ), 'pbr_lead_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$san_map = array(
		'pbr_address'         => 'sanitize_text_field',
		'pbr_name'            => 'sanitize_text_field',
		'pbr_email'           => 'sanitize_email',
		'pbr_phone'           => 'sanitize_text_field',
		'pbr_property_type'   => 'sanitize_text_field',
		'pbr_bedrooms'        => 'sanitize_text_field',
		'pbr_bathrooms'       => 'sanitize_text_field',
		'pbr_sqft'            => 'sanitize_text_field',
		'pbr_timeframe'       => 'sanitize_text_field',
		'pbr_comments'        => 'wp_kses_post',
		'pbr_status'          => 'sanitize_text_field',
		'pbr_notes'           => 'wp_kses_post',
		'pbr_estimated_value' => 'sanitize_text_field',
		'pbr_cma_sent_date'   => 'sanitize_text_field',
	);
	foreach ( $san_map as $key => $san ) {
		$val = isset( $_POST[ $key ] ) ? call_user_func( $san, wp_unslash( $_POST[ $key ] ) ) : '';
		if ( '' === $val ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $val );
		}
	}
}
add_action( 'save_post_lead', 'pbr_save_lead_meta' );

/* --------------------------------------------------------------------------
 * Market report meta (source + date — so figures are never invented)
 * ------------------------------------------------------------------------ */
function pbr_report_meta_boxes( $post ) {
	if ( 'market_report' !== $post->post_type ) {
		return;
	}
	add_meta_box( 'pbr_report_source', __( 'Report Source & Date', 'palmbeach' ), 'pbr_render_report_meta', 'market_report', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'pbr_report_meta_boxes' );

function pbr_render_report_meta( $post ) {
	wp_nonce_field( 'pbr_report_save', 'pbr_report_nonce' );
	$src  = get_post_meta( $post->ID, 'pbr_report_source', true );
	$date = get_post_meta( $post->ID, 'pbr_report_date', true );
	echo '<div class="form-field"><label for="pbr_report_source"><strong>' . esc_html__( 'Data source', 'palmbeach' ) . '</strong></label><br>';
	echo '<input type="text" id="pbr_report_source" name="pbr_report_source" value="' . esc_attr( $src ) . '" class="widefat" placeholder="e.g. Palm Beach County Association of Realtors — Q3 2026">';
	echo '<p class="description">' . esc_html__( 'Cite the verified source of the figures in this report. Do not invent statistics.', 'palmbeach' ) . '</p></div>';
	echo '<div class="form-field"><label for="pbr_report_date"><strong>' . esc_html__( 'Report date / period', 'palmbeach' ) . '</strong></label><br>';
	echo '<input type="text" id="pbr_report_date" name="pbr_report_date" value="' . esc_attr( $date ) . '" class="widefat" placeholder="e.g. July – September 2026">';
	echo '</div>';
}
function pbr_save_report_meta( $post_id ) {
	if ( ! isset( $_POST['pbr_report_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pbr_report_nonce'] ) ), 'pbr_report_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$src  = isset( $_POST['pbr_report_source'] ) ? sanitize_text_field( wp_unslash( $_POST['pbr_report_source'] ) ) : '';
	$date = isset( $_POST['pbr_report_date'] ) ? sanitize_text_field( wp_unslash( $_POST['pbr_report_date'] ) ) : '';
	update_post_meta( $post_id, 'pbr_report_source', $src );
	update_post_meta( $post_id, 'pbr_report_date', $date );
}
add_action( 'save_post_market_report', 'pbr_save_report_meta' );

/* --------------------------------------------------------------------------
 * Neighborhood meta (area + short blurb — local SEO fields)
 * ------------------------------------------------------------------------ */
function pbr_neighborhood_meta_boxes( $post ) {
	if ( 'neighborhood' !== $post->post_type ) {
		return;
	}
	add_meta_box( 'pbr_neighborhood_details', __( 'Neighborhood Details', 'palmbeach' ), 'pbr_render_neighborhood_meta', 'neighborhood', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'pbr_neighborhood_meta_boxes' );

function pbr_render_neighborhood_meta( $post ) {
	wp_nonce_field( 'pbr_neighborhood_save', 'pbr_neighborhood_nonce' );
	$area  = get_post_meta( $post->ID, 'pbr_neighborhood_area', true );
	$blurb = get_post_meta( $post->ID, 'pbr_neighborhood_blurb', true );
	echo '<div class="form-field"><label for="pbr_neighborhood_area"><strong>' . esc_html__( 'Area / sub-region', 'palmbeach' ) . '</strong></label><br>';
	echo '<input type="text" id="pbr_neighborhood_area" name="pbr_neighborhood_area" value="' . esc_attr( $area ) . '" class="widefat" placeholder="e.g. West Palm Beach, Florida">';
	echo '<p class="description">' . esc_html__( 'The broader area this neighborhood is part of (shown in the directory).', 'palmbeach' ) . '</p></div>';
	echo '<div class="form-field"><label for="pbr_neighborhood_blurb"><strong>' . esc_html__( 'Short blurb', 'palmbeach' ) . '</strong></label><br>';
	echo '<textarea id="pbr_neighborhood_blurb" name="pbr_neighborhood_blurb" rows="4" class="widefat">' . esc_textarea( $blurb ) . '</textarea>';
	echo '<p class="description">' . esc_html__( 'One or two friendly sentences about this neighborhood. Shown in the directory card.', 'palmbeach' ) . '</p></div>';
}
function pbr_save_neighborhood_meta( $post_id ) {
	if ( ! isset( $_POST['pbr_neighborhood_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pbr_neighborhood_nonce'] ) ), 'pbr_neighborhood_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$area  = isset( $_POST['pbr_neighborhood_area'] ) ? sanitize_text_field( wp_unslash( $_POST['pbr_neighborhood_area'] ) ) : '';
	$blurb = isset( $_POST['pbr_neighborhood_blurb'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pbr_neighborhood_blurb'] ) ) : '';
	if ( '' === $area ) {
		delete_post_meta( $post_id, 'pbr_neighborhood_area' );
	} else {
		update_post_meta( $post_id, 'pbr_neighborhood_area', $area );
	}
	if ( '' === $blurb ) {
		delete_post_meta( $post_id, 'pbr_neighborhood_blurb' );
	} else {
		update_post_meta( $post_id, 'pbr_neighborhood_blurb', $blurb );
	}
}
add_action( 'save_post_neighborhood', 'pbr_save_neighborhood_meta' );

/* --------------------------------------------------------------------------
 * Neighborhood getters + directory query (used by templates)
 * ------------------------------------------------------------------------ */
function pbr_neighborhood_area( $id ) {
	return get_post_meta( $id, 'pbr_neighborhood_area', true );
}
function pbr_neighborhood_blurb( $id ) {
	return get_post_meta( $id, 'pbr_neighborhood_blurb', true );
}

/**
 * Published neighborhoods for the directory page.
 *
 * @return WP_Post[]
 */
function pbr_neighborhoods() {
	$q = new WP_Query( array(
		'post_type'      => 'neighborhood',
		'posts_per_page' => 100,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	return $q->posts;
}
