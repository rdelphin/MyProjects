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
		</div>
	</div>

	<div class="container">
		<div class="about-layout">
			<div class="about-main">

				<?php
				// Pull every agent detail from theme options.
				$site_name   = pbr_opt( 'site_name' );
				$agent_name  = pbr_opt( 'agent_name' );
				$agent_title = pbr_opt( 'agent_title' );
				$agent_bio   = pbr_opt( 'agent_bio' );
				$agent_photo = (int) pbr_opt( 'agent_photo' );
				$license     = pbr_opt( 'agent_license' );
				$broker      = pbr_opt( 'agent_broker' );
				$phone       = pbr_opt( 'agent_phone' );
				$email       = pbr_opt( 'agent_email' );
				?>

				<?php if ( $agent_photo || $agent_name || $agent_title || $site_name ) : ?>
				<div class="about-profile">
					<?php if ( $agent_photo ) : ?>
						<div class="about-profile__photo">
							<?php echo wp_get_attachment_image( $agent_photo, 'large', false, array( 'class' => 'about-profile__img' ) ); ?>
						</div>
					<?php endif; ?>
					<div class="about-profile__info">
						<?php if ( $agent_name ) : ?>
							<h2 class="about-profile__name"><?php echo esc_html( $agent_name ); ?></h2>
						<?php endif; ?>
						<?php if ( $agent_title ) : ?>
							<p class="about-profile__title"><?php echo esc_html( $agent_title ); ?></p>
						<?php endif; ?>
						<?php if ( $site_name ) : ?>
							<p class="about-profile__business"><?php echo esc_html( $site_name ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<?php endif; ?>

				<div class="about-content">
					<?php if ( $agent_bio ) : ?>
						<div class="prose"><?php echo wp_kses_post( $agent_bio ); ?></div>
					<?php endif; ?>
					<?php the_content(); ?>
				</div>

				<div class="about-credentials">
					<h2><?php esc_html_e( 'Credentials & Contact', 'palmbeach' ); ?></h2>
					<?php if ( $broker || $license || $phone || $email ) : ?>
					<ul class="credentials-list">
						<?php if ( $broker ) : ?>
							<li><span class="credentials-list__label"><?php esc_html_e( 'Brokerage', 'palmbeach' ); ?></span><?php echo esc_html( $broker ); ?></li>
						<?php endif; ?>
						<?php if ( $license ) : ?>
							<li><span class="credentials-list__label"><?php esc_html_e( 'License #', 'palmbeach' ); ?></span><?php echo esc_html( $license ); ?></li>
						<?php endif; ?>
						<?php if ( $phone ) : ?>
							<li><span class="credentials-list__label"><?php esc_html_e( 'Phone', 'palmbeach' ); ?></span><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li>
						<?php endif; ?>
						<?php if ( $email ) : ?>
							<li><span class="credentials-list__label"><?php esc_html_e( 'Email', 'palmbeach' ); ?></span><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li>
						<?php endif; ?>
					</ul>
					<?php endif; ?>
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
