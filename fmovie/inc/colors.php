<?php
/**
 * Colour schemes, chosen in the theme options.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

const FMOVIE_COLORS = array(
	'green'  => '#00acc1',
	'blue'   => '#2e7bcf',
	'black'  => '#626060',
	'red'    => '#e50914',
	'purple' => '#5a2e98',
	'cherry' => '#e1216d',
	'pink'   => '#e83e8c',
	'yellow' => '#fcc409',
	'orange' => '#fd7e14',
	'light'  => '#3e8afa',
);

/**
 * Name of a colour scheme, for the settings page.
 */
function fmovie_color_name( string $scheme ): string {
	$names = array(
		'green'  => __( 'Default', 'fmovie' ),
		'blue'   => __( 'Blue', 'fmovie' ),
		'black'  => __( 'Grey', 'fmovie' ),
		'red'    => __( 'Red', 'fmovie' ),
		'purple' => __( 'Purple', 'fmovie' ),
		'cherry' => __( 'Cherry', 'fmovie' ),
		'pink'   => __( 'Pink', 'fmovie' ),
		'yellow' => __( 'Yellow', 'fmovie' ),
		'orange' => __( 'Orange', 'fmovie' ),
		'light'  => __( 'Light blue', 'fmovie' ),
	);

	return $names[ $scheme ] ?? $scheme;
}

function fmovie_color_scheme(): string {
	$scheme = (string) get_option( 'admin_color_style' );

	return isset( FMOVIE_COLORS[ $scheme ] ) ? $scheme : 'green';
}

function fmovie_primary_color(): string {
	return FMOVIE_COLORS[ fmovie_color_scheme() ];
}

function fmovie_color_styles(): void {
	$yellow = 'yellow' === fmovie_color_scheme();

	wp_add_inline_style(
		'style',
		sprintf(
			':root { --primary: %s !important; --secondary: %s; --nero: %s; }',
			fmovie_primary_color(),
			$yellow ? '#020916 !important' : '#0f0f0f',
			$yellow ? '#040e1e' : '#181818'
		)
	);

	if ( $yellow ) {
		wp_enqueue_style( 'fmovie-yellow', get_template_directory_uri() . '/assets/css/yellow.css', array( 'style' ), FMOVIE_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'fmovie_color_styles', 20 );
