<?php
/**
 * Template Name: Selling Your Home
 *
 * @package Palm_Beach_Realty
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<?php pbr_page_hero( 'Selling Your Home', 'A clear, step-by-step path from "we should talk" to "sold."' ); ?>

<section class="section">
	<div class="container">
		<div class="prose">
			<h2>Start with an honest number</h2>
			<p>
				Every successful sale begins with a realistic price. Price too high and your
				home sits; price it right and it moves. The first step is always the same:
				a personalized valuation based on what similar homes nearby have actually sold for.
			</p>
			<p>
				<a class="btn btn--primary" href="<?php echo esc_url( pbr_valuation_url() ); ?>">
					Request My Free Home Valuation
				</a>
			</p>

			<h2>What to expect when we work together</h2>
			<ul>
				<li><strong>A clear pricing strategy.</strong> Based on comparable sales, not guesswork.</li>
				<li><strong>Honest preparation advice.</strong> What to fix, what to skip, and where your money goes furthest.</li>
				<li><strong>Professional marketing.</strong> Photography, listings, and visibility to the right buyers.</li>
				<li><strong>Hands-on negotiation.</strong> I manage offers, inspections, and deadlines so you don't have to.</li>
				<li><strong>Closed, not just listed.</strong> I stay with you through the final signature.</li>
			</ul>

			<h2>How to get started</h2>
			<ol class="steps">
				<li>Request your free valuation — it takes under a minute.</li>
				<li>I review your property and prepare a written report.</li>
				<li>We talk it through: your price, your timeline, your goals.</li>
				<li>When you're ready, we list and sell.</li>
			</ol>
		</div>
	</div>
</section>

<section class="section section--cta">
	<div class="container">
		<h2>Ready to see what your home is worth?</h2>
		<p class="lead">No obligation. No pressure. Just a clear, personalized number.</p>
		<a class="btn btn--primary" href="<?php echo esc_url( pbr_valuation_url() ); ?>">Request My Free Home Valuation</a>
	</div>
</section>

<?php get_footer(); ?>
