<?php
/**
 * Template Name: top imdb
 *
 * @package fmovie
 */

$fmovie_query = fmovie_meta_ranking_query( 'vote_average' );

get_header();
get_template_part(
	'template-parts/content/content',
	'list',
	array(
		'query' => $fmovie_query,
	)
);
get_footer();
