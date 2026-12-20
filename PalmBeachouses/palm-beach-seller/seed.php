<?php
/**
 * One-time seeder: runs inside the site container via `php /var/www/html/wp-seed.php`.
 * Creates pages, sample CPT content, and sets the static front page.
 * Safe to re-run (idempotent by slug).
 */
define( 'WP_USE_THEMES', true );
require __DIR__ . '/wp-load.php';

function pbr_seed_page( $title, $slug, $template, $content ) {
	$existing = get_page_by_path( $slug );
	if ( $existing ) {
		$id = $existing->ID;
		wp_update_post( array( 'ID' => $id, 'post_content' => $content, 'post_status' => 'publish' ) );
	} else {
		$id = wp_insert_post( array(
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
			'post_type'    => 'page',
			'post_status'  => 'publish',
		) );
	}
	if ( $id && $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	return $id;
}

function pbr_seed_cpt( $post_type, $title, $slug, $content, $meta = array() ) {
	$existing = get_posts( array(
		'post_type' => $post_type,
		'name'      => $slug,
		'number'    => 1,
		'post_status' => 'any',
	) );
	if ( $existing ) {
		$id = $existing[0]->ID;
		wp_update_post( array( 'ID' => $id, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish' ) );
	} else {
		$id = wp_insert_post( array(
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
			'post_type'    => $post_type,
			'post_status'  => 'publish',
		) );
	}
	if ( $id ) {
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
	}
	return $id;
}

echo "=== Seeding pages ===\n";

$pages = array(
	'Free Home Valuation' => array(
		'slug'     => 'free-home-valuation',
		'template' => 'page-free-valuation.php',
		'content'  => "Request a free, personalized valuation of your Palm Beach County home. There is no cost and no obligation — I review your property personally and prepare a report based on comparable sales and current market data.\n\nUse the form on this page to get started. After you submit, you will receive an email confirmation, and I will follow up personally with your valuation.",
	),
	'Selling Your Home' => array(
		'slug'     => 'selling-your-home',
		'template' => 'page-selling.php',
		'content'  => "Selling a home in Palm Beach County is a process, and the right preparation makes all the difference. This page walks through how I work with sellers — from the initial valuation through pricing, marketing, and closing — and what to expect at each step.",
	),
	'Palm Beach County Real Estate Market Insights' => array(
		'slug'     => 'market-insights',
		'template' => 'page-market-insights.php',
		'content'  => "Stay informed about the Palm Beach County real estate market. I publish regular market reports covering price trends, days on market, and neighborhood-level activity so sellers can make confident, data-driven decisions.",
	),
	'Neighborhood Information' => array(
		'slug'     => 'neighborhoods',
		'template' => 'page-neighborhoods.php',
		'content'  => "Explore the Palm Beach County communities I serve. Each neighborhood page includes what makes the area appealing, typical home types, and how the local market is behaving.",
	),
	'About Me' => array(
		'slug'     => 'about',
		'template' => 'page-about.php',
		'content'  => "I am a Palm Beach County real estate agent focused on helping homeowners sell with confidence. My approach is personal: I review every property myself, prepare every valuation by hand, and stay in close contact with my clients from first conversation to closing day.",
	),
	'Contact' => array(
		'slug'     => 'contact',
		'template' => 'page-contact.php',
		'content'  => "Get in touch to start your free home valuation or to ask any questions about selling in Palm Beach County. I respond personally to every message.",
	),
	'Privacy Policy' => array(
		'slug'     => 'privacy-policy',
		'template' => 'page-privacy.php',
		'content'  => "This policy explains how your information is collected, used, and protected when you request a free home valuation. Your details and any valuation report are kept private and are never shared publicly or sold to third parties.",
	),
);

foreach ( $pages as $title => $cfg ) {
	$id = pbr_seed_page( $title, $cfg['slug'], $cfg['template'], $cfg['content'] );
	echo "  page: {$cfg['slug']} -> id {$id}\n";
}

echo "=== Seeding sample market reports ===\n";

$reports = array(
	array(
		'title' => 'Palm Beach County Market Report — Q3 2026',
		'slug'  => 'palm-beach-county-market-report-q3-2026',
		'content' => 'A summary of recent Palm Beach County market activity: price trends, days on market, and what the data suggests for sellers this quarter. (Sample report — replace with your own analysis.)',
		'meta'  => array( 'pbr_report_date' => '2026-09-30', 'pbr_report_source' => 'Agent research (Flexmls)' ),
	),
	array(
		'title' => 'Palm Beach County Market Report — Q2 2026',
		'slug'  => 'palm-beach-county-market-report-q2-2026',
		'content' => 'A summary of recent Palm Beach County market activity for the second quarter, covering pricing and inventory. (Sample report — replace with your own analysis.)',
		'meta'  => array( 'pbr_report_date' => '2026-06-30', 'pbr_report_source' => 'Agent research (Flexmls)' ),
	),
);
foreach ( $reports as $r ) {
	$id = pbr_seed_cpt( 'market_report', $r['title'], $r['slug'], $r['content'], $r['meta'] );
	echo "  market_report: {$r['slug']} -> id {$id}\n";
}

echo "=== Seeding sample neighborhoods ===\n";

$hoods = array(
	array(
		'title' => 'Worth Avenue, Palm Beach',
		'slug'  => 'worth-avenue-palm-beach',
		'content' => 'One of Palm Beach’s most sought-after neighborhoods, known for its quiet, tree-lined streets and classic architecture. (Sample neighborhood page — replace with your own.)',
	),
	array(
		'title' => 'Manalapan',
		'slug'  => 'manalapan',
		'content' => 'A Palm Beach County community popular for its mix of housing styles and family-friendly streets. (Sample neighborhood page — replace with your own.)',
	),
	array(
		'title' => 'Delray Beach',
		'slug'  => 'delray-beach',
		'content' => 'A vibrant coastal community on the west side of Palm Beach County, known for its walkable downtown and strong residential market. (Sample neighborhood page — replace with your own.)',
	),
);
foreach ( $hoods as $h ) {
	$id = pbr_seed_cpt( 'neighborhood', $h['title'], $h['slug'], $h['content'] );
	echo "  neighborhood: {$h['slug']} -> id {$id}\n";
}

echo "=== Home = front-page.php (hero); /free-home-valuation/ stays a normal page ===\n";
update_option( 'show_on_front', 'posts' );
update_option( 'page_on_front', 0 );
echo "  show_on_front=posts, page_on_front=0\n";

// Flush rewrites so CPT/permalink rules are fresh.
flush_rewrite_rules();

echo "=== Seeding complete ===\n";
echo "Pages: " . wp_count_posts( 'page' )->publish . "\n";
echo "Market reports: " . wp_count_posts( 'market_report' )->publish . "\n";
echo "Neighborhoods: " . wp_count_posts( 'neighborhood' )->publish . "\n";
