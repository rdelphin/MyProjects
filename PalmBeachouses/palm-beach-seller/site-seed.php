<?php
/**
 * Palm Beach Realty — local test environment seeder.
 *
 * Run inside the container (WP context):
 *   docker cp site-seed.php pb-site:/tmp/site-seed.php
 *   docker exec pb-site wp eval-file /tmp/site-seed.php
 *
 * Creates the required pages (with templates assigned), sets the static
 * front page, sets placeholder theme options, and flushes permalinks.
 * Safe to re-run: it updates existing pages instead of duplicating them.
 */

// --- 1. Activate the theme -------------------------------------------------
$active = wp_get_theme();
if ( 'palm-beach-realty' !== $active->get( 'Name' ) ) {
	wp_switch_theme( 'palm-beach-realty' );
	echo "Theme activated: palm-beach-realty\n";
} else {
	echo "Theme already active: palm-beach-realty\n";
}

// --- 2. Required pages ------------------------------------------------------
// slug => [ title, template, content ]
$pages = array(
	'home'               => array(
		'Home',
		'',
		'',
	),
	'free-home-valuation' => array(
		'Free Home Valuation',
		'page-free-valuation.php',
		"Find out what your home is worth in Palm Beach County — no obligation, no pressure. Submit the form below and I will personally review your property, research recent comparable sales, and prepare a personalized valuation for you.",
	),
	'selling-your-home'   => array(
		'Selling Your Home',
		'page-selling.php',
		"Selling your home is one of the biggest financial decisions you'll make. I guide Palm Beach County homeowners through every step — from pricing strategy and preparation to marketing, showings, negotiation, and closing.",
	),
	'market-insights'     => array(
		'Palm Beach County Real Estate Market Insights',
		'page-market-insights.php',
		"Stay informed about the Palm Beach County real estate market. I share market reports and neighborhood insights based on local research, so you can make confident decisions about when and how to sell.",
	),
	'neighborhoods'       => array(
		'Neighborhood Information',
		'page-neighborhoods.php',
		"From Palm Beach Gardens to Wellington, each Palm Beach County neighborhood has its own character and market. Explore the areas I serve, and get a personalized valuation for your specific neighborhood.",
	),
	'about'               => array(
		'About Me',
		'page-about.php',
		"I'm a Palm Beach County real estate agent who helps homeowners sell with confidence. I take the time to research your property personally and guide you through every step of the selling process.",
	),
	'contact'             => array(
		'Contact',
		'page-contact.php',
		"Have a question about selling your home? Reach out — I'd be happy to help. You can also request your free home valuation from the contact form.",
	),
	'privacy-policy'      => array(
		'Privacy Policy',
		'page-privacy.php',
		"When you submit a home valuation request, I collect your name, contact information, and property details solely to prepare your personalized valuation. Your information is never sold, shared, or displayed publicly. You may request deletion of your information at any time by contacting me.",
	),
);

foreach ( $pages as $slug => $def ) {
	list( $title, $template, $content ) = $def;

	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		wp_update_post( array(
			'ID'     => $existing->ID,
			'title'  => $title,
			'content'=> $content ? $content : $existing->post_content,
		) );
		$page_id = $existing->ID;
		echo "Page updated: {$slug} (ID {$page_id})\n";
	} else {
		$page_id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		) );
		if ( is_wp_error( $page_id ) ) {
			echo "FAILED creating page {$slug}: {$page_id->get_error_message()}\n";
			continue;
		}
		echo "Page created: {$slug} (ID {$page_id})\n";
	}

	if ( $template ) {
		update_post_meta( $page_id, '_wp_page_template', $template );
	}
}

// --- 3. Static front page ---------------------------------------------------
$home = get_page_by_path( 'home', OBJECT, 'page' );
if ( $home ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home->ID );
	update_option( 'page_for_posts', 0 );
	echo "Front page set to / (ID {$home->ID})\n";
}

// --- 4. Placeholder theme options (replace in Settings → Palm Beach Realty) --
$opts = array(
	'pbr_agent_name'    => 'Your Agent Name',
	'pbr_agent_title'   => 'Realtor®',
	'pbr_agent_phone'   => '(561) 555-0100',
	'pbr_agent_email'   => 'agent@example.com',
	'pbr_agent_license' => 'Florida Real Estate License #RK0000000',
	'pbr_agent_bio'     => "I'm a Palm Beach County real estate agent who helps homeowners sell with confidence. I personally research every property I work with and prepare a detailed, personalized valuation for each homeowner.",
	'pbr_notify_email'  => 'agent@example.com',
	'pbr_hero_heading'  => '',
	'pbr_hero_sub'      => '',
);
foreach ( $opts as $key => $val ) {
	$existing = get_option( $key );
	if ( '' === $existing || false === $existing ) {
		update_option( $key, $val );
	}
}
echo "Theme options: placeholders set where empty\n";

// --- 5. Sample neighborhood entries (real areas, general copy only) ---------
$sample_hoods = array(
	array( 'Palm Beach Gardens', 'Palm Beach Gardens is one of the area\'s largest communities, known for its master-planned neighborhoods, parks, and strong family appeal. Homes here range from single-family residences to luxury estates.' ),
	array( 'Wellington', 'Wellington blends small-town feel with easy access to the Turnpike and the I-95 corridor. The community is known for its equestrian heritage, downtown square, and well-regarded schools.' ),
	array( 'Boynton Beach', 'Boynton Beach offers a mix of coastal living and suburban comfort, with easy access to the Intracoastal, the beach, and downtown dining.' ),
	array( 'Tequesta', 'Tequesta is a waterfront community along the Intracoastal Waterway, popular for its canals, golf courses, and proximity to Jupiter.' ),
	array( 'Greenacres', 'Greenacres is a quiet, established community of Palm Beach Gardens with tree-lined streets, parks, and a strong sense of neighborhood.' ),
	array( 'Loxahatchee', 'Loxahatchee, near the Loxahatchee National Wildlife Refuge, offers a blend of suburban and rural living with easy access to the Turnpike.' ),
);
foreach ( $sample_hoods as $hood ) {
	list( $title, $desc ) = $hood;
	$existing = get_posts( array(
		'post_type' => 'neighborhood',
		'name'      => sanitize_title( $title ),
		'number'    => 1,
	) );
	if ( ! $existing ) {
		$id = wp_insert_post( array(
			'post_type'  => 'neighborhood',
			'post_status'=> 'publish',
			'post_title' => $title,
			'post_name'  => sanitize_title( $title ),
			'post_content' => $desc,
		) );
		if ( ! is_wp_error( $id ) ) {
			echo "Neighborhood created: {$title} (ID {$id})\n";
		}
	}
}

// --- 6. One placeholder market report entry (no invented statistics) --------
$report_existing = get_posts( array(
	'post_type' => 'market_report',
	'name'     => 'palm-beach-county-market-snapshot',
	'number'   => 1,
) );
if ( ! $report_existing ) {
	$rid = wp_insert_post( array(
		'post_type'   => 'market_report',
		'post_status' => 'publish',
		'post_title'  => 'Palm Beach County Market Snapshot',
		'post_name'   => 'palm-beach-county-market-snapshot',
		'post_content'=> "I publish regular market updates for Palm Beach County based on my own research. Contact me for the latest report covering your specific neighborhood — including recent comparable sales and pricing guidance.",
	) );
	if ( ! is_wp_error( $rid ) ) {
		update_post_meta( $rid, 'pbr_report_source', 'Agent research' );
		echo "Sample market report created (ID {$rid}) — replace with real data before launch\n";
	}
}

// --- 7. Permalinks + flush ---------------------------------------------------
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
echo "Permalinks set to /%postname%/ and rewrites flushed\n";

echo "\nSeed complete.\n";
