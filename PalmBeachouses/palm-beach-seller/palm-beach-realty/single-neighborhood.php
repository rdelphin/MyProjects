<?php
/**
 * Palm Beach Realty — single neighborhood guide.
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
			<p class="lead"><?php esc_html_e( 'Palm Beach County, Florida', 'palmbeach' ); ?></p>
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
						<h3><?php esc_html_e( 'Selling here?', 'palmbeach' ); ?></h3>
						<p><?php esc_html_e( 'Get a free, personalized valuation based on recent sales in this specific neighborhood. I will prepare it personally.', 'palmbeach' ); ?></p>
						<a class="btn btn--sm" href="<?php echo esc_url( home_url( '/free-home-valuation/#valuation-form' ) ); ?>"><?php esc_html_e( 'Get My Valuation', 'palmbeach' ); ?></a>
					</div>
					<?php
					$related = new WP_Query(
						array(
							'post_type'      => 'neighborhood',
							'posts_per_page' => 3,
							'post__not_in'   => array( get_the_ID() ),
						)
					);
					if ( $related->have_posts() ) :
						?>
						<div class="card">
							<h3><?php esc_html_e( 'More neighborhoods', 'palmbeach' ); ?></h3>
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
