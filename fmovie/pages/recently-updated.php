<?php
/**
 * Template Name: Recently Updated
 *
 * @package fmovie
 */

$fmovie_query = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => (int) get_option( 'posts_per_page' ),
		'paged'               => fmovie_current_page(),
		'orderby'             => 'modified',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
	)
);

get_header();
get_template_part(
	'template-parts/content/content',
	'list',
	array(
		'query' => $fmovie_query,
		'empty' => __( 'No data available', 'fmovie' ),
	)
);
get_footer();
