<?php
/**
 * Palm Beach Realty — site header.
 *
 * Opens the HTML document, <head>, and <body> so that wp_head()
 * (title, meta, enqueued CSS/JS) and the body open hook fire correctly.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="profile" href="https://gmpg.org/xfn/11">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="site-header">
	<div class="container site-header__inner">
		<button class="site-header__toggle" type="button" aria-expanded="false" aria-controls="site-nav" id="nav-toggle">
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'palmbeach' ); ?></span>
			<span class="site-header__toggle-bar"></span>
		</button>

		<?php if ( has_custom_logo() ) : ?>
			<a class="site-logo site-logo--img" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php the_custom_logo(); ?>
			</a>
		<?php else : ?>
			<a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="site-logo__mark"><?php echo esc_html( pbr_agent_initials() ); ?></span>
				<span class="site-logo__text">
					<?php echo esc_html( pbr_site_name() ); ?>
					<span class="site-logo__sub">Palm Beach County</span>
				</span>
			</a>
		<?php endif; ?>

		<nav class="site-nav" id="site-nav" aria-label="Primary">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container_class' => 'site-nav__list',
						'menu_class'       => 'site-nav__list',
						'depth'            => 1,
						'fallback_cb'      => 'pbr_primary_fallback',
					)
				);
			} else {
				pbr_primary_fallback();
			}
			?>
		</nav>

		<div class="site-header__actions">
			<?php if ( pbr_agent_phone() ) : ?>
				<a class="site-header__phone" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', pbr_agent_phone() ) ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>
					<?php echo esc_html( pbr_agent_phone() ); ?>
				</a>
			<?php endif; ?>
			<a class="btn btn--sm site-header__cta" href="<?php echo esc_url( home_url( '/free-home-valuation/' ) ); ?>">
				<?php esc_html_e( 'Free Valuation', 'palmbeach' ); ?>
			</a>
		</div>
	</div>
</header>
