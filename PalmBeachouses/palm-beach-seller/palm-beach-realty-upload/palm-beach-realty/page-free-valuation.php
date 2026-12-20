<?php
/**
 * Template Name: Free Home Valuation
 *
 * Palm Beach Realty — dedicated valuation page.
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
			<p class="eyebrow"><?php esc_html_e( 'Free & Personalized', 'palmbeach' ); ?></p>
			<h1><?php esc_html_e( 'Free Home Valuation', 'palmbeach' ); ?></h1>
			<p class="lead">
				<?php esc_html_e( 'Not sure what your home is worth? Request a free, personalized valuation. I will research comparable sales and recent market activity in your neighborhood, then prepare a written report and send it to you personally.', 'palmbeach' ); ?>
			</p>
		</div>
	</section>

	<section class="section" id="valuation-form">
		<div class="container">
			<div class="with-sidebar">
				<div>
					<h2><?php esc_html_e( 'Request Your Valuation', 'palmbeach' ); ?></h2>
					<p class="lead">
						<?php esc_html_e( 'Tell me a little about your home. It takes about two minutes to submit, and you will receive your personalized valuation within a few business days.', 'palmbeach' ); ?>
					</p>
					<div class="mt-2">
						<?php pbr_render_valuation_form( isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0 ); ?>
					</div>
				</div>

				<aside class="sidebar">
					<div class="card">
						<h3><?php esc_html_e( 'What you will receive', 'palmbeach' ); ?></h3>
						<ul class="checklist">
							<li><?php esc_html_e( 'A written valuation report based on comparable sales', 'palmbeach' ); ?></li>
							<li><?php esc_html_e( 'Recent market activity in your neighborhood', 'palmbeach' ); ?></li>
							<li><?php esc_html_e( 'A personal conversation about your options', 'palmbeach' ); ?></li>
							<li><?php esc_html_e( 'No obligation, no pressure', 'palmbeach' ); ?></li>
						</ul>
					</div>
					<div class="card card--icon">
						<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3z"/></svg></div>
						<h3><?php esc_html_e( 'Private & confidential', 'palmbeach' ); ?></h3>
						<p><?php esc_html_e( 'Your information and your valuation stay between us. Nothing is published.', 'palmbeach' ); ?></p>
					</div>
				</aside>
			</div>
		</div>
	</section>

	<?php
	pbr_cta_band(
		__( 'Ready to find out what your home is worth?', 'palmbeach' ),
		__( 'Request your free, personalized valuation today.', 'palmbeach' ),
		__( 'Request My Free Home Valuation', 'palmbeach' ),
		'#valuation-form'
	);
	?>
</main>
<?php get_footer(); ?>
