<?php
/**
 * Title page: the toolbar under the player.
 *
 * @package fmovie
 */

?>
<section id="controls">
	<div class="c-items">
		<?php if ( '' !== fmovie_youtube_id() ) : ?>
			<div class="item trailer" role="button" tabindex="0" data-toggle="modal" data-target="#modal"><i class="bi bi-youtube"></i> <?php esc_html_e( 'Trailer', 'fmovie' ); ?></div>
		<?php endif; ?>
		<div class="item comment" role="button" tabindex="0" data-go="#comment"><i class="bi bi-chat"></i> <?php esc_html_e( 'Comments', 'fmovie' ); ?></div>
		<div class="item views"><i class="bi bi-eye"></i> <?php echo esc_html( sprintf( /* translators: %s: number of views. */ _n( '%s View', '%s Views', fmovie_get_views( get_the_ID() ), 'fmovie' ), fmovie_get_views( get_the_ID() ) ) ); ?></div>
		<div class="item favorite"><?php fmovie_favorite(); ?></div>
		<div class="item light" role="button" tabindex="0"><i class="bi bi-lightbulb"></i> <span><?php esc_html_e( 'Light', 'fmovie' ); ?></span></div>
		<?php if ( 1 === (int) get_option( 'admin_sharebuttons' ) ) : ?>
			<div class="item sharing" role="button" tabindex="0" data-toggle="collapse" data-target="#share-box" aria-expanded="false"><i class="bi bi-share-fill"></i> <span><?php esc_html_e( 'Share', 'fmovie' ); ?></span></div>
		<?php endif; ?>
		<div class="item report" role="button" tabindex="0" data-toggle="modal" data-target="#report-video"><i class="bi bi-exclamation-diamond"></i> <?php esc_html_e( 'Report', 'fmovie' ); ?></div>
	</div>
</section>
