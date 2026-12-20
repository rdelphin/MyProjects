<?php
/**
 * Palm Beach Realty — neighborhood archive.
 *
 * Renders the /neighborhoods/ archive listing.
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
			<h1><?php echo esc_html( get_the_archive_title() ); ?></h1>
			<p class="lead"><?php esc_html_e( 'Explore neighborhoods in Palm Beach County, Florida. Community guides for homeowners considering a sale.', 'palmbeach' ); ?></p>
		</div>
	</section>

	<section class="section">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( have_posts() ) :
						the_post();
						$thumb_id = get_post_thumbnail_id( get_the_ID() );
						?>
						<article class="card card--image">
							<div class="card__image" style="border-radius:var(--radius-sm);overflow:hidden;margin-bottom:16px">
								<?php if ( $thumb_id ) : ?>
									<?php echo wp_get_attachment_image( $thumb_id, 'medium', false, array( 'loading' => 'lazy', 'style' => 'width:100%;height:180px;object-fit:cover' ) ); ?>
								<?php else : ?>
									<div style="width:100%;height:180px;background:var(--sand);display:flex;align-items:center;justify-content:center">
										<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--navy)" stroke-width="1.5"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
									</div>
								<?php endif; ?>
							</div>
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
						</article>
					<?php endwhile; ?>
				</div>
				<?php the_posts_pagination( array( 'class' => 'pagination' ) ); ?>
			<?php else : ?>
				<p class="empty-note"><?php esc_html_e( 'Neighborhood guides will appear here once published.', 'palmbeach' ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php
	pbr_cta_band(
		__( 'Thinking about selling in your neighborhood?', 'palmbeach' ),
		__( 'Get a free, personalized valuation based on recent sales in your specific area. I will prepare it personally.', 'palmbeach' ),
		__( 'Request My Free Home Valuation', 'palmbeach' ),
		home_url( '/free-home-valuation/#valuation-form' )
	);
	?>
</main>
<?php get_footer(); ?>
