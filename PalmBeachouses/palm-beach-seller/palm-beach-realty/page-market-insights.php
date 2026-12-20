<?php
/**
 * Template Name: Market Insights
 *
 * Palm Beach County real estate market insights page.
 *
 * @package Palm_Beach_Realty
 */

get_header();
?>

<main class="site-main">

	<?php pbr_page_hero( 'Palm Beach County Real Estate Market Insights', 'Local market perspectives and recent market reports.' ); ?>

	<div class="container">

		<section class="section content-section">
			<div class="content-body">

				<h2>Understanding the local market</h2>
				<p>
					The Palm Beach County market shifts with the seasons, interest rates, and
					local demand. These insights and reports are intended to help you understand
					what's happening in your area — written from the ground, not from an
					algorithm.
				</p>

				<h2>Latest market reports</h2>
				<div class="card-grid">
					<?php pbr_market_cards( 6 ); ?>
				</div>

				<?php if ( pbr_market_cards( 1 ) === '' ) : ?>
					<p class="muted-note">
						No market reports have been published yet. Check back soon, or
						<a href="<?php echo esc_url( pbr_valuation_url() ); ?>">request a free
						home valuation</a> to get a personalized view of your own property.
					</p>
				<?php endif; ?>

				<div class="cta-band">
					<h3>See what your home is worth</h3>
					<p>Market reports show the big picture — a valuation shows your home.</p>
					<a class="btn btn-primary" href="<?php echo esc_url( pbr_valuation_url() ); ?>">
						Request My Free Home Valuation
					</a>
				</div>

			</div>

			<aside class="content-aside">
				<div class="aside-card">
					<h3>Free home valuation</h3>
					<p>A personalized look at your home's value, based on recent comparable sales.</p>
					<a class="btn btn-primary" href="<?php echo esc_url( pbr_valuation_url() ); ?>">
						Request My Free Home Valuation
					</a>
				</div>
			</aside>

		</section>

	</div>
</main>

<?php
get_footer();
