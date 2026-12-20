<?php
/**
 * Palm Beach Realty — 404 page.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main>
	<section class="section" style="min-height:60vh;display:flex;align-items:center">
		<div class="container text-center">
			<p class="eyebrow"><?php esc_html_e( 'Page Not Found', 'palmbeach' ); ?></p>
			<h1><?php esc_html_e( 'This page doesn’t exist.', 'palmbeach' ); ?></h1>
			<p class="lead" style="margin:0 auto 28px"><?php esc_html_e( 'The page you’re looking for may have been moved or removed. Let me help you find what you need.', 'palmbeach' ); ?></p>
			<div class="hero__cta-row" style="justify-content:center">
				<a class="btn btn--lg" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to Home', 'palmbeach' ); ?></a>
				<a class="btn btn--lg btn--outline" style="border-color:#fff;color:#fff" href="<?php echo esc_url( home_url( '/free-home-valuation/#valuation-form' ) ); ?>"><?php esc_html_e( 'Request a Valuation', 'palmbeach' ); ?></a>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
