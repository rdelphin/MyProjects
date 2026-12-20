<?php
/**
 * Template Name: About Me
 *
 * Agent biography page with a profile card and a valuation CTA.
 *
 * @package PalmBeach
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<div class="page-hero">
		<div class="container">
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
			<?php pbr_breadcrumbs(); ?>
		</div>
	</div>

	<div class="container">
		<div class="about-layout">
			<div class="about-main">
				<div class="about-content">
					<?php
					// Agent bio from theme options if present, otherwise page content.
					$bio = pbr_opt( 'agent_bio' );
					if ( $bio ) {
						echo '<div class="prose">';
						wp_kses_post( $bio );
						echo '</div>';
					}
					?>
					<?php the_content(); ?>
				</div>

				<div class="about-credentials">
					<h2><?php esc_html_e( 'Credentials & Affiliations', 'palmbeach' ); ?></h2>
					<?php
					$license = pbr_opt( 'agent_license' );
					$broker  = pbr_opt( 'agent_broker' );
					$phone   = pbr_opt( 'agent_phone' );
					$email   = pbr_opt( 'agent_email' );
					?>
					<ul class="credentials-list">
						<?php if ( $license ) : ?>
							<li><?php echo esc_html( $license ); ?></li>
						<?php endif; ?>
						<?php if ( $broker ) : ?>
							<li><?php echo esc_html( $broker ); ?></li>
						<?php endif; ?>
						<?php if ( $phone ) : ?>
							<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li>
						<?php endif; ?>
						<?php if ( $email ) : ?>
							<li><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li>
						<?php endif; ?>
					</ul>
				</div>
			</div>

			<aside class="about-sidebar">
				<div class="card cta-card">
					<h3><?php esc_html_e( 'Thinking of selling?', 'palmbeach' ); ?></h3>
					<p><?php esc_html_e( 'Get a personalized, no-obligation valuation of your home, prepared personally by me.', 'palmbeach' ); ?></p>
					<a class="btn btn--primary" href="<?php echo esc_url( pbr_valuation_url() ); ?>"><?php esc_html_e( 'Request My Free Home Valuation', 'palmbeach' ); ?></a>
				</div>
			</aside>
		</div>
	</div>
	<?php
endwhile;

get_footer();
