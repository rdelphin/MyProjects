<?php
/**
 * Palm Beach Realty — theme bootstrap.
 *
 * A seller-lead-generation theme for Palm Beach County real-estate agents.
 * Loads all modules, registers assets, menus, and helper functions.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PBR_VERSION', '1.1.2' );
define( 'PBR_DIR', get_template_directory() );
define( 'PBR_URI', get_template_directory_uri() );

/* --------------------------------------------------------------------------
 * Module loading
 * ------------------------------------------------------------------------ */
require PBR_DIR . '/inc/cpts.php';
require PBR_DIR . '/inc/options.php';
require_once PBR_DIR . '/inc/valuation-form.php';
require_once PBR_DIR . '/inc/contact-form.php';
require_once PBR_DIR . '/inc/leads.php';
require PBR_DIR . '/inc/seo.php';
require_once PBR_DIR . '/inc/template-tags.php';

/* --------------------------------------------------------------------------
 * Mail transport (test environment)
 *
 * In a Docker/development stack a MailHog SMTP sink is reachable at the
 * `mailhog` hostname. When that host resolves we route wp_mail() through it
 * so outgoing mail is captured and inspectable. In a production install the
 * host does not resolve, so this is a no-op and the site uses its normal
 * transport (or a real SMTP plugin). No credentials are stored here.
 * ------------------------------------------------------------------------ */
function pbr_phpmailer_init( $phpmailer ) {
	$host = 'mailhog';
	if ( @fsockopen( $host, 1025, $errno, $errstr, 1 ) === false ) {
		return; // Not a Docker test env — leave the default transport untouched.
	}
	$phpmailer->isSMTP();
	$phpmailer->Host       = $host;
	$phpmailer->Port       = 1025;
	$phpmailer->SMTPSecure = '';      // Local sink — no TLS.
	$phpmailer->SMTPAuth   = false;   // MailHog requires no authentication.
	$phpmailer->SMTPDebug  = 0;
}
add_action( 'phpmailer_init', 'pbr_phpmailer_init' );

/* --------------------------------------------------------------------------
 * Setup
 * ------------------------------------------------------------------------ */
function pbr_setup() {
	load_theme_textdomain( 'palmbeach', PBR_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support( 'responsive-embeds' );

	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'palmbeach' ),
			'footer'  => __( 'Footer Menu', 'palmbeach' ),
		)
	);

	// Content width for embeds.
	$GLOBALS['content_width'] = 760;
}
add_action( 'after_setup_theme', 'pbr_setup' );

/* --------------------------------------------------------------------------
 * Assets
 * ------------------------------------------------------------------------ */
function pbr_scripts() {
	// Front-end assets only. This hook (wp_enqueue_scripts) never fires in
	// the WordPress admin, so the theme's global layout CSS/JS can never
	// collide with the admin UI.
	wp_enqueue_style( 'pbr-style', get_stylesheet_uri(), array(), PBR_VERSION );
	wp_enqueue_script(
		'pbr-main',
		PBR_URI . '/assets/js/main.js',
		array(),
		PBR_VERSION,
		true
	);
	wp_enqueue_script(
		'pbr-script',
		PBR_URI . '/assets/js/pbr.js',
		array( 'pbr-main' ),
		PBR_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'pbr_scripts' );

/* --------------------------------------------------------------------------
 * Admin assets
 *
 * The lead-dashboard styles/scripts MUST be hooked to admin_enqueue_scripts
 * (NOT wp_enqueue_scripts, which never fires in the admin area). They are
 * only loaded on our own admin pages so they can't affect the rest of the
 * WordPress dashboard.
 * ------------------------------------------------------------------------ */
function pbr_admin_scripts() {
	if ( isset( $_GET['page'] ) && str_starts_with( $_GET['page'], 'pbr-leads' ) ) {
		wp_enqueue_style( 'pbr-admin', PBR_URI . '/assets/css/admin.css', array(), PBR_VERSION );
		wp_enqueue_script( 'pbr-admin', PBR_URI . '/assets/js/pbr-admin.js', array(), PBR_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'pbr_admin_scripts' );

/* --------------------------------------------------------------------------
 * Options getter helpers
 * ------------------------------------------------------------------------ */
function pbr_opt( $key, $default = '' ) {
	$opts = get_option( 'pbr_options', array() );
	return isset( $opts[ $key ] ) && '' !== $opts[ $key ] ? $opts[ $key ] : $default;
}

function pbr_agent_name() {
	return pbr_opt( 'agent_name', get_bloginfo( 'name' ) );
}
function pbr_agent_title() {
	return pbr_opt( 'agent_title', __( 'Real Estate Agent', 'palmbeach' ) );
}
function pbr_agent_phone() {
	return pbr_opt( 'agent_phone' );
}
function pbr_agent_email() {
	return pbr_opt( 'agent_email', get_option( 'admin_email' ) );
}
function pbr_agent_license() {
	return pbr_opt( 'agent_license' );
}
function pbr_agent_bio() {
	return pbr_opt( 'agent_bio' );
}
function pbr_notification_email() {
	return pbr_opt( 'notification_email', get_option( 'admin_email' ) );
}
function pbr_site_name() {
	return pbr_opt( 'site_name', get_bloginfo( 'name' ) );
}
function pbr_agent_initials( $name = null ) {
	$name = $name ? $name : pbr_agent_name();
	$name = preg_replace( '/[^A-Za-z ]/', '', $name );
	$parts = preg_split( '/\s+/', trim( $name ) );
	$initials = '';
	foreach ( array_slice( $parts, 0, 2 ) as $p ) {
		$initials .= strtoupper( mb_substr( $p, 0, 1 ) );
	}
	return $initials ? $initials : 'PB';
}

/* --------------------------------------------------------------------------
 * Primary menu fallback (used before the user builds a menu)
 * ------------------------------------------------------------------------ */
function pbr_primary_fallback() {
	$items = array(
		home_url( '/' )                     => __( 'Home', 'palmbeach' ),
		home_url( '/free-home-valuation/' ) => __( 'Free Home Valuation', 'palmbeach' ),
		home_url( '/selling-your-home/' )   => __( 'Selling Your Home', 'palmbeach' ),
		home_url( '/market-insights/' )     => __( 'Market Insights', 'palmbeach' ),
		home_url( '/neighborhoods/' )       => __( 'Neighborhoods', 'palmbeach' ),
		home_url( '/about/' )              => __( 'About Me', 'palmbeach' ),
		home_url( '/contact/' )            => __( 'Contact', 'palmbeach' ),
	);
	echo '<ul class="site-nav__list">';
	foreach ( $items as $url => $label ) {
		$current = ( home_url( add_query_arg( array(), $url ) ) === home_url( add_query_arg( array(), home_url( '/' ) ) ) && is_front_page() && '/' === $url )
			? ' class="current-menu-item"' : '';
		echo '<li' . $current . '><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
	}
	echo '</ul>';
}

/* --------------------------------------------------------------------------
 * Reusable CTA band
 * ------------------------------------------------------------------------ */
function pbr_cta_band( $title, $text, $button_label, $button_url, $variant = 'navy' ) {
	$class = 'cta-band' . ( 'sand' === $variant ? ' cta-band--sand' : '' );
	?>
	<section class="<?php echo esc_attr( $class ); ?>">
		<div class="container">
			<h2><?php echo esc_html( $title ); ?></h2>
			<p><?php echo esc_html( $text ); ?></p>
			<a class="btn btn--lg" href="<?php echo esc_url( $button_url ); ?>"><?php echo esc_html( $button_label ); ?></a>
		</div>
	</section>
	<?php
}

/* --------------------------------------------------------------------------
 * Quick site setup (runs on theme activation)
 * ------------------------------------------------------------------------ */
function pbr_activate() {
	// Create the required pages if they don't exist.
	$pages = array(
		'free-home-valuation' => array(
			'title'    => __( 'Free Home Valuation', 'palmbeach' ),
			'template' => 'page-valuation.php',
		),
		'selling-your-home'   => array(
			'title'    => __( 'Selling Your Home', 'palmbeach' ),
			'template' => 'page-selling.php',
		),
		'market-insights'     => array(
			'title'    => __( 'Palm Beach County Real Estate Market Insights', 'palmbeach' ),
			'template' => 'page-market.php',
		),
		'neighborhoods'       => array(
			'title'    => __( 'Neighborhood Information', 'palmbeach' ),
			'template' => 'page-neighborhoods.php',
		),
		'about'               => array(
			'title'    => __( 'About Me', 'palmbeach' ),
			'template' => 'page-about.php',
		),
		'contact'             => array(
			'title'    => __( 'Contact', 'palmbeach' ),
			'template' => 'page-contact.php',
		),
	);

	foreach ( $pages as $slug => $data ) {
		$existing = get_page_by_path( $slug );
		if ( ! $existing ) {
			$page_id = wp_insert_post(
				array(
					'post_title'   => $data['title'],
					'post_name'    => $slug,
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '',
				)
			);
			if ( $page_id && ! is_wp_error( $page_id ) ) {
				update_post_meta( $page_id, '_wp_page_template', $data['template'] );
			}
		}
	}

	// Do NOT force a static front page. The theme's front-page.php is the
	// default landing page. If the agent later picks a static homepage in
	// Settings → Reading, WordPress honors it. We only ensure a posts page
	// exists so the blog archive has a URL.
	$show_posts = get_option( 'show_on_front' );
	if ( 'posts' === $show_posts ) {
		$blog_id = (int) get_option( 'page_for_posts' );
		if ( ! $blog_id ) {
			$blog = wp_insert_post( array(
				'post_title'   => __( 'Latest Market Insights', 'palmbeach' ),
				'post_name'    => 'blog',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'comment_status' => 'closed',
			) );
			if ( ! is_wp_error( $blog ) ) {
				update_option( 'page_for_posts', (int) $blog );
			}
		}
	}

	// Flush rewrite rules so permalinks resolve.
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'pbr_activate' );

/* --------------------------------------------------------------------------
 * Body class: flag the valuation page for template logic
 * ------------------------------------------------------------------------ */
function pbr_body_classes( $classes ) {
	if ( is_page( 'free-home-valuation' ) ) {
		$classes[] = 'page-valuation';
	}
	return $classes;
}
add_filter( 'body_class', 'pbr_body_classes' );
