<?php
/**
 * Page not found.
 *
 * @package fmovie
 */

get_header();
?>
<div id="error">
	<div class="container sm">
		<div class="row text-center p-2">
			<div class="col-12 col-md-6 d-flex flex-column justify-content-center">
				<h1 class="code mb-0">404</h1>
				<p class="desc mb-4 fw-bold"><?php esc_html_e( 'Page not found.', 'fmovie' ); ?></p>
				<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/home' ) ); ?>"><i class="bi bi-arrow-left"></i> <?php esc_html_e( 'Back to home page', 'fmovie' ); ?></a>
			</div>
			<div class="col-12 col-md-6 p-3">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/404.webp' ); ?>" width="800" height="800" alt="404">
			</div>
		</div>
	</div>
</div>
<?php
get_footer();
