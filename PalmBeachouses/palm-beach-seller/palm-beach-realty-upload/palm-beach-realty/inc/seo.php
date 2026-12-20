<?php
/**
 * Palm Beach Realty — SEO: meta tags, structured data, Open Graph.
 *
 * Local SEO targets:
 *  - "What is my home worth in Palm Beach County?"
 *  - "Home valuation in Palm Beach County, Florida."
 *
 * No third-party SEO plugin required. Works with any that also exist.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* --------------------------------------------------------------------------
 * Meta tags in <head>
 * ------------------------------------------------------------------------ */
function pbr_head_meta() {
	// Title.
	$title = get_the_title();
	if ( is_front_page() ) {
		$title = pbr_site_name() . ' — ' . __( 'Free Home Valuation in Palm Beach County, FL', 'palmbeach' );
	} elseif ( is_page( 'free-home-valuation' ) ) {
		$title = __( 'Free Home Valuation', 'palmbeach' ) . ' — ' . pbr_site_name();
	} elseif ( is_page( 'selling-your-home' ) ) {
		$title = __( 'Selling Your Home in Palm Beach County', 'palmbeach' ) . ' — ' . pbr_site_name();
	} elseif ( is_page( 'about' ) ) {
		$title = __( 'About Me', 'palmbeach' ) . ' — ' . pbr_site_name();
	} elseif ( is_page( 'contact' ) ) {
		$title = __( 'Contact', 'palmbeach' ) . ' — ' . pbr_site_name();
	} elseif ( is_post_type_archive( 'market_report' ) ) {
		$title = __( 'Palm Beach County Real Estate Market Insights', 'palmbeach' ) . ' — ' . pbr_site_name();
	} elseif ( is_post_type_archive( 'neighborhood' ) ) {
		$title = __( 'Neighborhoods in Palm Beach County, FL', 'palmbeach' ) . ' — ' . pbr_site_name();
	} elseif ( is_single() || is_page() ) {
		$title = $title . ' — ' . pbr_site_name();
	} elseif ( is_404() ) {
		$title = __( 'Page Not Found', 'palmbeach' ) . ' — ' . pbr_site_name();
	}

	// Description.
	$desc = '';
	if ( is_front_page() || is_page( 'free-home-valuation' ) ) {
		$desc = __( 'Get a free, personalized home valuation in Palm Beach County, Florida. I will personally research comparable homes and prepare your CMA. No obligation.', 'palmbeach' );
	} elseif ( is_page( 'selling-your-home' ) ) {
		$desc = __( 'Learn how the home-selling process works in Palm Beach County. From pricing strategy to closing — a clear, honest guide.', 'palmbeach' );
	} elseif ( is_page( 'about' ) ) {
		$desc = sprintf(
			/* translators: %s: agent name */
			__( 'Meet %s, your local real estate agent in Palm Beach County, Florida.', 'palmbeach' ),
			pbr_agent_name()
		);
	} elseif ( is_page( 'contact' ) ) {
		$desc = __( 'Get in touch about selling your home in Palm Beach County. Request a free, personalized valuation.', 'palmbeach' );
	} elseif ( is_post_type_archive( 'market_report' ) ) {
		$desc = __( 'Local market insights for Palm Beach County, Florida. Sourced data on what homes are selling for and what it means for your property.', 'palmbeach' );
	} elseif ( is_post_type_archive( 'neighborhood' ) ) {
		$desc = __( 'Explore neighborhoods in Palm Beach County, Florida. Community guides for homeowners considering a sale.', 'palmbeach' );
	} elseif ( ( is_single() || is_page() ) && has_excerpt() ) {
		$desc = wp_trim_words( get_the_excerpt(), 22 );
	}

	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}

	// Canonical.
	if ( is_singular() ) {
		echo '<link rel="canonical" href="' . esc_url( get_permalink() ) . '">' . "\n";
	}

	// Open Graph.
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	echo '<meta property="og:type" content="website">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( is_singular() ? get_permalink() : home_url( add_query_arg( array(), $_SERVER['REQUEST_URI'] ?? '/' ) ) ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( pbr_site_name() ) . '">' . "\n";
	echo '<meta property="og:locale" content="en_US">' . "\n";

	// Twitter Card.
	echo '<meta name="twitter:card" content="summary">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'pbr_head_meta', 1 );

/* --------------------------------------------------------------------------
 * JSON-LD structured data
 * ------------------------------------------------------------------------ */
function pbr_jsonld() {
	$agent = pbr_agent_name();
	if ( ! $agent ) {
		return;
	}

	$schema = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Person',
		'name'     => $agent,
		'jobTitle' => pbr_agent_title(),
		'worksFor' => array(
			'@type' => 'RealEstateAgent',
			'name'  => pbr_site_name(),
		),
		'areaServed' => array(
			'@type' => 'AdministrativeArea',
			'name'  => 'Palm Beach County, Florida',
		),
		'url'      => home_url( '/' ),
	);

	if ( pbr_agent_phone() ) {
		$schema['telephone'] = pbr_agent_phone();
	}
	if ( pbr_agent_email() ) {
		$schema['email'] = pbr_agent_email();
	}
	if ( pbr_agent_license() ) {
		$schema['identifier'] = pbr_agent_license();
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_head', 'pbr_jsonld', 5 );
