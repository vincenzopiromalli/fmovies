<?php
/**
 * Plugin Name:       FMovies Companion
 * Description:       The parts of the FMovies theme that belong to a plugin: catalogue taxonomies (actors, countries, years...), shortcodes and a lighter page head.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            fr0zen
 * Author URI:        https://fr0zen.store
 * Text Domain:       fmovies-companion
 *
 * @package fmovies-companion
 */

defined( 'ABSPATH' ) || exit;

const FMOVIES_COMPANION = true;

/*
 * Tags WordPress prints in <head> that the site has no use for.
 */
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
remove_action( 'wp_head', 'wp_resource_hints', 2 );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );

/**
 * Catalogue taxonomies: key => label. The keys are also the archive
 * addresses (/years/2003/, /actors/…) and the meta keys the theme reads.
 *
 * @return array<string,string>
 */
function fmovies_companion_taxonomies(): array {
	return array(
		'director' => __( 'Directors', 'fmovies-companion' ),
		'actors'   => __( 'Actors', 'fmovies-companion' ),
		'country'  => __( 'Countries', 'fmovies-companion' ),
		'years'    => __( 'Year', 'fmovies-companion' ),
		'language' => __( 'Language', 'fmovies-companion' ),
		'quality'  => __( 'Quality', 'fmovies-companion' ),
		'networks' => __( 'Networks', 'fmovies-companion' ),
		'creator'  => __( 'Creators', 'fmovies-companion' ),
	);
}

function fmovies_companion_register_taxonomies(): void {
	foreach ( fmovies_companion_taxonomies() as $taxonomy => $label ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		register_taxonomy(
			$taxonomy,
			'post',
			array(
				'hierarchical' => false,
				'label'        => $label,
				'query_var'    => true,
				'rewrite'      => true,
				'show_in_rest' => true,
			)
		);
	}
}
add_action( 'init', 'fmovies_companion_register_taxonomies', 0 );

/**
 * Shortcodes, drawn by the theme: [fmovie_form id="contact|request"],
 * [fmovies_rating], and the names older sites still have in their pages.
 */
function fmovies_companion_shortcodes(): void {
	$shortcodes = array(
		'fmovie_form'    => 'fmovie_form_shortcode',
		'fmovies_rating' => 'fmovie_rating_shortcode',
		'bws-rating'     => 'fmovie_rating_shortcode',
	);

	if ( ! defined( 'WPCF7_VERSION' ) ) {
		$shortcodes['contact-form-7'] = 'fmovie_form_shortcode';
		$shortcodes['contact-form']   = 'fmovie_form_shortcode';
	}

	foreach ( $shortcodes as $tag => $callback ) {
		if ( function_exists( $callback ) ) {
			add_shortcode( $tag, $callback );
		}
	}
}
add_action( 'init', 'fmovies_companion_shortcodes', 20 );

/**
 * The admin bar is shown to administrators only.
 *
 * @param bool $show Whether WordPress would show it.
 */
function fmovies_companion_admin_bar( $show ): bool {
	return current_user_can( 'manage_options' ) && $show;
}
add_filter( 'show_admin_bar', 'fmovies_companion_admin_bar' );

/**
 * New addresses (/actors/…) work right after activation.
 */
function fmovies_companion_activate(): void {
	fmovies_companion_register_taxonomies();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'fmovies_companion_activate' );
