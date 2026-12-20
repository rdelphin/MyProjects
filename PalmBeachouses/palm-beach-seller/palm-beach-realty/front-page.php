<?php
/**
 * Palm Beach Realty — front page (seller-valuation landing).
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>

<main>
	<section class="hero">
		<?php
		$hero_media_type = pbr_opt( 'hero_media_type', 'none' );
		$hero_image_id   = (int) pbr_opt( 'hero_image', 0 );
		$hero_video_id   = (int) pbr_opt( 'hero_video', 0 );
		$hero_poster_id  = (int) pbr_opt( 'hero_video_poster', 0 );
		?>
		<?php if ( 'image' === $hero_media_type && $hero_image_id ) : ?>
			<div class="hero__media" aria-hidden="true">
				<?php echo wp_get_attachment_image( $hero_image_id, 'full', false, array( 'loading' => 'eager' ) ); ?>
			</div>
		<?php elseif ( 'video' === $hero_media_type && $hero_video_id ) : ?>
			<div class="hero__media" aria-hidden="true">
				<video autoplay muted loop playsinline
					<?php if ( $hero_poster_id ) : ?>poster="<?php echo esc_url( wp_get_attachment_image_url( $hero_poster_id, 'full' ) ); ?>"<?php endif; ?>>
					<source src="<?php echo esc_url( wp_get_attachment_url( $hero_video_id ) ); ?>" type="<?php echo esc_attr( get_post_mime_type( $hero_video_id ) ); ?>">
				</video>
			</div>
		<?php endif; ?>
		<div class="container">
			<div class="hero__inner">
				<p class="eyebrow"><?php echo esc_html( pbr_opt( 'hero_eyebrow', __( 'Free & Personalized', 'palmbeach' ) ) ); ?></p>
				<h1><?php echo esc_html( pbr_opt( 'hero_headline', __( 'Discover What Your Home Is Worth', 'palmbeach' ) ) ); ?></h1>
				<p class="lead">
					<?php echo esc_html( pbr_opt( 'hero_subheading', __( 'Get a personalized property valuation based on comparable homes and local market research. Submit your information, and I will personally review your property and prepare a valuation.', 'palmbeach' ) ) ); ?>
				</p>
				<?php
				$hero_primary_label   = pbr_opt( 'hero_primary_label', __( 'Request My Free Home Valuation', 'palmbeach' ) );
				$hero_primary_url     = pbr_opt( 'hero_primary_url', '#valuation-form' );
				$hero_secondary_label = pbr_opt( 'hero_secondary_label', __( 'How Selling Works', 'palmbeach' ) );
				$hero_secondary_url   = pbr_opt( 'hero_secondary_url', home_url( '/selling-your-home/' ) );
				$hero_note            = pbr_opt( 'hero_note', __( 'Prepared personally by a local agent. No automated estimates, no obligation.', 'palmbeach' ) );
				?>
				<div class="hero__cta-row">
					<?php if ( $hero_primary_label ) : ?>
						<a class="btn btn--lg" href="<?php echo esc_url( $hero_primary_url ); ?>"><?php echo esc_html( $hero_primary_label ); ?></a>
					<?php endif; ?>
					<?php if ( $hero_secondary_label && $hero_secondary_url ) : ?>
						<a class="btn btn--lg btn--outline" href="<?php echo esc_url( $hero_secondary_url ); ?>"><?php echo esc_html( $hero_secondary_label ); ?></a>
					<?php endif; ?>
				</div>
				<?php if ( $hero_note ) : ?>
				<p class="hero__note">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3zm0 10.9h5c-.5 3.2-2.7 5.9-5 6.9V13z"/></svg>
					<?php echo esc_html( $hero_note ); ?>
				</p>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="section" id="valuation-form">
		<div class="container">
			<div class="with-sidebar">
				<div>
					<p class="eyebrow"><?php esc_html_e( 'Step 1 of 1', 'palmbeach' ); ?></p>
					<h2><?php esc_html_e( 'Request Your Free Home Valuation', 'palmbeach' ); ?></h2>
					<p class="lead">
						<?php esc_html_e( 'Tell me a little about your home. I will research comparable sales and recent market activity in your area, then prepare a written valuation and send it to you personally.', 'palmbeach' ); ?>
					</p>
					<div class="mt-2">
						<?php pbr_render_valuation_form( isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0 ); ?>
					</div>
				</div>

				<aside class="sidebar">
					<div class="card">
						<h3><?php esc_html_e( 'What happens next', 'palmbeach' ); ?></h3>
						<ol class="steps">
							<li class="step">
								<h4><?php esc_html_e( 'You submit the form', 'palmbeach' ); ?></h4>
								<p><?php esc_html_e( 'Share your home details — it takes about two minutes.', 'palmbeach' ); ?></p>
							</li>
							<li class="step">
								<h4><?php esc_html_e( 'I research comparables', 'palmbeach' ); ?></h4>
								<p><?php esc_html_e( 'I review recently sold homes and active listings in your neighborhood.', 'palmbeach' ); ?></p>
							</li>
							<li class="step">
								<h4><?php esc_html_e( 'You get your valuation', 'palmbeach' ); ?></h4>
								<p><?php esc_html_e( 'I prepare your CMA and send it to you personally, then follow up with any questions.', 'palmbeach' ); ?></p>
							</li>
						</ol>
					</div>

					<div class="card card--icon">
						<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></div>
						<h3><?php esc_html_e( 'Local & personal', 'palmbeach' ); ?></h3>
						<p><?php esc_html_e( 'Every valuation is prepared by hand for your specific property — never a generic automated number.', 'palmbeach' ); ?></p>
					</div>
				</aside>
			</div>
		</div>
	</section>

	<section class="section section--sand">
		<div class="container">
			<div class="text-center">
				<p class="eyebrow"><?php esc_html_e( 'Why homeowners ask', 'palmbeach' ); ?></p>
				<h2><?php esc_html_e( 'A clear, honest picture of your home’s value', 'palmbeach' ); ?></h2>
			</div>
			<div class="grid grid--3 mt-3">
				<div class="card card--icon">
					<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"/></svg></div>
					<h3><?php esc_html_e( 'Comparable-based', 'palmbeach' ); ?></h3>
					<p><?php esc_html_e( 'Grounded in homes that have actually sold in your area, not an algorithmic guess.', 'palmbeach' ); ?></p>
				</div>
				<div class="card card--icon">
					<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3z"/></svg></div>
					<h3><?php esc_html_e( 'Private & confidential', 'palmbeach' ); ?></h3>
					<p><?php esc_html_e( 'Your information and your valuation stay between us. Nothing is published.', 'palmbeach' ); ?></p>
				</div>
				<div class="card card--icon">
					<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 7a4 4 0 1 0 0 .01M23 21v-2a4 4 0 0 0-3-3.87M16 3.13A4 4 0 0 0 16 7"/></svg></div>
					<h3><?php esc_html_e( 'No obligation', 'palmbeach' ); ?></h3>
					<p><?php esc_html_e( 'Just a clear estimate and a conversation. You decide what comes next.', 'palmbeach' ); ?></p>
				</div>
			</div>
		</div>
	</section>

	<?php
	pbr_cta_band(
		__( 'Ready to find out what your home is worth?', 'palmbeach' ),
		__( 'Request your free, personalized valuation today. I will personally prepare it and follow up with you.', 'palmbeach' ),
		__( 'Request My Free Home Valuation', 'palmbeach' ),
		home_url( '/free-home-valuation/#valuation-form' )
	);
	?>
</main>

<?php get_footer(); ?>
