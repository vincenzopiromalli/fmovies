<?php
/**
 * Template Name: Filters
 *
 * @package fmovie
 */

$fmovie_query = fmovie_filter_query();

get_header();
get_template_part(
	'template-parts/content/content',
	'list',
	array(
		'query' => $fmovie_query,
		'tools' => 'filters',
		'class' => 'movies items',
		'empty' => __( 'No result found', 'fmovie' ),
	)
);
get_footer();
