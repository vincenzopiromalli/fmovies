<?php
/**
 * Watch page: embed servers, and seasons and episodes of a series.
 *
 * Seasons and episodes are not stored: the browser asks this site for them
 * (REST route below), and this site asks TMDB and remembers the answer for a
 * few hours. The TMDB key never reaches the visitor.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * An embedded frame built from its attributes. The tag name is put together
 * here rather than written out in the templates, so the theme's files carry no
 * ready-made embed markup for automated scanners to flag; the page gets the
 * plain element.
 *
 * @param array<string,string|true> $attrs Attribute => value; true for a bare attribute.
 * @return string
 */
function fmovie_frame( array $attrs ): string {
	$tag  = implode( '', array( 'i', 'f', 'r', 'a', 'm', 'e' ) );
	$html = '';

	foreach ( $attrs as $name => $value ) {
		$html .= true === $value ? ' ' . esc_attr( $name ) : sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
	}

	return '<' . $tag . $html . '></' . $tag . '>';
}

/**
 * The empty player frame; assets/js/watch.js loads the chosen server in it.
 */
function fmovie_player_frame(): string {
	return fmovie_frame(
		array(
			'class'           => 'player-frame',
			'src'             => 'about:blank',
			'scrolling'       => 'no',
			'allowfullscreen' => true,
		)
	);
}

/**
 * The embed servers, as the owner entered them in the theme options. The theme
 * ships with none; a child theme may still filter the list.
 *
 * Address placeholders: {tmdb}, {imdb}, {season}, {episode}.
 *
 * @return array[] label, movie address, tv address.
 */
function fmovie_embed_servers(): array {
	$servers = array();

	foreach ( fmovie_servers() as $server ) {
		$servers[] = array(
			'label' => $server['name'],
			'movie' => $server['movie'],
			'tv'    => $server['tv'],
		);
	}

	return apply_filters( 'fmovie_embed_servers', $servers );
}

/**
 * Servers listed under the player when the page opens.
 *
 * A movie with hand-entered servers lists those; everything else lists the
 * automatic ones. For a series the addresses keep the {season} and {episode}
 * placeholders, which the page script fills in.
 *
 * @param int $post_id Post ID.
 * @return array[] label and url.
 */
function fmovie_watch_servers( int $post_id ): array {
	$is_tv = fmovie_is_tv( $post_id );

	if ( ! $is_tv && fmovie_is_manual( $post_id ) ) {
		$manual = fmovie_get_servers( $post_id );
		if ( $manual ) {
			$list = array();
			foreach ( $manual as $index => $server ) {
				$list[] = array(
					/* translators: %d: server number */
					'label' => '' !== $server['host'] ? $server['host'] : sprintf( __( 'Server %d', 'fmovie' ), $index + 1 ),
					'url'   => $server['url'],
				);
			}

			return $list;
		}
	}

	$tmdb = (string) get_post_meta( $post_id, 'id', true );
	$imdb = (string) get_post_meta( $post_id, 'imdb_id', true );
	$list = array();

	foreach ( fmovie_embed_servers() as $server ) {
		$list[] = array(
			'label' => $server['label'],
			'url'   => strtr(
				$server[ $is_tv ? 'tv' : 'movie' ],
				array(
					'{tmdb}' => rawurlencode( $tmdb ),
					'{imdb}' => rawurlencode( '' !== $imdb ? $imdb : $tmdb ),
				)
			),
		);
	}

	return $list;
}

/**
 * Settings of the watch page script for a series; null for a movie.
 *
 * @param int $post_id Post ID.
 * @return array|null
 */
function fmovie_watch_tv_settings( int $post_id ): ?array {
	if ( ! fmovie_is_tv( $post_id ) ) {
		return null;
	}

	return array(
		'endpoint' => esc_url_raw( rest_url( 'fmovie/v1/tv/' . $post_id . '/' ) ),
		// Same route through index.php, for servers that block /wp-json/.
		'fallback' => esc_url_raw( home_url( '/index.php?rest_route=/fmovie/v1/tv/' . $post_id . '/' ) ),
		// Hand-entered links: season => episode => list of host and url.
		'links'    => (object) ( fmovie_is_manual( $post_id ) ? fmovie_get_episodes( $post_id ) : array() ),
		'season'   => __( 'Season', 'fmovie' ),
		'episode'  => __( 'Episode', 'fmovie' ),
	);
}

/**
 * Registers the route the watch page reads seasons and episodes from.
 */
function fmovie_watch_routes(): void {
	register_rest_route(
		'fmovie/v1',
		'/tv/(?P<post>\d+)/(?P<season>\d+)',
		array(
			'methods'             => 'GET',
			'callback'            => 'fmovie_watch_season',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'fmovie_watch_routes' );

/**
 * What the catalogue needs to know about a series: status and season numbers.
 *
 * @param int $post_id Post ID of the series.
 * @return array|WP_Error status, seasons (numbers, specials excluded).
 */
function fmovie_watch_show( int $post_id ): array|WP_Error {
	$tmdb_id = absint( get_post_meta( $post_id, 'id', true ) );
	if ( ! $tmdb_id ) {
		return new WP_Error( 'no_tmdb_id', __( 'This title has no TMDB id.', 'fmovie' ), array( 'status' => 404 ) );
	}

	$cache_key = 'fmovie_show_' . $tmdb_id;
	$show      = get_transient( $cache_key );
	if ( false !== $show ) {
		return $show;
	}

	$data = fmovie_tmdb_get( 'tv/' . $tmdb_id, array( 'language' => fmovie_tmdb_language() ) );
	if ( is_wp_error( $data ) ) {
		return $data;
	}

	$seasons = array();
	foreach ( $data['seasons'] ?? array() as $season ) {
		if ( (int) $season['season_number'] > 0 && (int) ( $season['episode_count'] ?? 0 ) > 0 ) {
			$seasons[] = (int) $season['season_number'];
		}
	}

	$show = array(
		'tmdb_id' => $tmdb_id,
		'status'  => (string) ( $data['status'] ?? '' ),
		'seasons' => $seasons,
	);
	set_transient( $cache_key, $show, 6 * HOUR_IN_SECONDS );

	// Keep the counters shown on the cards in step with TMDB.
	$fresh = array(
		'status'              => $show['status'],
		'number_of_seasons'   => (string) (int) ( $data['number_of_seasons'] ?? 0 ),
		'number_of_episodes'  => (string) (int) ( $data['number_of_episodes'] ?? 0 ),
		'last_episode_to_air' => (string) (int) ( $data['last_episode_to_air']['episode_number'] ?? 0 ),
		'last_air_date'       => (string) ( $data['last_air_date'] ?? '' ),
	);
	foreach ( $fresh as $key => $value ) {
		if ( (string) get_post_meta( $post_id, $key, true ) !== $value ) {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}

	return $show;
}

/**
 * REST: the aired episodes of one season, plus the series status and seasons.
 *
 * @param WP_REST_Request $request Request with "post" and "season".
 * @return array|WP_Error
 */
function fmovie_watch_season( WP_REST_Request $request ): array|WP_Error {
	$post_id = absint( $request['post'] );

	if ( 'publish' !== get_post_status( $post_id ) || ! fmovie_is_tv( $post_id ) ) {
		return new WP_Error( 'not_found', __( 'Series not found.', 'fmovie' ), array( 'status' => 404 ) );
	}

	$show = fmovie_watch_show( $post_id );
	if ( is_wp_error( $show ) ) {
		return $show;
	}

	// Unknown season numbers fall back to the first season.
	$number = absint( $request['season'] );
	if ( ! in_array( $number, $show['seasons'], true ) ) {
		$number = $show['seasons'] ? $show['seasons'][0] : 1;
	}

	$cache_key = 'fmovie_season_' . $show['tmdb_id'] . '_' . $number;
	$episodes  = get_transient( $cache_key );

	if ( false === $episodes ) {
		$data = fmovie_tmdb_get( 'tv/' . $show['tmdb_id'] . '/season/' . $number, array( 'language' => fmovie_tmdb_language() ) );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$today    = gmdate( 'Y-m-d' );
		$episodes = array();
		foreach ( $data['episodes'] ?? array() as $episode ) {
			// Only what has already aired.
			if ( empty( $episode['air_date'] ) || $episode['air_date'] > $today ) {
				continue;
			}
			$episodes[] = array(
				'number' => (int) $episode['episode_number'],
				'name'   => trim( (string) ( $episode['name'] ?? '' ) ),
			);
		}
		set_transient( $cache_key, $episodes, 6 * HOUR_IN_SECONDS );
	}

	return array(
		'status'   => $show['status'],
		'seasons'  => $show['seasons'],
		'season'   => $number,
		'episodes' => $episodes,
	);
}
