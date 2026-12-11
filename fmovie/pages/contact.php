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
				<img class="w-100" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/contact.png' ); ?>" alt="">
			</div>
			<div class="col col-12 col-sm-6 mt-3">
				<h2 class="name mb-4"><?php esc_html_e( 'Get in touch with us', 'fmovie' ); ?></h2>
				<?php the_content(); ?>
				<?php fmovie_page_form( 'contact' ); ?>
			</div>
		</div>
	</div>
</div>
<?php
get_footer();
