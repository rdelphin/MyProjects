<?php
/**
 * Palm Beach Realty — generic page template.
 *
 * Used for any page that doesn't have a dedicated template.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main>
	<section class="page-hero">
		<div class="container">
			<h1><?php echo esc_html( get_the_title() ); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="section">
		<div class="container">
			<div class="with-sidebar">
				<div class="content">
					<?php
					while ( have_posts() ) :
						the_post();
						the_content();
					endwhile;
					?>
				</div>
				<aside class="sidebar">
					<div class="card">
						<h3><?php esc_html_e( 'Free Home Valuation', 'palmbeach' ); ?></h3>
						<p><?php esc_html_e( 'Not sure what your home is worth? Request a free, personalized valuation — no obligation.', 'palmbeach' ); ?></p>
						<a class="btn btn--sm" href="<?php echo esc_url( home_url( '/free-home-valuation/#valuation-form' ) ); ?>"><?php esc_html_e( 'Get My Valuation', 'palmbeach' ); ?></a>
					</div>
					<?php if ( pbr_agent_phone() ) : ?>
						<div class="card card--icon">
							<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.6A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.8.7a2 2 0 0 1 1.8 2.1z"/></svg></div>
							<h3><?php esc_html_e( 'Prefer to talk?', 'palmbeach' ); ?></h3>
							<p><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', pbr_agent_phone() ) ); ?>" style="font-weight:700;color:var(--navy)"><?php echo esc_html( pbr_agent_phone() ); ?></a></p>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
