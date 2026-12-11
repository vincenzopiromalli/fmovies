<?php
/**
 * Title page: the trailer window. The video is loaded when it opens.
 *
 * @package fmovie
 */

$fmovie_youtube = fmovie_youtube_id();

if ( '' === $fmovie_youtube ) {
	return;
}
?>
<div class="fade modal" id="modal">
	<button type="button" class="close" data-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'fmovie' ); ?>"><span>&times;</span></button>
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content shadow p-0">
			<div class="modal-body rounded p-0">
				<div class="embed-responsive embed-responsive-16by9 rounded">
					<?php
					echo fmovie_frame( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped inside.
						array(
							'class'           => 'embed-responsive-item',
							'data-src'        => esc_url_raw( 'https://www.youtube.com/embed/' . $fmovie_youtube ),
							'allow'           => 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture',
							'allowfullscreen' => true,
						)
					);
					?>
				</div>
			</div>
		</div>
	</div>
</div>
