<?php
/**
 * Search suggestions: the titles listed under the search field while typing.
 *
 * assets/js/suggestions.js asks the site for the first matches through the
 * REST route below and prints them.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/** Shortest keyword that gets suggestions. */
const FMOVIE_SUGGESTIONS_MIN_LENGTH = 3;

/**
 * Loads the script and its settings.
 */
function fmovie_suggestions_scripts(): void {
	fmovie_script(
		'suggestions',
		'suggestions',
		'Suggestions',
		array(
			'api'       => rest_url( 'fmovie/suggestions/' ),
			'area'      => '.suggestions',
			'more'      => __( 'View all results', 'fmovie' ),
			'minLength' => FMOVIE_SUGGESTIONS_MIN_LENGTH,
			'noImage'   => get_template_directory_uri() . '/assets/img/noimage.webp',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'fmovie_suggestions_scripts' );

/**
 * Registers GET /wp-json/fmovie/suggestions/?keyword=...
 */
function fmovie_suggestions_route(): void {
	register_rest_route(
		'fmovie',
		'/suggestions/',
		array(
			'methods'             => 'GET',
			'callback'            => 'fmovie_suggestions',
			'permission_callback' => '__return_true',
			'args'                => array(
				'keyword' => array(
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'fmovie_suggestions_route' );

/**
 * Answers with the first five published titles matching the keyword.
 *
 * @param WP_REST_Request $request Request.
 * @return array List of titles; empty when nothing matches.
 */
function fmovie_suggestions( WP_REST_Request $request ): array {
	$keyword = trim( (string) $request['keyword'] );

	if ( mb_strlen( $keyword ) < FMOVIE_SUGGESTIONS_MIN_LENGTH ) {
		return array();
	}

	$query = new WP_Query(
		array(
			's'                   => $keyword,
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 5,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);

	$titles = array();

	foreach ( $query->posts as $post ) {
		$poster = (string) get_post_meta( $post->ID, 'poster_path', true );

		$titles[] = array(
			'id'     => $post->ID,
			'title'  => get_the_title( $post ),
			'type'   => fmovie_is_tv( $post->ID ) ? __( 'TV', 'fmovie' ) : __( 'Movie', 'fmovie' ),
			'url'    => get_permalink( $post ),
			'poster' => '' !== $poster && 'null' !== $poster ? 'https://image.tmdb.org/t/p/w185' . $poster : '',
			'year'   => substr( (string) get_post_meta( $post->ID, 'release_date', true ), 0, 4 ),
			'rating' => substr( (string) get_post_meta( $post->ID, 'vote_average', true ), 0, 3 ),
		);
	}

	return $titles;
}
