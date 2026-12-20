<?php
/**
 * Palm Beach Realty — single market report.
 *
 * @package PalmBeach
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main>
	<section class="page-hero">
		<div class="container">
			<?php // pbr_breadcrumbs(); // disabled per client request ?>
			<h1><?php the_title(); ?></h1>
			<?php
			$src  = get_post_meta( get_the_ID(), 'pbr_report_source', true );
			$date = get_post_meta( get_the_ID(), 'pbr_report_date', true );
			if ( $src || $date ) :
				?>
				<p class="lead">
					<?php if ( $date ) : ?><span><?php echo esc_html( $date ); ?></span><?php endif; ?>
					<?php if ( $src ) : ?><span> · Source: <?php echo esc_html( $src ); ?></span><?php endif; ?>
				</p>
			<?php endif; ?>
		</div>
	</section>

	<section class="section">
		<div class="container">
			<div class="with-sidebar">
				<article class="content">
					<?php if ( has_post_thumbnail() ) : ?>
						<div style="margin-bottom:28px;border-radius:var(--radius);overflow:hidden">
							<?php the_post_thumbnail( 'large' ); ?>
						</div>
					<?php endif; ?>
					<?php the_content(); ?>
				</article>
				<aside class="sidebar">
					<div class="card">
						<h3><?php esc_html_e( 'About this report', 'palmbeach' ); ?></h3>
						<p><?php esc_html_e( 'Market figures are drawn from verified public sources. I never invent data. For a valuation of your specific home, request a free personalized CMA.', 'palmbeach' ); ?></p>
						<a class="btn btn--sm" href="<?php echo esc_url( home_url( '/free-home-valuation/#valuation-form' ) ); ?>"><?php esc_html_e( 'Get My Valuation', 'palmbeach' ); ?></a>
					</div>
					<?php
					$related = new WP_Query(
						array(
							'post_type'      => 'market_report',
							'posts_per_page' => 3,
							'post__not_in'   => array( get_the_ID() ),
						)
					);
					if ( $related->have_posts() ) :
						?>
						<div class="card">
							<h3><?php esc_html_e( 'More insights', 'palmbeach' ); ?></h3>
							<ul class="site-footer__list">
								<?php while ( $related->have_posts() ) : $related->the_post(); ?>
									<li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li>
								<?php endwhile; ?>
							</ul>
							<?php wp_reset_postdata(); ?>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
