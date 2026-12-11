<?php
/**
 * Title page: the player and its toolbar.
 *
 * @package fmovie
 */

?>
<div id="player-wrapper" class="no-player playable">
	<div class="player-bg"<?php fmovie_backdrop( lazy: false ); ?>></div>
	<div class="container watch-page">
		<div class="player-main">
			<div id="player">
				<div class="btn-watchnow" id="play" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Watch Now', 'fmovie' ); ?>"><i class="bi bi-play-circle-fill"></i></div>
				<?php echo fmovie_player_frame(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
			</div>
		</div>
		<?php get_template_part( 'template-parts/watch/content', 'controls' ); ?>
	</div>
</div>
