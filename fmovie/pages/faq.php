<?php
/**
 * Template Name: Faq
 *
 * The questions are the page content, edited in the normal editor as "Details"
 * blocks. A page with no content yet falls back to the built-in list.
 *
 * @package fmovie
 */

get_header();
get_template_part(
	'template-parts/content/content',
	'text',
	array(
		'narrow' => true,
		'part'   => fmovie_has_content() ? null : 'faq',
	)
);
get_footer();
