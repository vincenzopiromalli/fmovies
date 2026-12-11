<?php
/**
 * Title page: player, facts, episodes, comments and related titles.
 *
 * @package fmovie
 */

$fmovie_share = 1 === (int) get_option( 'admin_sharebuttons' );
?>
<div id="post-<?php the_ID(); ?>" <?php post_class( 'watch' ); ?>>
	<?php get_template_part( 'template-parts/watch/content', 'watch' ); ?>
	<div class="container watch-page">
		<?php if ( $fmovie_share ) : ?>
			<div id="share-box" class="collapse text-center">
				<div class="mt-3 mb-5 text-center">
					<?php get_template_part( 'template-parts/content/content', 'sharing' ); ?>
				</div>
			</div>
		<?php endif; ?>
		<?php get_template_part( 'template-parts/watch/content', 'servers' ); ?>
		<div class="aside-wrapper info-ep">
			<div class="main">
				<section id="w-info">
					<div class="poster post-thumbnail"><?php fmovie_poster( 'page' ); ?></div>
					<div class="info">
						<div class="rating-box">
							<?php echo fmovie_rating_shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
						<div class="clearfix"></div>
						<h1 class="name entry-title"><?php the_title(); ?></h1>
						<div class="meta entry-meta">
							<span class="quality"><?php fmovie_type_label(); ?></span>
							<span class="rating"><?php fmovie_rated(); ?></span>
							<span><i class="bi bi-star-fill"></i> <?php fmovie_vote_average(); ?></span>
							<span class="year"><?php fmovie_years(); ?></span>
							<?php fmovie_runtime(); ?>
							<span class="stato"></span>
						</div>
						<div class="clearfix"></div>
						<div class="entry-content description cts-wrapper">
							<?php the_content(); ?>
						</div>
						<dl class="detail">
							<?php fmovie_detail_rows(); ?>
						</dl>
					</div>
				</section>
			</div>
			<?php get_template_part( 'template-parts/watch/content', fmovie_is_tv() ? 'episodes' : 'folder' ); ?>
		</div>
		<div class="aside-wrapper mt-5">
			<div class="main">
				<?php
				get_template_part( 'template-parts/content/content', 'feature' );
				comments_template();
				?>
			</div>
			<aside class="sidebar">
				<?php get_template_part( 'template-parts/content/content', 'recommended' ); ?>
			</aside>
		</div>
	</div>
</div>
<div id="overlay"></div>
<?php
get_template_part( 'template-parts/watch/content', 'trailer' );
get_template_part( 'template-parts/watch/content', 'report' );
