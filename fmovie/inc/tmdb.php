<?php
/**
 * TMDB client and catalogue import.
 *
 * Everything that turns a TMDB title into a WordPress post lives here, and is
 * shared by the importer page, by the "fetch" box of the post editor and by
 * the season/episode list of the watch page.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * TMDB API key from the theme settings.
 */
function fmovie_tmdb_key(): string {
	return defined( 'APIKEY' ) && APIKEY ? (string) APIKEY : '';
}

/**
 * Language of the imported texts, e.g. "en-US".
 */
function fmovie_tmdb_language(): string {
	return defined( 'APILANGUAGE' ) && APILANGUAGE ? APILANGUAGE : 'en-US';
}

/**
 * Calls the TMDB API.
 *
 * @param string $path Endpoint, e.g. "movie/603".
 * @param array  $args Query arguments; empty ones are dropped.
 * @param int    $ttl  Seconds to keep the answer in a transient, 0 for no cache.
 * @return array|WP_Error Decoded answer.
 */
function fmovie_tmdb_get( $path, $args = array(), $ttl = 0 ) {
	$args = array_filter(
		$args,
		static function ( $value ) {
			return null !== $value && '' !== $value;
		}
	);

	$cache_key = 'fmovie_tmdb_' . md5( $path . '?' . wp_json_encode( $args ) );
	if ( $ttl ) {
		$cached = get_transient( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}
	}

	$args['api_key'] = fmovie_tmdb_key();
	if ( '' === $args['api_key'] ) {
		return new WP_Error( 'tmdb_no_key', __( 'Add your TMDB API key in FMovies > Settings.', 'fmovie' ) );
	}

	$response = wp_remote_get(
		'https://api.themoviedb.org/3/' . ltrim( $path, '/' ) . '?' . http_build_query( $args ),
		array( 'timeout' => 15 )
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'tmdb_unreachable', __( 'TMDB could not be reached, try again in a moment.', 'fmovie' ) );
	}

	$code = wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( 200 !== $code || ! is_array( $data ) ) {
		if ( 429 === $code ) {
			return new WP_Error( 'tmdb_busy', __( 'TMDB is receiving too many requests, try again in a moment.', 'fmovie' ) );
		}
		$reason = is_array( $data ) && ! empty( $data['status_message'] ) ? $data['status_message'] : 'HTTP ' . $code;

		/* translators: %s: error reported by TMDB */
		return new WP_Error( 'tmdb_error', sprintf( __( 'TMDB answered: %s', 'fmovie' ), $reason ) );
	}

	if ( $ttl ) {
		set_transient( $cache_key, $data, $ttl );
	}

	return $data;
}

/*
 * -------------------------------------------------------------------------
 * Listings (importer page)
 * -------------------------------------------------------------------------
 */

/**
 * Listing modes of the importer: slug => label, endpoint and fixed arguments.
 *
 * @param string $type "movie" or "tv".
 * @return array<string,array>
 */
function fmovie_tmdb_modes( string $type ): array {
	$anime = array(
		'sort_by'                => 'popularity.desc',
		'with_genres'            => 16,
		'with_keywords'          => 210024,
		'with_original_language' => 'ja',
	);

	if ( 'tv' === $type ) {
		return array(
			'search'   => array( 'label' => __( 'Search', 'fmovie' ), 'path' => 'search/tv' ),
			'popular'  => array( 'label' => __( 'Popular', 'fmovie' ), 'path' => 'tv/popular' ),
			'top'      => array( 'label' => __( 'Top Rated', 'fmovie' ), 'path' => 'tv/top_rated' ),
			'air'      => array( 'label' => __( 'On the air', 'fmovie' ), 'path' => 'tv/on_the_air' ),
			'anime'    => array( 'label' => __( 'Anime', 'fmovie' ), 'path' => 'discover/tv', 'args' => $anime ),
			'discover' => array( 'label' => __( 'Discover', 'fmovie' ), 'path' => 'discover/tv' ),
		);
	}

	return array(
		'search'   => array( 'label' => __( 'Search', 'fmovie' ), 'path' => 'search/movie' ),
		'popular'  => array( 'label' => __( 'Popular', 'fmovie' ), 'path' => 'movie/popular' ),
		'top'      => array( 'label' => __( 'Top Rated', 'fmovie' ), 'path' => 'movie/top_rated' ),
		'upcoming' => array( 'label' => __( 'Upcoming', 'fmovie' ), 'path' => 'movie/upcoming' ),
		'playing'  => array( 'label' => __( 'Now Playing', 'fmovie' ), 'path' => 'movie/now_playing' ),
		'anime'    => array( 'label' => __( 'Anime', 'fmovie' ), 'path' => 'discover/movie', 'args' => $anime ),
		'discover' => array( 'label' => __( 'Discover', 'fmovie' ), 'path' => 'discover/movie' ),
	);
}

/**
 * One page of TMDB titles for the importer grid.
 *
 * @param string $type   "movie" or "tv".
 * @param string $mode   One of the fmovie_tmdb_modes() slugs.
 * @param array  $params query, year, sort, genre, page.
 * @return array|WP_Error page, total_pages, total_results and results
 *                        (id, title, year, poster, post_id).
 */
function fmovie_tmdb_list( string $type, string $mode, array $params ): array|WP_Error {
	$type  = 'tv' === $type ? 'tv' : 'movie';
	$modes = fmovie_tmdb_modes( $type );

	if ( ! isset( $modes[ $mode ] ) ) {
		return new WP_Error( 'bad_mode', __( 'Unknown listing.', 'fmovie' ) );
	}

	$args = array(
		'language' => fmovie_tmdb_language(),
		'page'     => max( 1, min( 500, (int) ( $params['page'] ?? 1 ) ) ),
	);

	if ( 'search' === $mode ) {
		$args['query'] = trim( (string) ( $params['query'] ?? '' ) );
		if ( '' === $args['query'] ) {
			return new WP_Error( 'no_query', __( 'Type a title to search for.', 'fmovie' ) );
		}
	} elseif ( 'discover' === $mode ) {
		$args['sort_by']     = (string) ( $params['sort'] ?? 'popularity.desc' );
		$args['with_genres'] = (int) ( $params['genre'] ?? 0 ) ?: '';
		$args[ 'tv' === $type ? 'first_air_date_year' : 'primary_release_year' ] = (int) ( $params['year'] ?? 0 ) ?: '';
	}

	$data = fmovie_tmdb_get( $modes[ $mode ]['path'], $args + ( $modes[ $mode ]['args'] ?? array() ), 10 * MINUTE_IN_SECONDS );
	if ( is_wp_error( $data ) ) {
		return $data;
	}

	$results = array();
	foreach ( $data['results'] ?? array() as $item ) {
		if ( empty( $item['poster_path'] ) ) {
			continue;
		}
		$date      = (string) ( $item[ 'tv' === $type ? 'first_air_date' : 'release_date' ] ?? '' );
		$results[] = array(
			'id'     => (int) $item['id'],
			'title'  => (string) ( $item[ 'tv' === $type ? 'name' : 'title' ] ?? '' ),
			'year'   => substr( $date, 0, 4 ),
			'poster' => 'https://image.tmdb.org/t/p/w154' . $item['poster_path'],
		);
	}

	// Mark the titles that are already in the catalogue.
	$existing = fmovie_find_titles( $type, wp_list_pluck( $results, 'id' ) );
	foreach ( $results as &$result ) {
		$result['post_id'] = $existing[ $result['id'] ] ?? 0;
	}
	unset( $result );

	return array(
		'page'          => (int) ( $data['page'] ?? 1 ),
		'total_pages'   => min( 500, (int) ( $data['total_pages'] ?? 1 ) ),
		'total_results' => (int) ( $data['total_results'] ?? 0 ),
		'results'       => $results,
	);
}

/**
 * Finds the posts that already hold the given TMDB titles.
 *
 * Titles are matched by TMDB id and kind, not by name, so remakes and a film
 * and a series with the same name can live side by side.
 *
 * @param string $type     "movie" or "tv".
 * @param int[]  $tmdb_ids TMDB ids.
 * @return array<int,int> TMDB id => post ID.
 */
function fmovie_find_titles( string $type, array $tmdb_ids ): array {
	global $wpdb;

	$tmdb_ids = array_filter( array_map( 'absint', (array) $tmdb_ids ) );
	if ( ! $tmdb_ids ) {
		return array();
	}

	$kind = 'tv' === $type
		? "kind.meta_value = 'tv.php'"
		: "( kind.meta_value IS NULL OR kind.meta_value <> 'tv.php' )";
	$in   = implode( ',', array_fill( 0, count( $tmdb_ids ), '%s' ) );

	// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT tmdb.meta_value AS tmdb_id, tmdb.post_id
			FROM $wpdb->postmeta tmdb
			INNER JOIN $wpdb->posts p ON p.ID = tmdb.post_id
			LEFT JOIN $wpdb->postmeta kind ON kind.post_id = tmdb.post_id AND kind.meta_key = 'custom_post_template'
			WHERE tmdb.meta_key = 'id' AND tmdb.meta_value IN ($in)
			AND p.post_type = 'post' AND p.post_status NOT IN ( 'trash', 'auto-draft' )
			AND $kind",
			array_map( 'strval', $tmdb_ids )
		)
	);
	// phpcs:enable

	$found = array();
	foreach ( $rows as $row ) {
		$found[ (int) $row->tmdb_id ] = (int) $row->post_id;
	}

	return $found;
}

/*
 * -------------------------------------------------------------------------
 * One title, in the shape the catalogue stores it
 * -------------------------------------------------------------------------
 */

/**
 * Fetches a title and returns the data a post needs.
 *
 * @param string $type    "movie" or "tv".
 * @param string $tmdb_id TMDB id; for movies an IMDb id ("tt…") works too.
 * @return array|WP_Error type, tmdb_id, title, overview, genres (names),
 *                        meta (key => value) and terms (taxonomy => names).
 */
function fmovie_tmdb_title( string $type, int|string $tmdb_id ): array|WP_Error {
	$type     = 'tv' === $type ? 'tv' : 'movie';
	$tmdb_id  = preg_replace( '/[^a-z0-9]/i', '', (string) $tmdb_id );
	$language = fmovie_tmdb_language();

	if ( '' === $tmdb_id ) {
		return new WP_Error( 'no_id', __( 'Enter a TMDB id.', 'fmovie' ) );
	}

	$data = fmovie_tmdb_get(
		$type . '/' . $tmdb_id,
		array(
			'language'               => $language,
			'include_video_language' => substr( $language, 0, 2 ) . ',en,null',
			'append_to_response'     => 'tv' === $type
				? 'credits,keywords,content_ratings,external_ids,videos'
				: 'credits,keywords,release_dates,videos',
		)
	);
	if ( is_wp_error( $data ) ) {
		return $data;
	}

	return 'tv' === $type ? fmovie_tmdb_shape_tv( $data ) : fmovie_tmdb_shape_movie( $data );
}

/**
 * Names of a list of TMDB records.
 *
 * @param array $records Records with a "name" key.
 * @param int   $limit   Keep at most this many, 0 for all.
 * @return string[]
 */
function fmovie_tmdb_names( array $records, int $limit = 0 ): array {
	$names = array_values( array_filter( array_map( 'trim', wp_list_pluck( (array) $records, 'name' ) ) ) );

	return $limit ? array_slice( $names, 0, $limit ) : $names;
}

/**
 * Genres of a TMDB title: id and name of each.
 *
 * The two combined TV genres are filed under the movie genres, as the
 * catalogue always did.
 *
 * @param array $records TMDB "genres".
 * @return array<int,array{id:int,name:string}>
 */
function fmovie_tmdb_genres( array $records ): array {
	$combined = array(
		10759 => array( 28, 'Action' ),
		10765 => array( 878, 'Science Fiction' ),
	);
	$genres   = array();

	foreach ( $records as $record ) {
		$id   = (int) ( $record['id'] ?? 0 );
		$name = trim( (string) ( $record['name'] ?? '' ) );
		if ( isset( $combined[ $id ] ) ) {
			list( $id, $name ) = $combined[ $id ];
		}
		if ( '' !== $name ) {
			$genres[ $id ?: $name ] = array( 'id' => $id, 'name' => $name );
		}
	}

	return array_values( $genres );
}

/**
 * YouTube key of the best video: a trailer when there is one.
 *
 * @param array $videos TMDB "videos.results".
 * @return string
 */
function fmovie_tmdb_trailer( mixed $videos ): string {
	$fallback = '';

	foreach ( (array) $videos as $video ) {
		if ( 'YouTube' !== ( $video['site'] ?? '' ) || empty( $video['key'] ) ) {
			continue;
		}
		if ( 'Trailer' === ( $video['type'] ?? '' ) ) {
			return (string) $video['key'];
		}
		$fallback = $fallback ?: (string) $video['key'];
	}

	return $fallback;
}

/**
 * Fields movies and series have in common.
 *
 * @param array $data TMDB details.
 * @return array
 */
function fmovie_tmdb_shape_common( array $data ): array {
	$country = (string) ( $data['production_countries'][0]['name'] ?? '' );
	$country = str_replace( array( 'United Kingdom', 'United States of America' ), array( 'UK', 'United States' ), $country );

	return array(
		'tmdb_id'  => (int) $data['id'],
		'overview' => trim( (string) ( $data['overview'] ?? '' ) ),
		'meta'     => array(
			'id'                   => (string) $data['id'],
			// One decimal, cut and not rounded, as the catalogue always stored it.
			'vote_average'         => substr( (string) ( $data['vote_average'] ?? '0' ), 0, 3 ),
			'vote_count'           => (string) (int) ( $data['vote_count'] ?? 0 ),
			'popularity'           => (string) ( $data['popularity'] ?? '' ),
			'poster_path'          => (string) ( $data['poster_path'] ?? '' ),
			'backdrop_path'        => (string) ( $data['backdrop_path'] ?? '' ),
			'tagline'              => (string) ( $data['tagline'] ?? '' ),
			'youtube_id'           => fmovie_tmdb_trailer( $data['videos']['results'] ?? array() ),
			'production_companies' => (string) ( $data['production_companies'][0]['name'] ?? '' ),
			'homepage'             => (string) ( $data['homepage'] ?? '' ),
			'status'               => (string) ( $data['status'] ?? '' ),
		),
		'terms'    => array(
			'actors'   => fmovie_tmdb_names( $data['credits']['cast'] ?? array(), 3 ),
			'country'  => $country ? array( $country ) : array(),
			'language' => empty( $data['original_language'] ) ? array() : array( strtoupper( $data['original_language'] ) ),
			'quality'  => array( 'HD' ),
		),
	);
}

/**
 * Shapes TMDB movie details.
 *
 * @param array $data TMDB details with credits, keywords, release_dates, videos.
 * @return array
 */
function fmovie_tmdb_shape_movie( array $data ): array {
	$title = fmovie_tmdb_shape_common( $data );
	$date  = (string) ( $data['release_date'] ?? '' );
	$year  = substr( $date, 0, 4 );

	// US certification: the first release that carries one.
	$rated = '';
	foreach ( $data['release_dates']['results'] ?? array() as $country ) {
		if ( 'US' !== ( $country['iso_3166_1'] ?? '' ) ) {
			continue;
		}
		foreach ( $country['release_dates'] ?? array() as $release ) {
			if ( '' !== trim( (string) ( $release['certification'] ?? '' ) ) ) {
				$rated = trim( $release['certification'] );
				break 2;
			}
		}
	}

	$directors = array();
	foreach ( $data['credits']['crew'] ?? array() as $member ) {
		if ( 'Director' === ( $member['job'] ?? '' ) ) {
			$directors[] = $member;
		}
	}

	$title['type']   = 'movie';
	$title['title']  = trim( (string) ( $data['title'] ?? '' ) );
	$title['genres'] = fmovie_tmdb_genres( $data['genres'] ?? array() );
	$title['meta']  += array(
		'custom_post_template' => 'default',
		'imdb_id'              => trim( (string) ( $data['imdb_id'] ?? '' ) ),
		'Runtime'              => empty( $data['runtime'] ) ? '' : (int) $data['runtime'] . ' min',
		'Rated'                => $rated,
		'release_date'         => $year,
		'movie_date'           => $date,
		'original_title'       => (string) ( $data['original_title'] ?? '' ),
		'budget'               => (string) (int) ( $data['budget'] ?? 0 ),
		'revenue'              => (string) (int) ( $data['revenue'] ?? 0 ),
	);
	$title['terms'] += array(
		'director' => fmovie_tmdb_names( $directors ),
		'years'    => $year ? array( $year ) : array(),
		'post_tag' => fmovie_tmdb_names( $data['keywords']['keywords'] ?? array(), FMOVIE_TAG_LIMIT ),
	);

	return $title;
}

/**
 * Shapes TMDB series details.
 *
 * @param array $data TMDB details with credits, keywords, content_ratings,
 *                    external_ids, videos.
 * @return array
 */
function fmovie_tmdb_shape_tv( array $data ): array {
	$title = fmovie_tmdb_shape_common( $data );
	$date  = (string) ( $data['first_air_date'] ?? '' );
	$year  = substr( $date, 0, 4 );

	$rated = '';
	foreach ( $data['content_ratings']['results'] ?? array() as $rating ) {
		if ( 'US' === ( $rating['iso_3166_1'] ?? '' ) && '' !== trim( (string) ( $rating['rating'] ?? '' ) ) ) {
			$rated = trim( $rating['rating'] );
			break;
		}
	}

	$creator = fmovie_tmdb_names( $data['created_by'] ?? array(), 1 );

	$title['type']   = 'tv';
	$title['title']  = trim( (string) ( $data['name'] ?? '' ) );
	$title['genres'] = fmovie_tmdb_genres( $data['genres'] ?? array() );
	$title['meta']  += array(
		'custom_post_template' => 'tv.php',
		'imdb_id'              => trim( (string) ( $data['external_ids']['imdb_id'] ?? '' ) ),
		'Runtime'              => empty( $data['episode_run_time'][0] ) ? '' : (int) $data['episode_run_time'][0] . ' min',
		'Rated'                => $rated,
		'release_date'         => $year,
		'first_air_date'       => $date,
		'last_air_date'        => (string) ( $data['last_air_date'] ?? '' ),
		'original_name'        => (string) ( $data['original_name'] ?? '' ),
		'number_of_seasons'    => (string) (int) ( $data['number_of_seasons'] ?? 0 ),
		'number_of_episodes'   => (string) (int) ( $data['number_of_episodes'] ?? 0 ),
		'last_episode_to_air'  => (string) (int) ( $data['last_episode_to_air']['episode_number'] ?? 0 ),
	);
	$title['terms'] += array(
		// On series the "director" archive lists the creator.
		'director' => $creator,
		'creator'  => $creator,
		'networks' => fmovie_tmdb_names( $data['networks'] ?? array(), 1 ),
		'years'    => $year ? array( $year ) : array(),
		'post_tag' => fmovie_tmdb_names( $data['keywords']['results'] ?? array(), FMOVIE_TAG_LIMIT ),
	);

	return $title;
}

/*
 * -------------------------------------------------------------------------
 * Import
 * -------------------------------------------------------------------------
 */

/** Term meta holding the TMDB id of a genre category. */
const FMOVIE_GENRE_META = 'fmovie_tmdb_genre';

/**
 * Category IDs for a list of genres, creating the missing ones.
 *
 * A genre category is found by the TMDB id it was linked to, so it can be
 * renamed or given another address without the importer making a copy.
 * Categories made before the link are found by address or name, then linked.
 *
 * @param array $genres Items of fmovie_tmdb_genres(), or plain names.
 * @return int[]
 */
function fmovie_genre_categories( array $genres ): array {
	$ids     = array();
	$service = fmovie_service_term_ids();

	foreach ( $genres as $genre ) {
		$tmdb = is_array( $genre ) ? (int) ( $genre['id'] ?? 0 ) : 0;
		$name = trim( (string) ( is_array( $genre ) ? ( $genre['name'] ?? '' ) : $genre ) );
		$id   = 0;

		if ( $tmdb ) {
			$linked = get_terms(
				array(
					'taxonomy'   => 'category',
					'hide_empty' => false,
					'fields'     => 'ids',
					'number'     => 1,
					'meta_key'   => FMOVIE_GENRE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => $tmdb, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			$id     = is_array( $linked ) && $linked ? (int) $linked[0] : 0;
		}

		if ( ! $id && '' !== $name ) {
			$term = get_term_by( 'slug', sanitize_title( $name ), 'category' );
			$term = $term ? $term : get_term_by( 'name', $name, 'category' );
			$id   = $term ? (int) $term->term_id : 0;

			// A category renamed into this name but linked to another genre
			// stays as it is: this genre gets a category of its own.
			$other = $id ? (int) get_term_meta( $id, FMOVIE_GENRE_META, true ) : 0;
			if ( $other && $tmdb && $other !== $tmdb ) {
				$id = 0;
			}

			if ( ! $id ) {
				$slug = sanitize_title( $name ) . ( $other ? '-' . $tmdb : '' );
				$made = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
				$id   = is_wp_error( $made ) ? (int) $made->get_error_data( 'term_exists' ) : (int) $made['term_id'];
			}

			if ( $id && $tmdb && ! in_array( $id, $service, true ) ) {
				update_term_meta( $id, FMOVIE_GENRE_META, $tmdb );
			}
		}

		if ( $id && ! in_array( $id, $service, true ) ) {
			$ids[] = $id;
		}
	}

	return array_values( array_unique( $ids ) );
}

/**
 * Links the genre categories already on the site to their TMDB ids, so they
 * can be renamed from now on. Called by fmovie_run_setup().
 */
function fmovie_link_genres(): void {
	$genres = array();

	foreach ( array( 'movie', 'tv' ) as $type ) {
		foreach ( fmovie_importer_genres( $type ) as $tmdb => $name ) {
			$genres[] = array( 'id' => (int) $tmdb, 'name' => $name );
		}
	}

	foreach ( fmovie_tmdb_genres( $genres ) as $genre ) {
		$term = get_term_by( 'slug', sanitize_title( $genre['name'] ), 'category' );
		if ( $term && ! in_array( (int) $term->term_id, fmovie_service_term_ids(), true ) && ! get_term_meta( $term->term_id, FMOVIE_GENRE_META, true ) ) {
			update_term_meta( $term->term_id, FMOVIE_GENRE_META, $genre['id'] );
		}
	}
}

/**
 * ID of the service category that tells movies from series. It is made
 * again when someone deleted it, so an import never fails for that.
 *
 * @param string $type "movie" or "tv".
 * @return int
 */
function fmovie_type_category( string $type ): int {
	return fmovie_service_term_id( 'tv' === $type ? 'tv-series' : 'movies', true );
}

/**
 * Imports one TMDB title as a published post.
 *
 * All the data is fetched and checked before anything is written, so a
 * failure never leaves a half-made post behind.
 *
 * @param string $type    "movie" or "tv".
 * @param int    $tmdb_id TMDB id.
 * @return int|WP_Error Post ID.
 */
function fmovie_import_title( string $type, int $tmdb_id ): int|WP_Error {
	$type    = 'tv' === $type ? 'tv' : 'movie';
	$tmdb_id = absint( $tmdb_id );

	if ( fmovie_find_titles( $type, array( $tmdb_id ) ) ) {
		return new WP_Error( 'exists', __( 'This title is already in the catalogue.', 'fmovie' ) );
	}

	// Two clicks on the same poster must not create two posts.
	$lock = 'fmovie_importing_' . $type . '_' . $tmdb_id;
	if ( get_transient( $lock ) ) {
		return new WP_Error( 'busy', __( 'This title is being imported.', 'fmovie' ) );
	}
	set_transient( $lock, 1, MINUTE_IN_SECONDS );

	$title = fmovie_tmdb_title( $type, $tmdb_id );
	if ( is_wp_error( $title ) ) {
		delete_transient( $lock );
		return $title;
	}
	if ( '' === $title['title'] ) {
		delete_transient( $lock );
		return new WP_Error( 'no_title', __( 'TMDB has no title for this entry.', 'fmovie' ) );
	}

	$categories = fmovie_genre_categories( $title['genres'] );
	$service    = fmovie_type_category( $type );
	if ( $service ) {
		$categories[] = $service;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'     => 'post',
			'post_status'   => 'publish',
			// wp_insert_post() expects slashed data.
			'post_title'    => wp_slash( $title['title'] ),
			'post_content'  => wp_slash( $title['overview'] ),
			'post_excerpt'  => wp_slash( $title['overview'] ),
			'post_category' => $categories,
			'meta_input'    => wp_slash( $title['meta'] ),
		),
		true
	);

	if ( ! is_wp_error( $post_id ) ) {
		foreach ( $title['terms'] as $taxonomy => $names ) {
			if ( $names && taxonomy_exists( $taxonomy ) ) {
				wp_set_post_terms( $post_id, $names, $taxonomy );
			}
		}
		fmovie_sync_featured_poster( $post_id );
	}

	delete_transient( $lock );

	return $post_id;
}
