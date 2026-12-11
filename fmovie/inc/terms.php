<?php

defined( 'ABSPATH' ) || exit;

/**
 * Service categories used by the theme. They drive the home page sections
 * and the movie / TV split, and are hidden from the genre lists on the site.
 */
function fmovie_service_categories(): array {
	return array(
		'tv-series'   => 'TV Series',
		'movies'      => 'Movies',
		'slider'      => 'Slider',
		'recommended' => 'Recommended',
		'trending'    => 'Trending',
	);
}

/** Option remembering the ID of each service category: slug key => term ID. */
const FMOVIE_SERVICE_OPTION = 'fmovie_service_terms';

/**
 * ID of a service category, whatever its name, slug or ID on this site.
 *
 * The ID is remembered, so the category can be renamed freely. When that
 * category is gone, its usual slug is tried; with $create it is made again,
 * so the importer always files a movie as a movie and a series as a series.
 *
 * @param string $key    A key of fmovie_service_categories().
 * @param bool   $create Make the category when it is missing.
 * @return int 0 when it does not exist (and $create is false).
 */
function fmovie_service_term_id( string $key, bool $create = false ): int {
	static $found = array();

	$names = fmovie_service_categories();
	if ( ! isset( $names[ $key ] ) ) {
		return 0;
	}
	if ( ! empty( $found[ $key ] ) ) {
		return $found[ $key ];
	}

	$saved = (array) get_option( FMOVIE_SERVICE_OPTION, array() );
	$term  = empty( $saved[ $key ] ) ? null : get_term( (int) $saved[ $key ], 'category' );

	if ( ! $term instanceof WP_Term ) {
		$term = get_term_by( 'slug', $key, 'category' );
	}

	if ( ! $term instanceof WP_Term && $create ) {
		$made = wp_insert_term( $names[ $key ], 'category', array( 'slug' => $key ) );
		$id   = is_wp_error( $made ) ? (int) $made->get_error_data( 'term_exists' ) : (int) $made['term_id'];
		$term = $id ? get_term( $id, 'category' ) : null;
	}

	if ( ! $term instanceof WP_Term ) {
		return 0;
	}

	if ( (int) ( $saved[ $key ] ?? 0 ) !== (int) $term->term_id ) {
		$saved[ $key ] = (int) $term->term_id;
		update_option( FMOVIE_SERVICE_OPTION, $saved );
	}

	$found[ $key ] = (int) $term->term_id;

	return $found[ $key ];
}

/**
 * IDs of service categories that exist, keyed like fmovie_service_categories().
 *
 * @param string[] $keys Keys to look up; all of them when empty.
 * @return array<string,int>
 */
function fmovie_service_term_ids( array $keys = array() ): array {
	$ids = array();

	foreach ( $keys ? $keys : array_keys( fmovie_service_categories() ) as $key ) {
		$id = fmovie_service_term_id( $key );
		if ( $id ) {
			$ids[ $key ] = $id;
		}
	}

	return $ids;
}

/**
 * Creates the missing service categories and remembers all their IDs.
 * Called by fmovie_run_setup().
 */
function fmovie_setup_categories(): void {
	foreach ( array_keys( fmovie_service_categories() ) as $key ) {
		fmovie_service_term_id( $key, true );
	}
}

/**
 * IDs of the categories hidden from the genre lists of the site.
 */
function fmovie_hidden_category_ids(): array {
	return array_values( fmovie_service_term_ids( array( 'tv-series', 'movies', 'slider', 'recommended' ) ) );
}

add_filter( 'get_the_categories', 'fmovie_hide_service_categories' );
function fmovie_hide_service_categories( array $categories ): array {
	if ( is_admin() ) {
		return $categories;
	}

	$service = fmovie_service_term_ids();
	$keep    = array();

	foreach ( $categories as $category ) {
		if ( ! in_array( (int) $category->term_id, $service, true ) ) {
			$keep[] = $category;
		}
	}

	return $keep;
}

/**
 * Tags shown on a title page; the importer keeps no more than these.
 */
const FMOVIE_TAG_LIMIT = 5;

add_filter( 'term_links-post_tag', 'fmovie_limit_tags' );
function fmovie_limit_tags( array $terms ): array {
	return array_slice( $terms, 0, FMOVIE_TAG_LIMIT, true );
}

add_filter( 'get_the_terms', 'fmovie_hide_service_terms', 10, 3 );
function fmovie_hide_service_terms( mixed $terms, int $post_id, string $taxonomy ): mixed {
	if ( is_admin() || 'category' !== $taxonomy || ! is_array( $terms ) ) {
		return $terms;
	}

	$hidden = fmovie_hidden_category_ids();

	foreach ( $terms as $key => $term ) {
		if ( in_array( (int) $term->term_id, $hidden, true ) ) {
			unset( $terms[ $key ] );
		}
	}

	return $terms;
}
