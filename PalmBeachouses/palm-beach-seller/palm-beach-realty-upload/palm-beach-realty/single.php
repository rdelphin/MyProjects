<?php
/**
 * Palm Beach Realty — single post / article.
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
			<?php pbr_breadcrumbs(); ?>
			<h1><?php the_title(); ?></h1>
			<p class="lead"><?php echo esc_html( get_the_date() ); ?> &middot; <?php esc_html_e( 'Palm Beach County, FL', 'palmbeach' ); ?></p>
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
					<?php wp_link_pages( array( 'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'palmbeach' ), 'after' => '</div>' ) ); ?>
				</article>
				<aside class="sidebar">
					<div class="card">
						<h3><?php esc_html_e( 'Free Home Valuation', 'palmbeach' ); ?></h3>
						<p><?php esc_html_e( 'Curious what your home is worth? Get a free, personalized valuation — no obligation.', 'palmbeach' ); ?></p>
						<a class="btn btn--sm" href="<?php echo esc_url( home_url( '/free-home-valuation/#valuation-form' ) ); ?>"><?php esc_html_e( 'Get My Valuation', 'palmbeach' ); ?></a>
					</div>
					<?php if ( pbr_agent_phone() ) : ?>
						<div class="card card--icon">
							<div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.6A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.8.7a2 2 0 0 1 1.8 2.1z"/></svg></div>
							<h3><?php esc_html_e( 'Call me', 'palmbeach' ); ?></h3>
							<p><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', pbr_agent_phone() ) ); ?>" style="font-weight:700;color:var(--navy)"><?php echo esc_html( pbr_agent_phone() ); ?></a></p>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
