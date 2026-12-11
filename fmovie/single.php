<?php
/**
 * A title (movie or series).
 *
 * @package fmovie
 */

get_header();
while ( have_posts() ) {
	the_post();
	get_template_part( 'template-parts/content/content', 'single' );
}
get_footer();
