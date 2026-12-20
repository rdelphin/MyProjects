<?php
/**
 * Palm Beach Realty — market report archive.
 *
 * Renders the /market-insights/ archive listing.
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
			<p class="lead"><?php esc_html_e( 'Local market insights for Palm Beach County, Florida. All figures are sourced from verified public data — nothing is invented.', 'palmbeach' ); ?></p>
		</div>
	</section>

	<section class="section">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( have_posts() ) :
						the_post();
						$src  = get_post_meta( get_the_ID(), 'pbr_report_source', true );
						$date = get_post_meta( get_the_ID(), 'pbr_report_date', true );
						?>
						<article class="card card--icon">
							<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M3 3v18h18M7 16l4-4 3 3 5-6"/></svg></div>
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
							<?php if ( $src || $date ) : ?>
								<div class="meta" style="font-size:.82rem;color:var(--muted)">
									<?php if ( $date ) : ?><span><?php echo esc_html( $date ); ?></span><?php endif; ?>
									<?php if ( $src ) : ?><span> · <?php echo esc_html( $src ); ?></span><?php endif; ?>
								</div>
							<?php endif; ?>
						</article>
					<?php endwhile; ?>
				</div>
				<?php the_posts_pagination( array( 'class' => 'pagination' ) ); ?>
			<?php else : ?>
				<p class="empty-note"><?php esc_html_e( 'Market reports will appear here once published.', 'palmbeach' ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php
	pbr_cta_band(
		__( 'Want a valuation for your specific home?', 'palmbeach' ),
		__( 'Market trends are helpful, but your home is unique. Get a personalized, comparable-based valuation prepared personally.', 'palmbeach' ),
		__( 'Request My Free Home Valuation', 'palmbeach' ),
		home_url( '/free-home-valuation/#valuation-form' )
	);
	?>
</main>
<?php get_footer(); ?>
