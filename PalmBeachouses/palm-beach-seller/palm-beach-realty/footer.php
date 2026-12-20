<?php
/**
 * Palm Beach Realty — site footer.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="site-footer">
	<div class="container">
		<div class="site-footer__grid">
			<div class="site-footer__brand">
				<a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span class="site-logo__mark"><?php echo esc_html( pbr_agent_initials() ); ?></span>
					<span class="site-logo__text"><?php echo esc_html( pbr_site_name() ); ?></span>
				</a>
				<p class="site-footer__tagline">
					<?php esc_html_e( 'Helping Palm Beach County homeowners understand what their home is worth — with a free, personalized valuation prepared personally.', 'palmbeach' ); ?>
				</p>
				<?php if ( pbr_agent_license() ) : ?>
					<p class="site-footer__license"><?php echo esc_html( pbr_agent_license() ); ?></p>
				<?php endif; ?>
			</div>

			<div>
				<h3><?php esc_html_e( 'Explore', 'palmbeach' ); ?></h3>
				<ul class="site-footer__list">
					<li><a href="<?php echo esc_url( home_url( '/free-home-valuation/' ) ); ?>"><?php esc_html_e( 'Free Home Valuation', 'palmbeach' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/selling-your-home/' ) ); ?>"><?php esc_html_e( 'Selling Your Home', 'palmbeach' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/market-insights/' ) ); ?>"><?php esc_html_e( 'Market Insights', 'palmbeach' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/neighborhoods/' ) ); ?>"><?php esc_html_e( 'Neighborhoods', 'palmbeach' ); ?></a></li>
				</ul>
			</div>

			<div>
				<h3><?php esc_html_e( 'Company', 'palmbeach' ); ?></h3>
				<ul class="site-footer__list">
					<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About Me', 'palmbeach' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact', 'palmbeach' ); ?></a></li>
				</ul>
			</div>

			<div>
				<h3><?php esc_html_e( 'Get in touch', 'palmbeach' ); ?></h3>
				<ul class="site-footer__list">
					<?php if ( pbr_agent_phone() ) : ?>
						<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', pbr_agent_phone() ) ); ?>"><?php echo esc_html( pbr_agent_phone() ); ?></a></li>
					<?php endif; ?>
					<?php if ( pbr_agent_email() ) : ?>
						<li><a href="mailto:<?php echo esc_attr( pbr_agent_email() ); ?>"><?php echo esc_html( pbr_agent_email() ); ?></a></li>
					<?php endif; ?>
					<li><?php esc_html_e( 'Palm Beach County, FL', 'palmbeach' ); ?></li>
				</ul>
			</div>
		</div>

		<div class="site-footer__bottom">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( pbr_site_name() ); ?>. <?php esc_html_e( 'All rights reserved.', 'palmbeach' ); ?></span>
			<span class="site-footer__fair"><?php esc_html_e( 'Equal Housing Opportunity.', 'palmbeach' ); ?></span>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
