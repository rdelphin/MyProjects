<?php
/**
 * One-time setup script — run from inside the WordPress container:
 *   docker exec -w /var/www/html pbs-site php setup.php
 *
 * Creates the required pages, wires the front page, sets permalinks,
 * and seeds a few demo neighborhood / market report entries.
 * Safe to re-run (idempotent).
 */

define( 'WP_USE_THEMES', false );
require __DIR__ . '/wp-load.php';

echo "=== Pages ===\n";
$pages = array(
	'home'                => array( 'title' => 'Home', 'template' => '' ),
	'free-home-valuation' => array( 'title' => 'Free Home Valuation', 'template' => 'page-valuation.php' ),
	'selling-your-home'   => array( 'title' => 'Selling Your Home', 'template' => 'page-selling.php' ),
	'market-insights'     => array( 'title' => 'Palm Beach County Real Estate Market Insights', 'template' => 'page-market.php' ),
	'neighborhoods'       => array( 'title' => 'Neighborhood Information', 'template' => 'page-neighborhoods.php' ),
	'about'               => array( 'title' => 'About Me', 'template' => 'page-about.php' ),
	'contact'             => array( 'title' => 'Contact', 'template' => 'page-contact.php' ),
	'blog'                => array( 'title' => 'Latest Market Insights', 'template' => '' ),
);

$ids = array();
foreach ( $pages as $slug => $data ) {
	$existing = get_page_by_path( $slug );
	if ( $existing ) {
		$ids[ $slug ] = $existing->ID;
		if ( $data['template'] ) {
			update_post_meta( $existing->ID, '_wp_page_template', $data['template'] );
		}
		echo "  exists: {$slug} (ID {$existing->ID})\n";
		continue;
	}
	$id = wp_insert_post( array(
		'post_title'   => $data['title'],
		'post_name'    => $slug,
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => '',
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		if ( $data['template'] ) {
			update_post_meta( $id, '_wp_page_template', $data['template'] );
		}
		$ids[ $slug ] = $id;
		echo "  created: {$slug} (ID {$id})\n";
	} else {
		echo "  FAILED: {$slug}\n";
	}
}

echo "\n=== Front page wiring ===\n";
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', (int) ( $ids['home'] ?? 0 ) );
update_option( 'page_for_posts', (int) ( $ids['blog'] ?? 0 ) );
echo "  show_on_front=page, page_on_front=" . ( $ids['home'] ?? 0 ) . ", page_for_posts=" . ( $ids['blog'] ?? 0 ) . "\n";

echo "\n=== Permalinks ===\n";
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
echo "  permalinks: /%postname%/\n";

echo "\n=== Site identity ===\n";
update_option( 'blogname', 'Palm Beach Realty' );
update_option( 'blogdescription', 'Free personalized home valuations for Palm Beach County, Florida sellers' );
echo "  title + tagline set\n";

echo "\n=== Demo neighborhoods ===\n";
$demo_nb = array(
	array(
		'title' => 'Worth Ave, Lake Worth',
		'content' => 'A walkable lakefront neighborhood in Lake Worth known for its mix of historic cottages, mid-century homes, and newer construction along Worth Avenue. Homeowners here benefit from easy access to the Intracoastal, downtown restaurants, and one of the county’s most active resale markets.',
		'meta' => array(
			'pbr_neighborhood_beds'     => '3–4',
			'pbr_neighborhood_sqft'     => '1,800–2,800',
			'pbr_neighborhood_price_range' => 'Contact for a personalized valuation',
		),
	),
	array(
		'title' => 'Dell, Palm Beach Gardens',
		'content' => 'Dell is one of Palm Beach Gardens’ most established neighborhoods, bordered by the Royal Palm River and lined with mature oaks and palm-lined streets. It offers a quieter, family-oriented setting close to downtown Delray, making it a steady target for move-up buyers.',
		'meta' => array(
			'pbr_neighborhood_beds'     => '3–5',
			'pbr_neighborhood_sqft'     => '2,000–3,500',
			'pbr_neighborhood_price_range' => 'Contact for a personalized valuation',
		),
	),
	array(
		'title' => 'Palm Lake, West Palm Beach',
		'content' => 'Palm Lake is a quiet, leafy community on the west side of West Palm Beach, centered around a small lake with easy access to the Intracoastal. Its mix of older bungalows and updated family homes supports a consistent range of price points across the block.',
		'meta' => array(
			'pbr_neighborhood_beds'     => '3–4',
			'pbr_neighborhood_sqft'     => '1,600–2,600',
			'pbr_neighborhood_price_range' => 'Contact for a personalized valuation',
		),
	),
);
foreach ( $demo_nb as $nb ) {
	$existing = get_page_by_path( sanitize_title( $nb['title'] ) );
	if ( $existing ) {
		echo "  exists: {$nb['title']}\n";
		continue;
	}
	$id = wp_insert_post( array(
		'post_title'   => $nb['title'],
		'post_name'    => sanitize_title( $nb['title'] ),
		'post_status'  => 'publish',
		'post_type'    => 'neighborhood',
		'post_content' => $nb['content'],
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		foreach ( $nb['meta'] as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}
		echo "  created: {$nb['title']} (ID {$id})\n";
	} else {
		echo "  FAILED: {$nb['title']}\n";
	}
}

echo "\n=== Demo market report ===\n";
$report_slug = 'palm-beach-county-spring-2026-market-report';
$existing = get_page_by_path( $report_slug );
if ( $existing ) {
	echo "  exists: Spring 2026 Market Report\n";
} else {
	$id = wp_insert_post( array(
		'post_title'   => 'Palm Beach County Spring 2026 Market Report',
		'post_name'    => $report_slug,
		'post_status'  => 'publish',
		'post_type'    => 'market_report',
		'post_content' => 'A quarterly snapshot of Palm Beach County residential activity: inventory levels, typical days on market, and the price ranges we are seeing in active resale neighborhoods. Replace this demo text with your real report before going live.',
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, 'pbr_report_source', 'Local MLS research — replace with your source' );
		update_post_meta( $id, 'pbr_report_date', '2026-10-01' );
		echo "  created: Spring 2026 Market Report (ID {$id})\n";
	} else {
		echo "  FAILED: market report\n";
	}
}

echo "\nDone.\n";
