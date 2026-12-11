<?php
/**
 * Title page of a movie: the single "file" listed beside the facts.
 *
 * @package fmovie
 */

?>
<aside class="sidebar">
	<section id="episodes" class="movie">
		<div class="head">
			<button class="btn"><i class="bi bi-file-play-fill"></i> <span><?php esc_html_e( 'Movie Files', 'fmovie' ); ?></span></button>
		</div>
		<div class="body">
			<ul class="episodes">
				<li><a href="#" class="active"><span><?php esc_html_e( 'Movie 1', 'fmovie' ); ?></span></a></li>
			</ul>
		</div>
	</section>
</aside>
