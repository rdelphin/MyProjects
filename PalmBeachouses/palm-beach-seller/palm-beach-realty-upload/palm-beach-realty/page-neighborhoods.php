<?php
/**
 * Palm Beach Realty — Neighborhood Information page.
 *
 * Template Name: Neighborhood Information
 *
 * Local-SEO neighborhood hub. Shows all published neighborhood pages
 * (CPT: neighborhood) as cards.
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
			<p class="eyebrow"><?php esc_html_e( 'Know Your Area', 'palmbeach' ); ?></p>
			<h1><?php echo esc_html( get_the_title() ); ?></h1>
			<p class="lead"><?php esc_html_e( 'Palm Beach County is home to wonderful, distinct communities. Explore the neighborhoods I work in most — and what living there is really like.', 'palmbeach' ); ?></p>
		</div>
	</section>

	<?php
	// Page intro content (agent-authored).
	while ( have_posts() ) :
		the_post();
		$content = trim( get_the_content() );
		if ( $content ) :
			?>
			<section class="section">
				<div class="container">
					<div class="content"><?php echo wp_kses_post( do_blocks( $content ) ); ?></div>
				</div>
			</section>
			<?php
		endif;
	endwhile;
	?>

	<section class="section section--sand">
		<div class="container">
			<h2><?php esc_html_e( 'Explore Neighborhoods', 'palmbeach' ); ?></h2>
			<?php
			$hoods = new WP_Query(
				array(
					'post_type'      => 'neighborhood',
					'posts_per_page' => 24,
					'orderby'        => 'title',
					'order'          => 'ASC',
					'no_found_rows'  => true,
				)
			);

			if ( $hoods->have_posts() ) :
				?>
				<div class="grid grid--3 mt-3">
					<?php
					while ( $hoods->have_posts() ) :
						$hoods->the_post();
						$meta_line = wp_trim_words( get_post_meta( get_the_ID(), 'pbr_hood_summary', true ), 20 );
						?>
						<a class="card card--link" href="<?php echo esc_url( get_permalink() ); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<div class="card-media"><?php the_post_thumbnail( 'medium' ); ?></div>
							<?php endif; ?>
							<h3><?php the_title(); ?></h3>
							<?php if ( $meta_line ) : ?>
								<p><?php echo esc_html( $meta_line ); ?></p>
							<?php endif; ?>
						</a>
					<?php endwhile; ?>
				</div>
				<?php
				wp_reset_postdata();
			else :
				?>
				<p class="lead"><?php esc_html_e( 'Neighborhood guides will appear here as soon as the first one is published.', 'palmbeach' ); ?></p>
				<?php
			endif;
			?>
		</div>
	</section>

	<?php
	pbr_cta_band(
		__( 'Thinking about a specific neighborhood?', 'palmbeach' ),
		__( 'Every home is unique. Request a free valuation for your property and I will research what it is worth in today’s market.', 'palmbeach' ),
		__( 'Request My Free Home Valuation', 'palmbeach' ),
		home_url( '/free-home-valuation/#valuation-form' )
	);
	?>
</main>
<?php get_footer(); ?>
