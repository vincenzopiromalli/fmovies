<?php
/**
 * A page.
 *
 * @package fmovie
 */

get_header();
while ( have_posts() ) {
	the_post();
	get_template_part( 'template-parts/content/content', 'text' );
}
get_footer();
