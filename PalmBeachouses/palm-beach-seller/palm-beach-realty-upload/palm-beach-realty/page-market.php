<?php
/**
 * Template Name: Market Insights
 *
 * Local market content, drawn from published Market Report posts.
 * No invented statistics — only what the agent has published.
 */

get_header();

$reports = new WP_Query( array(
	'post_type'      => 'market_report',
	'posts_per_page' => 8,
	'orderby'        => 'date',
	'order'          => 'DESC',
) );
?>

<section class="page-hero">
	<div class="container">
		<h1 class="page-hero__title"><?php echo esc_html( get_the_title() ); ?></h1>
		<p class="page-hero__sub">Local market insights for Palm Beach County — published by hand, grounded in real market activity.</p>
	</div>
</section>

<section class="section section--pad">
	<div class="container">
		<?php if ( $reports->have_posts() ) : ?>
			<div class="grid grid--3">
				<?php
				while ( $reports->have_posts() ) :
					$reports->the_post();
					$source = get_post_meta( get_the_ID(), 'pbr_report_source', true );
					$date   = get_post_meta( get_the_ID(), 'pbr_report_date', true );
					?>
					<article class="card card--report">
						<?php if ( has_post_thumbnail() ) : ?>
							<a class="card__media" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium' ); ?></a>
						<?php endif; ?>
						<div class="card__body">
							<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<?php if ( $date ) : ?>
								<div class="card__meta"><?php echo esc_html( $date ); ?></div>
							<?php endif; ?>
							<div class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24, '…' ) ); ?></div>
							<a class="card__link" href="<?php the_permalink(); ?>">Read the report &rarr;</a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<div class="empty-state">
				<h2>Market reports coming soon</h2>
				<p>I publish local market insights here as they're prepared. In the meantime, the best way to understand your specific home's value is a personalized CMA.</p>
				<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/free-home-valuation/' ) ); ?>">Request My Free Home Valuation</a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
