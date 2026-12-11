<?php
/**
 * Title page of a series: seasons and episodes, filled by the page script.
 *
 * @package fmovie
 */

?>
<aside class="sidebar">
	<section id="episodes" class="tv">
		<div class="head">
			<div id="seasons" class="dropdown">
				<button class="btn dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>
				<div class="dropdown-menu"></div>
			</div>
		</div>
		<div class="body">
			<ul class="episodes"></ul>
		</div>
		<div class="foot">
			<div class="go2ep">
				<span><?php esc_html_e( 'Go to episode', 'fmovie' ); ?></span>
				<form class="d-flex filter name" autocomplete="off">
					<input type="number" value="1" min="1" class="form-control counter" placeholder="<?php esc_attr_e( 'Find number', 'fmovie' ); ?>" aria-label="<?php esc_attr_e( 'Find number', 'fmovie' ); ?>">
				</form>
			</div>
		</div>
	</section>
</aside>
