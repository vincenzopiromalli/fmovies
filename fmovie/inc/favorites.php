<?php
/**
 * Favorites: titles the visitor bookmarks, kept in their own browser.
 *
 * No account is involved: assets/js/favorites.js stores the list of ids in
 * the browser and, on the Favorites page, asks the site for those titles.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/** Most titles a favorites request may list. */
const FMOVIE_FAVORITES_LIMIT = 300;

/**
 * Loads the script and its settings.
 */
function fmovie_favorites_scripts(): void {
	if ( is_front_page() ) {
		return;
	}

	fmovie_script(
		'favorites',
		'favorites',
		'Favorites',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'text'    => array(
				'add'     => __( 'Favorite', 'fmovie' ),
				'remove'  => __( 'Remove', 'fmovie' ),
				'empty'   => __( "It looks like you haven't added any favorites!", 'fmovie' ),
				'failed'  => __( 'An error occurred, please reload the page.', 'fmovie' ),
				/* translators: %d: number of titles shown. */
				'count'   => __( 'Titles: %d', 'fmovie' ),
				'confirm' => __( 'Remove all your favorites?', 'fmovie' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'fmovie_favorites_scripts' );

/**
 * AJAX: prints the cards of the titles whose ids the browser sends.
 */
function fmovie_favorites_ajax(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- public, read-only list of published titles.
	$ids = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) : array();
	$ids = array_slice( array_unique( $ids ), 0, FMOVIE_FAVORITES_LIMIT );

	if ( $ids ) {
		$query = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post__in'            => $ids,
				'posts_per_page'      => count( $ids ),
				'orderby'             => 'post__in',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/content/content', 'loop', array( 'favorite' => true ) );
		}
	}

	wp_die();
}
add_action( 'wp_ajax_fmovie_favorites', 'fmovie_favorites_ajax' );
add_action( 'wp_ajax_nopriv_fmovie_favorites', 'fmovie_favorites_ajax' );
