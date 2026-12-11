<?php
/**
 * Template Name: az-list
 *
 * @package fmovie
 */

$fmovie_letter = fmovie_requested_letter();
$fmovie_query  = fmovie_letter_query( $fmovie_letter );
$fmovie_title  = get_the_title();

if ( '' !== $fmovie_letter ) {
	/* translators: 1: page title, 2: letter. */
	$fmovie_title = sprintf( __( '%1$s - Letter %2$s', 'fmovie' ), $fmovie_title, $fmovie_letter );
}

get_header();
get_template_part(
	'template-parts/content/content',
	'list',
	array(
		'title' => $fmovie_title,
		'query' => $fmovie_query,
		'tools' => 'letters',
		'empty' => __( 'No results found', 'fmovie' ),
	)
);
get_footer();
