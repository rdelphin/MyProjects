<?php
/**
 * Palm Beach Realty — generic index / blog archive.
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
			<h1><?php echo esc_html( get_the_title() ); ?></h1>
			<p class="lead"><?php esc_html_e( 'News, market updates, and insights for Palm Beach County homeowners.', 'palmbeach' ); ?></p>
		</div>
	</section>

	<section class="section">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="content">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<article class="card article-card mb-0" style="margin-bottom:24px">
							<div class="meta"><?php echo esc_html( get_the_date() ); ?></div>
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28 ) ); ?></p>
						</article>
					<?php endwhile; ?>
				</div>
				<?php the_posts_pagination( array( 'class' => 'pagination' ) ); ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Nothing here yet. Check back soon.', 'palmbeach' ); ?></p>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php get_footer(); ?>
