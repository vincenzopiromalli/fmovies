<?php
/**
 * Home listing: the row of trending titles.
 *
 * @package fmovie
 */

if ( 1 !== (int) get_option( 'admin_trend' ) ) {
	return;
}

$fmovie_query = fmovie_section_query( 'trending' );
?>
<section id="trending">
	<div class="container">
		<div class="head d-flex justify-content-center w-100 mb-4 pt-4">
			<h2 class="h5"><i class="bi bi-fire"></i> <?php esc_html_e( 'Trending Now', 'fmovie' ); ?> <i class="bi bi-fire"></i></h2>
		</div>
		<div class="body">
			<div class="slider" id="trend" data-group="2">
				<div class="slider-track">
					<?php
					while ( $fmovie_query->have_posts() ) :
						$fmovie_query->the_post();
						?>
						<div class="slide">
							<a href="<?php the_permalink(); ?>"<?php fmovie_backdrop( 'w780', true, FMOVIE_BACKDROP_CARD_SMALL ); ?>>
								<?php the_title( '<div class="title">', '</div>' ); ?>
								<div class="genre"><?php fmovie_genre_labels(); ?></div>
							</a>
						</div>
						<?php
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
			<div class="trending-navi">
				<button type="button" class="slider-next" aria-label="<?php esc_attr_e( 'Next', 'fmovie' ); ?>"></button>
				<button type="button" class="slider-prev" aria-label="<?php esc_attr_e( 'Previous', 'fmovie' ); ?>"></button>
			</div>
		</div>
		<div class="foot">
			<div class="slider-progress"><span class="slider-progress-fill"></span></div>
		</div>
	</div>
</section>
