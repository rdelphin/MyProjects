<?php
/**
 * Template Name: Contact
 *
 * Contact page: a two-column layout with the contact form and the
 * agent's direct contact details. The form is self-contained with
 * server-side validation, honeypot, rate limiting, and an agent
 * notification email.
 *
 * @package Palm_Beach_Realty
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main class="site-main">
	<div class="page-hero">
		<div class="container">
			<p class="page-hero__kicker"><?php esc_html_e( 'Let’s Talk', 'palmbeach' ); ?></p>
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
			<p class="page-hero__lede"><?php esc_html_e( 'Have a question about selling your home, the local market, or what your property is worth? Send me a message and I will get back to you personally.', 'palmbeach' ); ?></p>
		</div>
	</div>

	<section class="section">
		<div class="container">
			<div class="contact-layout">
				<div class="contact-form">
					<h2 class="section-title"><?php esc_html_e( 'Send Me a Message', 'palmbeach' ); ?></h2>
					<p class="form-intro"><?php esc_html_e( 'Fill out the form and I will respond as soon as I can. Prefer to talk? Call or text me directly — I am easy to reach.', 'palmbeach' ); ?></p>
					<?php pbr_render_contact_form(); ?>
				</div>

				<aside class="contact-aside">
					<h3 class="aside-title"><?php esc_html_e( 'Contact Details', 'palmbeach' ); ?></h3>

					<div class="contact-card">
						<h4><?php esc_html_e( 'Phone / Text', 'palmbeach' ); ?></h4>
						<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', pbr_agent_phone() ) ); ?>"><?php echo esc_html( pbr_agent_phone() ); ?></a>
						<p><?php esc_html_e( 'The best way to reach me quickly.', 'palmbeach' ); ?></p>
					</div>

					<div class="contact-card">
						<h4><?php esc_html_e( 'Email', 'palmbeach' ); ?></h4>
						<a href="mailto:<?php echo esc_attr( pbr_agent_email() ); ?>"><?php echo esc_html( pbr_agent_email() ); ?></a>
						<p><?php esc_html_e( 'For detailed questions and documents.', 'palmbeach' ); ?></p>
					</div>

					<div class="contact-card">
						<h4><?php esc_html_e( 'Service Area', 'palmbeach' ); ?></h4>
						<p><?php esc_html_e( 'Serving Palm Beach County, Florida — West Palm Beach, Palm Beach, Boca Raton, and surrounding communities.', 'palmbeach' ); ?></p>
					</div>

					<div class="aside-card">
						<h4><?php esc_html_e( 'Selling soon?', 'palmbeach' ); ?></h4>
						<p><?php esc_html_e( 'Start with a free, personalized home valuation and I will guide you from there.', 'palmbeach' ); ?></p>
						<a class="btn btn--primary" href="<?php echo esc_url( pbr_valuation_url() ); ?>"><?php esc_html_e( 'Request My Free Home Valuation', 'palmbeach' ); ?></a>
					</div>
				</aside>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();
