<?php
/**
 * Template: Privacy Policy
 *
 * @package Palm_Beach_Realty
 */

get_header();
?>

<section class="page-hero">
	<div class="container">
		<h1 class="page-hero__title"><?php echo esc_html( get_the_title() ); ?></h1>
	</div>
</section>

<main class="site-main page-main">
	<div class="container layout-two-col">
		<div class="layout-two-col__main">
			<article class="prose">
				<?php
				if ( '' !== trim( get_the_content() ) ) {
					the_content();
				} else {
					echo '<p>' . esc_html__( 'When you submit a home valuation request, I collect your name, contact information, and property details solely to prepare your personalized valuation. Your information is never sold, shared, or displayed publicly. You may request deletion of your information at any time by contacting me.', 'palmbeach' ) . '</p>';
				}
				?>

				<h2><?php esc_html_e( 'What I Collect', 'palmbeach' ); ?></h2>
				<p><?php esc_html_e( 'When you request a free home valuation, I collect the information you choose to provide: your name, email address, phone number, property address, and any property details or comments you include.', 'palmbeach' ); ?></p>

				<h2><?php esc_html_e( 'How I Use It', 'palmbeach' ); ?></h2>
				<p><?php esc_html_e( 'Your information is used only to prepare and deliver your personalized valuation and to follow up with you. It is kept private, is never sold, and is never displayed publicly. CMA reports are shared only with you, the homeowner.', 'palmbeach' ); ?></p>

				<h2><?php esc_html_e( 'Your Choices', 'palmbeach' ); ?></h2>
				<p><?php esc_html_e( 'You may ask me to delete your information at any time. Contact me using the details on this site and I will take care of it promptly.', 'palmbeach' ); ?></p>
			</article>
		</div>

		<aside class="layout-two-col__side">
			<div class="card">
				<h3><?php esc_html_e( 'Ready to Sell?', 'palmbeach' ); ?></h3>
				<p><?php esc_html_e( 'Start with a free, personalized home valuation.', 'palmbeach' ); ?></p>
				<a class="btn btn--gold btn--sm" href="<?php echo esc_url( pbr_valuation_url() ); ?>"><?php esc_html_e( 'Get My Valuation', 'palmbeach' ); ?></a>
			</div>
		</aside>
	</div>
</main>

<?php
get_footer();
