<?php
/**
 * Home listing: the large slider of featured titles.
 *
 * @package fmovie
 */

if ( 1 !== (int) get_option( 'admin_slider' ) ) {
	echo '<div class="top-space"></div>';
	return;
}

$fmovie_query = fmovie_section_query( 'slider', 6 );
?>
<div class="slider" id="featured" data-autoplay="15000">
	<div class="slider-track">
		<?php
		while ( $fmovie_query->have_posts() ) :
			$fmovie_query->the_post();
			?>
			<div class="item slide"<?php fmovie_backdrop( lazy: $fmovie_query->current_post > 0 ); ?>>
				<div class="container">
					<div class="slide-wrapper">
						<div class="info">
							<div class="start">
								<?php the_title( '<h2 class="name">', '</h2>' ); ?>
								<div class="meta">
									<?php fmovie_quality_badge(); ?>
									<span class="rating"><?php fmovie_rated(); ?></span>
									<span><i class="bi bi-star-fill"></i> <?php fmovie_vote_average(); ?></span>
									<?php fmovie_release_year(); ?>
									<?php fmovie_runtime( 'n/a' ); ?>
									<span class="genres"><?php fmovie_genre_links(); ?></span>
								</div>
								<div class="desc end"><?php echo get_the_excerpt(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							</div>
						</div>
						<div class="actions">
							<div class="start">
								<a href="<?php the_permalink(); ?>" class="watchnow btn btn-lg btn-primary"><i class="bi bi-play-circle-fill"></i> <?php esc_html_e( 'Watch Now', 'fmovie' ); ?></a>
								<?php fmovie_favorite( 'a', 'add2list' ); ?>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php
		endwhile;
		wp_reset_postdata();
		?>
	</div>
	<div class="container">
		<div class="slider-bar"><div class="slider-bar-fill"></div></div>
		<div class="slide-navi">
			<button type="button" class="slider-prev" aria-label="<?php esc_attr_e( 'Previous', 'fmovie' ); ?>"></button>
			<button type="button" class="slider-next" aria-label="<?php esc_attr_e( 'Next', 'fmovie' ); ?>"></button>
		</div>
	</div>
</div>
