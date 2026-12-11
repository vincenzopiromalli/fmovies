<?php
/**
 * Archives and search results: a genre, year, country, actor...
 *
 * @package fmovie
 */

get_header();
get_template_part(
	'template-parts/content/content',
	'list',
	array(
		'title' => is_search() ? get_search_query( false ) : single_term_title( '', false ),
		'tools' => 'filters',
		'class' => 'movies items',
	)
);
get_footer();
