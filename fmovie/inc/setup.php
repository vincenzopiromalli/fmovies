<?php
/**
 * Theme features, menus and the one-time setup.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

// Bump to run fmovie_run_setup() once more on the next request.
const FMOVIE_SETUP_VERSION = '12';

function fmovie_setup(): void {
	load_theme_textdomain( 'fmovie', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'html5', array( 'search-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-logo',
		array(
			'width'                => 116,
			'height'               => 33,
			'flex-width'           => true,
			'flex-height'          => true,
			'unlink-homepage-logo' => false,
		)
	);

	add_image_size( 'cover', 1920, 1080, true );
	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'header'       => __( 'Header', 'fmovie' ),
			'footer_left'  => __( 'Footer Left', 'fmovie' ),
			'footer_right' => __( 'Footer Right', 'fmovie' ),
		)
	);
}
add_action( 'after_setup_theme', 'fmovie_setup' );

/**
 * Permalinks, service categories, pages, default options and the rating
 * table. Runs when the theme is activated and when FMOVIE_SETUP_VERSION
 * changes.
 */
function fmovie_run_setup(): void {
	global $wp_rewrite;

	if ( '/%postname%/' !== get_option( 'permalink_structure' ) ) {
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}
	if ( (int) get_option( 'posts_per_page' ) < 21 ) {
		update_option( 'posts_per_page', 21 );
	}

	fmovie_setup_categories();
	fmovie_link_genres();
	fmovie_install_once( fmovie_install_pages() );
	fmovie_install_restore_widgets();
	fmovie_options_install();
	fmovie_rating_install();
	fmovie_views_install();
	fmovie_setup_single_rated();
	fmovie_sync_all_posters();

	flush_rewrite_rules();
	update_option( 'fmovie_setup_version', FMOVIE_SETUP_VERSION );
}
add_action( 'after_switch_theme', 'fmovie_run_setup' );

function fmovie_maybe_run_setup(): void {
	if ( FMOVIE_SETUP_VERSION !== get_option( 'fmovie_setup_version' ) ) {
		fmovie_run_setup();
	}
}
add_action( 'init', 'fmovie_maybe_run_setup', 99 );

/**
 * Leaves one "Rated" value per title: older versions added a row at every
 * save. The newest real rating wins; "NR" stays only when nothing is better.
 */
function fmovie_setup_single_rated(): void {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$post_ids = $wpdb->get_col( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = 'Rated' GROUP BY post_id HAVING COUNT(*) > 1" );

	foreach ( $post_ids as $post_id ) {
		$values = array_filter( array_map( 'trim', get_post_meta( $post_id, 'Rated' ) ), 'strlen' );
		$real   = array_diff( $values, array( 'NR' ) );
		$keep   = $real ? end( $real ) : ( $values ? end( $values ) : '' );

		delete_post_meta( $post_id, 'Rated' );
		add_post_meta( $post_id, 'Rated', $keep, true );
	}
}

function fmovie_logo_class( string $html ): string {
	return str_replace( 'custom-logo-link', 'logo', $html );
}
add_filter( 'get_custom_logo', 'fmovie_logo_class' );

/**
 * The logo is never wider than 150px, so browsers can pick a small file.
 *
 * @param array $attributes Attributes of the logo image.
 * @return array
 */
function fmovie_logo_sizes( $attributes ): array {
	$attributes          = (array) $attributes;
	$attributes['sizes'] = '150px';

	return $attributes;
}
add_filter( 'get_custom_logo_image_attributes', 'fmovie_logo_sizes' );

function fmovie_content_tables( string $content ): string {
	return str_replace( '<table>', '<table class="table table-bordered table-hover table-striped table-responsive">', $content );
}
add_filter( 'the_content', 'fmovie_content_tables' );

/**
 * Author archives are not part of the site: asking for one by number
 * (?author=1) would only reveal user names.
 */
function fmovie_block_author_scan(): void {
	if ( ! is_admin() && isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		status_header( 404 );
		exit;
	}
}
add_action( 'init', 'fmovie_block_author_scan' );

/**
 * Credits line of the footer, unless switched off in the settings.
 */
function fmovie_site_info(): void {
	if ( 2 === (int) get_option( 'admin_credit', 1 ) ) {
		return;
	}
	printf(
		'<a href="https://wordpress.org/">%s</a><span class="sep"> | </span>%s (%s)',
		esc_html__( 'Proudly powered by WordPress', 'fmovie' ),
		sprintf(
			/* translators: 1: theme name, 2: theme author. */
			esc_html__( 'Theme: %1$s by %2$s.', 'fmovie' ),
			'<a class="text-primary" href="https://github.com/vincenzopiromalli/fmovies">FMovies WordPress Theme</a>',
			'<a class="text-primary" href="https://fr0zen.store">fr0zen</a>'
		),
		/* translators: %s: theme version. */
		esc_html( sprintf( __( 'Version: %s', 'fmovie' ), FMOVIE_VERSION ) )
	);
}
