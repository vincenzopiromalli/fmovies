<?php
/**
 * A title in the grids: poster, short facts and the card shown on hover.
 *
 * Arguments: "favorite" (the card of the Favorites page, with a remove
 * button), "load" (how the poster loads, see fmovie_poster()).
 *
 * @package fmovie
 */

$fmovie_tv       = fmovie_is_tv( get_the_ID() );
$fmovie_favorite = ! empty( $args['favorite'] );
?>
<?php if ( $fmovie_favorite ) : ?>
<div class="item" data-id="<?php the_ID(); ?>" data-type="<?php echo $fmovie_tv ? 'tv' : 'movie'; ?>">
	<button type="button" class="unfav" data-id="<?php the_ID(); ?>" aria-label="<?php esc_attr_e( 'Remove', 'fmovie' ); ?>" title="<?php esc_attr_e( 'Remove', 'fmovie' ); ?>"><i class="bi bi-x-lg"></i></button>
<?php else : ?>
<div class="item">
<?php endif; ?>
	<?php fmovie_quality_badge(); ?>
	<div class="poster">
		<a href="<?php the_permalink(); ?>" rel="bookmark"><?php fmovie_poster( 'card', $args['load'] ?? 'lazy' ); ?></a>
	</div>
	<div class="meta">
		<div>
			<span><?php fmovie_years(); ?></span>
			<?php if ( $fmovie_tv ) : ?>
				<span class="type"><?php fmovie_seasons_label(); ?></span>
				<span><?php fmovie_episodes_label(); ?></span>
			<?php else : ?>
				<span class="type"><?php fmovie_type_label(); ?></span>
				<?php fmovie_runtime(); ?>
			<?php endif; ?>
		</div>
		<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
	</div>
	<div class="hover-source">
		<div>
			<div class="info">
				<div class="head">
					<div class="start d-flex">
						<div class="name text-major"><?php the_title(); ?></div>
						<div class="dropdown user-bookmark">
							<?php fmovie_favorite( 'span', 'add2list', '' ); ?>
						</div>
					</div>
					<div class="end">
						<?php fmovie_quality_badge( 'span' ); ?>
						<span class="rating"><?php fmovie_rated(); ?></span>
						<div class="meta">
							<span><?php fmovie_years(); ?></span>
							<span><i class="bi bi-star-fill"></i> <?php fmovie_vote_average(); ?></span>
							<?php fmovie_runtime(); ?>
						</div>
					</div>
				</div>
				<div class="body">
					<div class="meta">
						<?php fmovie_card_country(); ?>
						<div>
							<span><?php esc_html_e( 'Genre', 'fmovie' ); ?>:</span>
							<span><?php fmovie_genre_links( ', ' ); ?></span>
						</div>
						<div>
							<span><?php esc_html_e( 'Scores:', 'fmovie' ); ?></span>
							<span><?php echo esc_html( sprintf( /* translators: 1: score, 2: number of votes. */ __( '%1$s by %2$s reviews', 'fmovie' ), substr( fmovie_meta( 'vote_average' ), 0, 3 ), fmovie_meta( 'vote_count' ) ?: '0' ) ); ?></span>
						</div>
					</div>
					<div class="desc"><?php fmovie_excerpt( 190 ); ?></div>
				</div>
			</div>
			<div class="action">
				<a class="btn-primary btn w-100" href="<?php the_permalink(); ?>">
					<i class="bi bi-play-circle-fill"></i>
					<?php esc_html_e( 'Watch Now', 'fmovie' ); ?>
				</a>
			</div>
		</div>
	</div>
</div>
