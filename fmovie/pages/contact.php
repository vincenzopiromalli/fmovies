<?php
/**
 * Template Name: Contact
 *
 * @package fmovie
 */

get_header();
?>
<div class="container sm mt-4">
	<div class="wrapper">
		<div class="row">
			<div class="col col-12 col-sm-6">
				<img class="w-100 h-auto" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/contact.webp' ); ?>" width="850" height="850" alt="">
			</div>
			<div class="col col-12 col-sm-6 mt-3">
				<h1 class="h2 name mb-4"><?php esc_html_e( 'Get in touch with us', 'fmovie' ); ?></h1>
				<?php the_content(); ?>
				<?php fmovie_page_form( 'contact' ); ?>
			</div>
		</div>
	</div>
</div>
<?php
get_footer();
