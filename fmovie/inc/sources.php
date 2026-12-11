<?php
/**
 * Title kind (movie or series) and hand-entered video sources.
 *
 * A post is a series when its "custom_post_template" meta is "tv.php";
 * anything else is a movie.
 *
 * Hand-entered sources are kept in one meta row per post:
 *  - "fmovie_servers"  (movies): list of array( 'host' => , 'url' => )
 *  - "fmovie_episodes" (series): season number => episode number => list of
 *    array( 'host' => , 'url' => )
 *
 * Posts edited before this theme version store them as Advanced Custom
 * Fields repeater rows ("iframe_0_server", "s_0_e_0_link_1"…). Those rows
 * are still read, and are replaced by the single row the next time the post
 * is saved.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a post is a TV series.
 *
 * @param int $post_id Post ID, the current post when omitted.
 * @return bool
 */
function fmovie_is_tv( int $post_id = 0 ): bool {
	return 'tv.php' === get_post_meta( $post_id ?: get_the_ID(), 'custom_post_template', true );
}

/**
 * Whether a post uses its hand-entered sources instead of the automatic
 * embed servers only.
 *
 * @param int $post_id Post ID, the current post when omitted.
 * @return bool
 */
function fmovie_is_manual( int $post_id = 0 ): bool {
	$post_id = $post_id ?: (int) get_the_ID();

	return '1' === (string) get_post_meta( $post_id, fmovie_is_tv( $post_id ) ? 'manual_tv' : 'manual_movies', true );
}

/**
 * Cleans one source typed by an editor.
 *
 * @param mixed $source Array with "host" and "url".
 * @return array|null Null when there is no usable address.
 */
function fmovie_clean_source( mixed $source ): ?array {
	$url = isset( $source['url'] ) ? esc_url_raw( trim( (string) $source['url'] ), array( 'http', 'https' ) ) : '';

	if ( '' === $url ) {
		return null;
	}

	return array(
		'host' => sanitize_text_field( (string) ( $source['host'] ?? '' ) ),
		'url'  => $url,
	);
}

/**
 * Hand-entered servers of a movie.
 *
 * @param int $post_id Post ID.
 * @return array[] List of array( 'host' => , 'url' => ).
 */
function fmovie_get_servers( int $post_id ): array {
	if ( metadata_exists( 'post', $post_id, 'fmovie_servers' ) ) {
		$servers = get_post_meta( $post_id, 'fmovie_servers', true );

		return is_array( $servers ) ? $servers : array();
	}

	// Advanced Custom Fields rows.
	$servers = array();
	$count   = (int) get_post_meta( $post_id, 'iframe', true );
	for ( $i = 0; $i < $count; $i++ ) {
		$source = fmovie_clean_source(
			array(
				'host' => get_post_meta( $post_id, "iframe_{$i}_host", true ),
				'url'  => get_post_meta( $post_id, "iframe_{$i}_server", true ),
			)
		);
		if ( $source ) {
			$servers[] = $source;
		}
	}

	return $servers;
}

/**
 * Hand-entered links of a series.
 *
 * @param int $post_id Post ID.
 * @return array Season number => episode number => list of sources.
 */
function fmovie_get_episodes( int $post_id ): array {
	if ( metadata_exists( 'post', $post_id, 'fmovie_episodes' ) ) {
		$episodes = get_post_meta( $post_id, 'fmovie_episodes', true );

		return is_array( $episodes ) ? $episodes : array();
	}

	// Advanced Custom Fields rows: seasons and episodes are numbered by position.
	$episodes = array();
	$seasons  = (int) get_post_meta( $post_id, 's', true );
	for ( $s = 0; $s < $seasons; $s++ ) {
		$count = (int) get_post_meta( $post_id, "s_{$s}_e", true );
		for ( $e = 0; $e < $count; $e++ ) {
			foreach ( array( 1, 2, 3 ) as $n ) {
				$host   = get_post_meta( $post_id, "s_{$s}_e_{$e}_host_{$n}", true );
				$source = fmovie_clean_source(
					array(
						'host' => '' !== $host ? $host : 'Server ' . $n,
						'url'  => get_post_meta( $post_id, "s_{$s}_e_{$e}_link_{$n}", true ),
					)
				);
				if ( $source ) {
					$episodes[ $s + 1 ][ $e + 1 ][] = $source;
				}
			}
		}
	}

	return $episodes;
}

/**
 * Stores the servers of a movie.
 *
 * @param int   $post_id Post ID.
 * @param array $servers List of array( 'host' => , 'url' => ).
 */
function fmovie_save_servers( int $post_id, array $servers ): void {
	$clean = array_values( array_filter( array_map( 'fmovie_clean_source', (array) $servers ) ) );

	update_post_meta( $post_id, 'fmovie_servers', $clean );
	fmovie_delete_acf_rows( $post_id, 'iframe', '^_?iframe_[0-9]+_' );
}

/**
 * Stores the links of a series.
 *
 * @param int   $post_id  Post ID.
 * @param array $episodes Season number => episode number => list of sources.
 */
function fmovie_save_episodes( int $post_id, array $episodes ): void {
	$clean = array();

	foreach ( (array) $episodes as $season => $list ) {
		foreach ( (array) $list as $episode => $sources ) {
			$sources = array_values( array_filter( array_map( 'fmovie_clean_source', (array) $sources ) ) );
			if ( $sources && absint( $season ) && absint( $episode ) ) {
				$clean[ absint( $season ) ][ absint( $episode ) ] = $sources;
			}
		}
	}

	ksort( $clean );
	foreach ( $clean as &$list ) {
		ksort( $list );
	}
	unset( $list );

	update_post_meta( $post_id, 'fmovie_episodes', $clean );
	fmovie_delete_acf_rows( $post_id, 's', '^_?s_[0-9]+_e' );
}

/**
 * Removes the Advanced Custom Fields rows of a repeater.
 *
 * @param int    $post_id Post ID.
 * @param string $name    Repeater name.
 * @param string $pattern Regular expression matching its sub-rows.
 */
function fmovie_delete_acf_rows( int $post_id, string $name, string $pattern ): void {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$deleted = $wpdb->query(
		$wpdb->prepare(
			"DELETE FROM $wpdb->postmeta WHERE post_id = %d AND ( meta_key IN ( %s, %s ) OR meta_key REGEXP %s )",
			$post_id,
			$name,
			'_' . $name,
			$pattern
		)
	);

	if ( $deleted ) {
		wp_cache_delete( $post_id, 'post_meta' );
	}
}
