<?php
/**
 * Template Name: Most Watched
 *
 * @package fmovie
 */

$fmovie_query = fmovie_meta_ranking_query( 'post_views_count' );

get_header();
get_template_part(
	'template-parts/content/content',
	'list',
	array(
		'query' => $fmovie_query,
	)
);
get_footer();
