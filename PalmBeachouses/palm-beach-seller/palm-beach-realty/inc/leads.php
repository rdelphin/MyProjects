<?php
/**
 * Palm Beach Realty — private lead-management dashboard.
 *
 * Admin pages under Tools → Leads:
 *   - pbr-leads        list + search + filter + CSV export
 *   - pbr-lead-edit    single lead: details, notes, estimated value,
 *                      CMA PDF upload, follow-up log, status
 *
 * All lead data is private (CPT is non-public, pages require manage_options).
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* --------------------------------------------------------------------------
 * Lead statuses
 * ------------------------------------------------------------------------ */
function pbr_lead_statuses() {
	return array(
		'new'                => __( 'New', 'palmbeach' ),
		'reviewing'          => __( 'Reviewing', 'palmbeach' ),
		'cma_in_progress'    => __( 'CMA in Progress', 'palmbeach' ),
		'cma_sent'           => __( 'CMA Sent', 'palmbeach' ),
		'follow_up'          => __( 'Follow-Up', 'palmbeach' ),
		'appointment'        => __( 'Appointment Scheduled', 'palmbeach' ),
		'listing_signed'     => __( 'Listing Signed', 'palmbeach' ),
		'closed'             => __( 'Closed', 'palmbeach' ),
	);
}

function pbr_status_label( $key ) {
	$statuses = pbr_lead_statuses();
	return isset( $statuses[ $key ] ) ? $statuses[ $key ] : __( 'New', 'palmbeach' );
}

/**
 * Count leads per status via a single grouped query.
 *
 * wp_count_posts() only reports core post_status buckets, and leads carry
 * their workflow state in the pbr_status meta — so we aggregate directly.
 *
 * @return array<int, int> status key => count
 */
function pbr_count_leads_by_status() {
	global $wpdb;

	$counts = array();
	$rows   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT pm.meta_value AS status, COUNT(*) AS total
			   FROM {$wpdb->postmeta} pm
			   INNER JOIN {$wpdb->posts} p
			       ON p.ID = pm.post_id
			  WHERE pm.meta_key = %s
			    AND p.post_type = 'lead'
			  GROUP BY pm.meta_value",
			'pbr_status'
		)
	);

	foreach ( (array) $rows as $row ) {
		$counts[ $row->status ] = (int) $row->total;
	}

	return $counts;
}

/* --------------------------------------------------------------------------
 * Admin menu
 * ------------------------------------------------------------------------ */
function pbr_admin_menu() {
	add_menu_page(
		__( 'Leads', 'palmbeach' ),
		__( 'Leads', 'palmbeach' ),
		'manage_options',
		'pbr-leads',
		'pbr_render_leads_page',
		'dashicons-megaphone',
		20
	);
}
add_action( 'admin_menu', 'pbr_admin_menu' );

/* --------------------------------------------------------------------------
 * Permissions
 * ------------------------------------------------------------------------ */
function pbr_user_can_manage_leads() {
	return current_user_can( 'manage_options' );
}

/* --------------------------------------------------------------------------
 * Page routing
 * ------------------------------------------------------------------------ */
/**
 * Single entry point for the Leads admin page.
 *
 * Routes to the edit form when `action=edit` is present, otherwise renders
 * the list. This is the only place the page HTML is output, so the list can
 * never render twice.
 */
function pbr_render_leads_page() {
	if ( ! pbr_user_can_manage_leads() ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'palmbeach' ) );
	}

	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

	if ( 'edit' === $action ) {
		pbr_render_lead_edit();
		return;
	}

	pbr_render_leads_list();
}

/* --------------------------------------------------------------------------
 * List view
 * ------------------------------------------------------------------------ */
function pbr_render_leads_list() {
	if ( ! pbr_user_can_manage_leads() ) {
		wp_die( esc_html__( 'You do not have permission to view leads.', 'palmbeach' ) );
	}

	// Handle actions first.
	pbr_handle_list_actions();

	// Search / filter.
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore
	$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore

	$args = array(
		'post_type'      => 'lead',
		'post_status'    => 'any',
		'posts_per_page' => 30,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( $status && array_key_exists( $status, pbr_lead_statuses() ) ) {
		$args['meta_query'] = array(
			array(
				'key'   => 'pbr_status',
				'value' => $status,
			),
		);
	}
	if ( $search ) {
		$args['s'] = $search;
	}
	$leads = get_posts( $args );

	// Totals per status (for the summary chips) — one grouped query.
	$counts = pbr_count_leads_by_status();
	$totals = array();
	foreach ( array_keys( pbr_lead_statuses() ) as $s ) {
		$totals[ $s ] = isset( $counts[ $s ] ) ? $counts[ $s ] : 0;
	}
	$new_total = $totals['new'] ?? 0;
	?>
	<div class="wrap pbr-wrap">
		<h1><?php esc_html_e( 'Homeowner Valuation Leads', 'palmbeach' ); ?></h1>

		<?php if ( $new_total > 0 ) : ?>
			<div class="notice notice-info">
				<p>
					<strong><?php echo esc_html( $new_total ); ?></strong>
					<?php
					echo esc_html(
						1 === $new_total
							? __( 'new lead is waiting for review.', 'palmbeach' )
							: __( 'new leads are waiting for review.', 'palmbeach' )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<div class="pbr-summary">
			<?php foreach ( pbr_lead_statuses() as $key => $label ) : ?>
				<a class="pbr-chip <?php echo $status === $key ? 'is-active' : ''; ?>"
				   href="<?php echo esc_url( add_query_arg( 'status', $key, admin_url( 'admin.php?page=pbr-leads' ) ) ); ?>">
					<span class="pbr-chip__label"><?php echo esc_html( $label ); ?></span>
					<span class="pbr-chip__count"><?php echo esc_html( $totals[ $key ] ); ?></span>
				</a>
			<?php endforeach; ?>
			<a class="pbr-chip <?php echo '' === $status ? 'is-active' : ''; ?>"
			   href="<?php echo esc_url( admin_url( 'admin.php?page=pbr-leads' ) ); ?>">
				<span class="pbr-chip__label"><?php esc_html_e( 'All', 'palmbeach' ); ?></span>
				<span class="pbr-chip__count"><?php echo esc_html( array_sum( $totals ) ); ?></span>
			</a>
		</div>

		<form method="get" class="pbr-toolbar">
			<input type="hidden" name="page" value="pbr-leads">
			<?php if ( $status ) : ?><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>"><?php endif; ?>
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by name, address, email, phone…', 'palmbeach' ); ?>">
			<button class="button button-primary" type="submit"><?php esc_html_e( 'Search', 'palmbeach' ); ?></button>
			<span class="pbr-toolbar__spacer"></span>
			<a class="button" href="<?php echo esc_url( pbr_csv_export_url() ); ?>">
				<?php esc_html_e( 'Export CSV (leads)', 'palmbeach' ); ?>
			</a>
			<a class="button button-primary" href="<?php echo esc_url( pbr_new_lead_url() ); ?>">
				<span aria-hidden="true">+</span> <?php esc_html_e( 'New Lead', 'palmbeach' ); ?>
			</a>
			</form>

		<?php if ( ! $leads ) : ?>
			<p class="pbr-empty"><?php esc_html_e( 'No leads found. New valuation requests will appear here.', 'palmbeach' ); ?></p>
		<?php else : ?>
			<table class="widefat striped pbr-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Homeowner', 'palmbeach' ); ?></th>
						<th><?php esc_html_e( 'Property', 'palmbeach' ); ?></th>
						<th><?php esc_html_e( 'Contact', 'palmbeach' ); ?></th>
						<th><?php esc_html_e( 'Status', 'palmbeach' ); ?></th>
						<th><?php esc_html_e( 'Est. Value', 'palmbeach' ); ?></th>
						<th><?php esc_html_e( 'CMA', 'palmbeach' ); ?></th>
						<th><?php esc_html_e( 'Follow-Up', 'palmbeach' ); ?></th>
						<th><?php esc_html_e( 'Submitted', 'palmbeach' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $leads as $lead ) : ?>
					<?php
					$name   = get_post_meta( $lead->ID, 'pbr_name', true );
					$addr   = get_post_meta( $lead->ID, 'pbr_address', true );
					$email  = get_post_meta( $lead->ID, 'pbr_email', true );
					$phone  = get_post_meta( $lead->ID, 'pbr_phone', true );
					$status = get_post_meta( $lead->ID, 'pbr_status', true ) ?: 'new';
					$est    = get_post_meta( $lead->ID, 'pbr_estimated_value', true );
					$cma    = pbr_get_cma_url( $lead->ID );
					$followup = get_post_meta( $lead->ID, 'pbr_next_followup', true );
					$submitted = get_post_meta( $lead->ID, 'pbr_submitted_at', true ) ?: $lead->post_date;
					?>
					<tr>
						<td><strong><?php echo esc_html( $name ); ?></strong></td>
						<td><?php echo esc_html( $addr ); ?></td>
						<td>
							<a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a><br>
							<span class="pbr-muted"><?php echo esc_html( $phone ); ?></span>
						</td>
						<td><span class="pbr-status pbr-status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( pbr_status_label( $status ) ); ?></span></td>
						<td><?php echo $est ? esc_html( '$' . $est ) : '<span class="pbr-muted">—</span>'; ?></td>
						<td>
							<?php if ( $cma ) : ?>
								<a class="button button-small" href="<?php echo esc_url( $cma ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View CMA', 'palmbeach' ); ?></a>
							<?php else : ?>
								<span class="pbr-muted">—</span>
							<?php endif; ?>
						</td>
						<td class="pbr-muted"><?php echo $followup ? esc_html( $followup ) : '—'; ?></td>
						<td class="pbr-muted"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $submitted ) ); ?></td>
						<td><a class="button button-primary button-small" href="<?php echo esc_url( pbr_lead_edit_url( $lead->ID ) ); ?>"><?php esc_html_e( 'Open Lead', 'palmbeach' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

function pbr_count_posts_by_status( $status ) {
	$q = new WP_Query(
		array(
			'post_type'      => 'lead',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => 'pbr_status',
					'value' => $status,
				),
			),
		)
	);
	return (int) $q->found_posts;
}

function pbr_lead_edit_url( $lead_id ) {
	return admin_url( 'admin.php?page=pbr-leads&action=edit&lead=' . $lead_id );
}

function pbr_csv_export_url() {
	return wp_nonce_url( admin_url( 'admin.php?page=pbr-leads&action=export-csv' ), 'pbr_export_csv' );
}

function pbr_new_lead_url() {
	// Leads are created through the front-end valuation form.
	return pbr_valuation_url();
}

/* --------------------------------------------------------------------------
 * List actions (export)
 * ------------------------------------------------------------------------ */
function pbr_handle_list_actions() {
	if ( ! isset( $_GET['action'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_GET['action'] ) ); // phpcs:ignore

	if ( 'export-csv' === $action ) {
		check_admin_referer( 'pbr_export_csv' );
		if ( ! pbr_user_can_manage_leads() ) {
			wp_die( esc_html__( 'Permission denied.', 'palmbeach' ) );
		}
		pbr_export_csv();
		exit;
	}
}

/* --------------------------------------------------------------------------
 * CSV export
 * ------------------------------------------------------------------------ */
function pbr_export_csv() {
	$leads = get_posts(
		array(
			'post_type'      => 'lead',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$filename = 'palm-beach-leads-' . gmdate( 'Y-m-d' ) . '.csv';
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=' . $filename );

	$out = fopen( 'php://output', 'w' );
	fputcsv(
		$out,
		array(
			'Submitted', 'Name', 'Email', 'Phone', 'Address', 'Property Type',
			'Bedrooms', 'Bathrooms', 'Sq Ft', 'Timeframe', 'Status',
			'Estimated Value', 'CMA Sent Date', 'Next Follow-Up', 'Comments',
		)
	);
	foreach ( $leads as $lead ) {
		$m = function ( $k ) use ( $lead ) { return get_post_meta( $lead->ID, $k, true ); };
		fputcsv(
			$out,
			array(
				$m( 'pbr_submitted_at' ),
				$m( 'pbr_name' ),
				$m( 'pbr_email' ),
				$m( 'pbr_phone' ),
				$m( 'pbr_address' ),
				$m( 'pbr_property_type' ),
				$m( 'pbr_bedrooms' ),
				$m( 'pbr_bathrooms' ),
				$m( 'pbr_sqft' ),
				$m( 'pbr_timeframe' ),
				pbr_status_label( $m( 'pbr_status' ) ?: 'new' ),
				$m( 'pbr_estimated_value' ),
				$m( 'pbr_cma_sent_date' ),
				$m( 'pbr_next_followup' ),
				$m( 'pbr_comments' ),
			)
		);
	}
	fclose( $out );
}

/* --------------------------------------------------------------------------
 * CMA helpers
 * ------------------------------------------------------------------------ */
function pbr_get_cma_url( $lead_id ) {
	$attach_id = (int) get_post_meta( $lead_id, 'pbr_cma_id', true );
	if ( ! $attach_id ) {
		return '';
	}
	$url = wp_get_attachment_url( $attach_id );
	return $url ? $url : '';
}

function pbr_handle_cma_upload( $lead_id ) {
	if ( empty( $_FILES['pbr_cma'] ) || ! isset( $_FILES['pbr_cma']['name'] ) ) {
		return null;
	}
	$file = $_FILES['pbr_cma']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	// Verify it's a PDF.
	$check = wp_check_filetype( $file['name'] );
	if ( 'application/pdf' !== $check['type'] ) {
		return new WP_Error( 'type', __( 'Only PDF files are accepted for CMA reports.', 'palmbeach' ) );
	}

	$uploaded = wp_handle_upload( $file, array( 'test_form' => false ) );
	if ( isset( $uploaded['error'] ) ) {
		return new WP_Error( 'upload', $uploaded['error'] );
	}

	$attach = array(
		'post_title'   => sanitize_file_name( $file['name'] ),
		'post_content' => '',
		'post_type'    => 'attachment',
		'post_mime_type' => $check['type'],
	);
	$attach_id = wp_insert_attachment( $attach, $uploaded['file'], $lead_id );
	if ( ! $attach_id || is_wp_error( $attach_id ) ) {
		return new WP_Error( 'insert', __( 'Could not save the CMA file.', 'palmbeach' ) );
	}
	wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $uploaded['file'] ) );

	// Replace any previous CMA.
	$old = (int) get_post_meta( $lead_id, 'pbr_cma_id', true );
	if ( $old ) {
		wp_delete_attachment( $old, true );
	}
	update_post_meta( $lead_id, 'pbr_cma_id', $attach_id );
	update_post_meta( $lead_id, 'pbr_cma_name', $file['name'] );
	update_post_meta( $lead_id, 'pbr_cma_uploaded_at', current_time( 'mysql' ) );

	return $attach_id;
}

/* --------------------------------------------------------------------------
 * Follow-up log helpers
 * ------------------------------------------------------------------------ */
function pbr_get_followups( $lead_id ) {
	$items = get_post_meta( $lead_id, 'pbr_followups' );
	return is_array( $items ) ? $items : array();
}

function pbr_add_followup( $lead_id, $text, $type = 'note' ) {
	$items  = pbr_get_followups( $lead_id );
	$items[] = array(
		'date' => current_time( 'mysql' ),
		'type' => $type,
		'text' => sanitize_textarea_field( $text ),
	);
	delete_post_meta( $lead_id, 'pbr_followups' );
	add_post_meta( $lead_id, 'pbr_followups', $items );
}

/* --------------------------------------------------------------------------
 * Edit view
 * ------------------------------------------------------------------------ */
function pbr_render_lead_edit() {
	if ( ! pbr_user_can_manage_leads() ) {
		wp_die( esc_html__( 'You do not have permission to view leads.', 'palmbeach' ) );
	}
	$lead_id = isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0; // phpcs:ignore
	$lead    = get_post( $lead_id );
	if ( ! $lead || 'lead' !== $lead->post_type ) {
		wp_die( esc_html__( 'Lead not found.', 'palmbeach' ) );
	}

	$flash = pbr_handle_edit_actions( $lead_id );

	$m  = function ( $k ) use ( $lead_id ) { return get_post_meta( $lead_id, $k, true ); };
	$m2 = function ( $k ) use ( $lead_id, $m ) { return $m( $k ) ? $m( $k ) : '—'; };

	$statuses    = pbr_lead_statuses();
	$current     = $m( 'pbr_status' ) ?: 'new';
	$cma_url     = pbr_get_cma_url( $lead_id );
	$cma_name    = $m( 'pbr_cma_name' );
	$followups   = pbr_get_followups( $lead_id );
	?>
	<div class="wrap pbr-wrap">
		<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=pbr-leads' ) ); ?>">&larr; <?php esc_html_e( 'Back to all leads', 'palmbeach' ); ?></a></p>

		<h1><?php echo esc_html( $lead->post_title ); ?></h1>

		<?php if ( $flash ) : ?>
			<div class="notice <?php echo 'error' === $flash['type'] ? 'notice-error' : 'notice-success'; ?> is-dismissible">
				<p><?php echo esc_html( $flash['msg'] ); ?></p>
			</div>
		<?php endif; ?>

		<div class="pbr-grid">
			<div class="pbr-col">
				<div class="card">
					<h2><?php esc_html_e( 'Homeowner & Property', 'palmbeach' ); ?></h2>
					<dl class="pbr-dl">
						<dt><?php esc_html_e( 'Name', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_name' ) ); ?></dd>
						<dt><?php esc_html_e( 'Email', 'palmbeach' ); ?></dt><dd><a href="mailto:<?php echo esc_attr( $m( 'pbr_email' ) ); ?>"><?php echo esc_html( $m2( 'pbr_email' ) ); ?></a></dd>
						<dt><?php esc_html_e( 'Phone', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_phone' ) ); ?></dd>
						<dt><?php esc_html_e( 'Address', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_address' ) ); ?></dd>
						<dt><?php esc_html_e( 'Property type', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_property_type' ) ); ?></dd>
						<dt><?php esc_html_e( 'Bed / Bath', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_bedrooms' ) ); ?> / <?php echo esc_html( $m2( 'pbr_bathrooms' ) ); ?></dd>
						<dt><?php esc_html_e( 'Approx. sq ft', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_sqft' ) ); ?></dd>
						<dt><?php esc_html_e( 'Timeframe', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_timeframe' ) ); ?></dd>
						<dt><?php esc_html_e( 'Comments', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_comments' ) ); ?></dd>
						<dt><?php esc_html_e( 'Submitted', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_submitted_at' ) ); ?></dd>
						<dt><?php esc_html_e( 'Valuation Sent', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_cma_sent_date' ) ); ?></dd>
						<dt><?php esc_html_e( 'Next Follow-Up', 'palmbeach' ); ?></dt><dd><?php echo esc_html( $m2( 'pbr_next_followup' ) ); ?></dd>
						</dl>
				</div>

				<div class="card">
					<h2><?php esc_html_e( 'CMA Report (PDF)', 'palmbeach' ); ?></h2>
					<?php if ( $cma_url ) : ?>
						<p>
							<strong><?php echo esc_html( $cma_name ); ?></strong><br>
							<a class="button button-primary" href="<?php echo esc_url( $cma_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open CMA PDF', 'palmbeach' ); ?></a>
						</p>
					<?php else : ?>
						<p class="pbr-muted"><?php esc_html_e( 'No CMA uploaded yet. Prepare your Comparative Market Analysis and attach the finished PDF below.', 'palmbeach' ); ?></p>
					<?php endif; ?>
					<form method="post" enctype="multipart/form-data">
						<?php wp_nonce_field( 'pbr_cma_upload_' . $lead_id, 'pbr_cma_nonce' ); ?>
						<input type="hidden" name="pbr_action" value="upload_cma">
						<input type="hidden" name="lead" value="<?php echo esc_attr( $lead_id ); ?>">
						<input type="file" name="pbr_cma" accept="application/pdf,.pdf" required>
						<p class="description"><?php esc_html_e( 'PDF only. Uploading a new file replaces the previous CMA.', 'palmbeach' ); ?></p>
						<button class="button button-primary" type="submit"><?php esc_html_e( 'Upload CMA PDF', 'palmbeach' ); ?></button>
					</form>
				</div>
			</div>

			<div class="pbr-col">
				<div class="card">
					<h2><?php esc_html_e( 'Manage Lead', 'palmbeach' ); ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'pbr_lead_update_' . $lead_id, 'pbr_update_nonce' ); ?>
						<input type="hidden" name="pbr_action" value="update_lead">
						<input type="hidden" name="lead" value="<?php echo esc_attr( $lead_id ); ?>">

						<p>
							<label><strong><?php esc_html_e( 'Status', 'palmbeach' ); ?></strong><br>
								<select name="pbr_status">
									<?php foreach ( $statuses as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						</p>

						<p>
							<label><strong><?php esc_html_e( 'Preliminary Estimated Value / Price Range', 'palmbeach' ); ?></strong><br>
								<input type="text" name="pbr_estimated_value" value="<?php echo esc_attr( $m( 'pbr_estimated_value' ) ); ?>" placeholder="e.g. $425,000 – $465,000">
							</label>
						</p>

						<p>
							<label><strong><?php esc_html_e( 'Valuation Sent Date', 'palmbeach' ); ?></strong><br>
								<input type="date" name="pbr_cma_sent_date" value="<?php echo esc_attr( $m( 'pbr_cma_sent_date' ) ); ?>">
							</label>
							<span class="description"><?php esc_html_e( 'Record the date you personally sent the valuation to the homeowner.', 'palmbeach' ); ?></span>
						</p>

						<p>
							<label><strong><?php esc_html_e( 'Next Follow-Up Date', 'palmbeach' ); ?></strong><br>
								<input type="date" name="pbr_next_followup" value="<?php echo esc_attr( $m( 'pbr_next_followup' ) ); ?>">
							</label>
							<span class="description"><?php esc_html_e( 'Set the date you plan to follow up with this homeowner.', 'palmbeach' ); ?></span>
						</p>

						<p>
							<label><strong><?php esc_html_e( 'Private Notes', 'palmbeach' ); ?></strong><br>
								<textarea name="pbr_notes" rows="5"><?php echo esc_textarea( $m( 'pbr_notes' ) ); ?></textarea>
							</label>
						</p>

						<button class="button button-primary" type="submit"><?php esc_html_e( 'Save Lead', 'palmbeach' ); ?></button>
					</form>
				</div>

				<div class="card">
					<h2><?php esc_html_e( 'Follow-Ups & Appointments', 'palmbeach' ); ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'pbr_followup_' . $lead_id, 'pbr_followup_nonce' ); ?>
						<input type="hidden" name="pbr_action" value="add_followup">
						<input type="hidden" name="lead" value="<?php echo esc_attr( $lead_id ); ?>">
						<select name="pbr_fu_type">
							<option value="note"><?php esc_html_e( 'Note', 'palmbeach' ); ?></option>
							<option value="call"><?php esc_html_e( 'Phone call', 'palmbeach' ); ?></option>
							<option value="email"><?php esc_html_e( 'Email', 'palmbeach' ); ?></option>
							<option value="appointment"><?php esc_html_e( 'Appointment', 'palmbeach' ); ?></option>
							<option value="cmasent"><?php esc_html_e( 'CMA sent', 'palmbeach' ); ?></option>
						</select>
						<input type="text" name="pbr_fu_text" placeholder="<?php esc_attr_e( 'e.g. Called — discussed pricing, follow up Friday', 'palmbeach' ); ?>" required>
						<button class="button" type="submit"><?php esc_html_e( 'Add Entry', 'palmbeach' ); ?></button>
					</form>

					<ul class="pbr-followups">
						<?php if ( ! $followups ) : ?>
							<li class="pbr-muted"><?php esc_html_e( 'No follow-ups recorded yet.', 'palmbeach' ); ?></li>
						<?php else : ?>
							<?php
							$sorted = $followups;
							usort( $sorted, function ( $a, $b ) {
								return strtotime( $b['date'] ) - strtotime( $a['date'] );
							} );
							foreach ( $sorted as $fu ) :
								?>
								<li>
									<span class="pbr-fu-type pbr-fu-type--<?php echo esc_attr( $fu['type'] ); ?>"><?php echo esc_html( $fu['type'] ); ?></span>
									<span class="pbr-fu-date"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $fu['date'] ) ); ?></span>
									<span class="pbr-fu-text"><?php echo esc_html( $fu['text'] ); ?></span>
								</li>
							<?php endforeach; ?>
						<?php endif; ?>
					</ul>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/* --------------------------------------------------------------------------
 * Edit actions
 * ------------------------------------------------------------------------ */
function pbr_handle_edit_actions( $lead_id ) {
	$flash = null;

	if ( ! isset( $_POST['pbr_action'] ) ) {
		return $flash;
	}
	$action = sanitize_key( wp_unslash( $_POST['pbr_action'] ) ); // phpcs:ignore
	$lead_post = get_post( $lead_id );
	if ( ! $lead_post || 'lead' !== $lead_post->post_type || ! current_user_can( 'edit_post', $lead_id ) ) {
		return $flash;
	}

	if ( 'update_lead' === $action ) {
		check_admin_referer( 'pbr_lead_update_' . $lead_id, 'pbr_update_nonce' );
		$status = isset( $_POST['pbr_status'] ) ? sanitize_key( wp_unslash( $_POST['pbr_status'] ) ) : 'new'; // phpcs:ignore
		if ( ! array_key_exists( $status, pbr_lead_statuses() ) ) {
			$status = 'new';
		}
		update_post_meta( $lead_id, 'pbr_status', $status );
		update_post_meta( $lead_id, 'pbr_estimated_value', isset( $_POST['pbr_estimated_value'] ) ? sanitize_text_field( wp_unslash( $_POST['pbr_estimated_value'] ) ) : '' );
		update_post_meta( $lead_id, 'pbr_cma_sent_date', isset( $_POST['pbr_cma_sent_date'] ) ? sanitize_text_field( wp_unslash( $_POST['pbr_cma_sent_date'] ) ) : '' );
		update_post_meta( $lead_id, 'pbr_next_followup', isset( $_POST['pbr_next_followup'] ) ? sanitize_text_field( wp_unslash( $_POST['pbr_next_followup'] ) ) : '' );
		update_post_meta( $lead_id, 'pbr_notes', isset( $_POST['pbr_notes'] ) ? wp_kses_post( wp_unslash( $_POST['pbr_notes'] ) ) : '' );
		$flash = array( 'type' => 'ok', 'msg' => __( 'Lead saved.', 'palmbeach' ) );
	}

	if ( 'upload_cma' === $action ) {
		check_admin_referer( 'pbr_cma_upload_' . $lead_id, 'pbr_cma_nonce' );
		$result = pbr_handle_cma_upload( $lead_id );
		if ( is_wp_error( $result ) ) {
			$flash = array( 'type' => 'error', 'msg' => $result->get_error_message() );
		} else {
			$flash = array( 'type' => 'ok', 'msg' => __( 'CMA PDF uploaded successfully.', 'palmbeach' ) );
		}
	}

	if ( 'add_followup' === $action ) {
		check_admin_referer( 'pbr_followup_' . $lead_id, 'pbr_followup_nonce' );
		$text = isset( $_POST['pbr_fu_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pbr_fu_text'] ) ) : '';
		$type = isset( $_POST['pbr_fu_type'] ) ? sanitize_key( wp_unslash( $_POST['pbr_fu_type'] ) ) : 'note'; // phpcs:ignore
		if ( '' !== $text ) {
			pbr_add_followup( $lead_id, $text, $type );
			$flash = array( 'type' => 'ok', 'msg' => __( 'Follow-up added.', 'palmbeach' ) );
		}
	}

	return $flash;
}


