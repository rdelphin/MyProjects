<?php
/**
 * Template Name: Free Home Valuation
 *
 * The core conversion page: renders the seller valuation form.
 */

get_header();
?>

<section class="page-hero">
	<div class="container">
		<h1 class="page-hero__title"><?php echo esc_html( get_the_title() ); ?></h1>
		<p class="page-hero__sub">Get a personalized property valuation based on comparable homes and local market research. Submit your information, and I will personally review your property and prepare a valuation.</p>
	</div>
</section>

<section class="section section--pad">
	<div class="container">
		<div class="valuation-wrap">
			<div class="valuation-intro">
				<h2>What you'll get</h2>
				<ul class="check-list">
					<li>A personalized, no-obligation estimate of your home's value.</li>
					<li>A free comparative market analysis (CMA) prepared by hand from real, local comparables.</li>
					<li>A conversation about your options — no pressure, no obligation.</li>
				</ul>
				<p class="valuation-intro__note">There's no cost and no obligation. Your information is kept private and is never shared.</p>
			</div>
			<div class="valuation-form">
				<?php pbr_render_valuation_form(); ?>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
