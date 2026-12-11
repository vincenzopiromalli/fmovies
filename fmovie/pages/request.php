<?php
/**
 * Template Name: Request
 *
 * @package fmovie
 */

get_header();
?>
<div class="container sm mt-4">
	<div class="wrapper p-3">
		<h1 class="h2 name mb-4"><?php esc_html_e( 'Send a Request', 'fmovie' ); ?></h1>
		<div class="text-muted mb-4"><?php esc_html_e( 'If you can\'t find your favourite movie/tv-show in our library, please submit a request. We will try to make it available as soon as possible.', 'fmovie' ); ?></div>
		<?php the_content(); ?>
		<?php fmovie_page_form( 'request' ); ?>
	</div>
</div>
<?php
get_footer();
