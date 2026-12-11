<?php
/**
 * Related titles ("You may also like").
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Random related posts without ORDER BY RAND().
 *
 * ORDER BY RAND() makes MySQL shuffle every matching row on each page view,
 * which gets very slow with thousands of titles. Instead we cache a pool of
 * the latest candidate IDs (same type, sharing a genre) for a few hours and
 * shuffle that pool in PHP.
 *
 * @param int $post_id Current post.
 * @param int $count   How many posts to return.
 * @return WP_Query
 */
function fmovie_related_query( int $post_id, int $count ): WP_Query {
	$type_slug = fmovie_is_tv( $post_id ) ? 'tv-series' : 'movies';
	$hidden    = fmovie_hidden_category_ids();
	$genres    = array_values( array_diff( wp_get_post_categories( $post_id ), $hidden ) );
	sort( $genres );

	$pool = fmovie_related_pool( $type_slug, $genres );
	if ( count( $pool ) <= $count && $genres ) {
		$pool = array_values( array_unique( array_merge( $pool, fmovie_related_pool( $type_slug, array() ) ) ) );
	}

	$pool = array_values( array_diff( $pool, array( (int) $post_id ) ) );
	shuffle( $pool );
	$ids = array_slice( $pool, 0, $count );

	return new WP_Query(
		array(
			'post_type'           => 'post',
			'post__in'            => $ids ?: array( 0 ),
			'orderby'             => 'post__in',
			'posts_per_page'      => $count,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}

/**
 * Cached list of candidate IDs for fmovie_related_query().
 */
function fmovie_related_pool( string $type_slug, array $genres ): array {
	$key  = 'fmovie_rel_' . md5( $type_slug . '|' . implode( ',', $genres ) );
	$pool = get_transient( $key );

	if ( false === $pool ) {
		$tax_query = array(
			array(
				'taxonomy' => 'category',
				'field'    => 'term_id',
				'terms'    => fmovie_service_term_id( $type_slug ) ?: array( 0 ),
			),
		);
		if ( $genres ) {
			$tax_query[]          = array(
				'taxonomy' => 'category',
				'field'    => 'term_id',
				'terms'    => $genres,
			);
			$tax_query['relation'] = 'AND';
		}

		$pool = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'fields'           => 'ids',
				'posts_per_page'   => 200,
				'tax_query'        => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$pool = array_map( 'intval', $pool );
		set_transient( $key, $pool, 6 * HOUR_IN_SECONDS );
	}

	return (array) $pool;
}
