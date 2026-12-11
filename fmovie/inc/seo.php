<?php
/**
 * Search engines and SEO plugins.
 *
 * - The TMDB poster of every title is its featured image, as an attachment
 *   that points to the TMDB address: nothing is downloaded, yet WordPress,
 *   Yoast SEO and any other plugin see an ordinary featured image.
 * - The service categories (Slider, Recommended, Trending) stay out of the
 *   sitemaps and out of the search results.
 * - Movie and TVSeries structured data, added to the Yoast SEO graph when that
 *   plugin is active and printed by the theme otherwise.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * TMDB poster size for each WordPress image size: TMDB name, width, height.
 *
 * @return array<string,array{0:string,1:int,2:int}>
 */
function fmovie_poster_variants(): array {
	return array(
		'thumbnail'    => array( 'w185', 185, 278 ),
		'medium'       => array( 'w342', 342, 513 ),
		'medium_large' => array( 'w500', 500, 750 ),
		'large'        => array( 'w500', 500, 750 ),
		'full'         => array( 'w780', 780, 1170 ),
	);
}

/**
 * TMDB poster path of an attachment made by the theme; '' for any other.
 */
function fmovie_poster_attachment_path( int $attachment_id ): string {
	return $attachment_id ? (string) get_post_meta( $attachment_id, '_fmovie_tmdb_poster', true ) : '';
}

/**
 * Poster attachment of a title for a TMDB poster path: the one it already has,
 * or a new one. Nothing is downloaded: the attachment points to TMDB.
 *
 * @param int    $post_id Title.
 * @param string $path    TMDB poster path, e.g. "/abc.jpg".
 * @return int Attachment ID, 0 when the path is not a poster path.
 */
function fmovie_poster_attachment( int $post_id, string $path ): int {
	if ( ! str_starts_with( $path, '/' ) ) {
		return 0;
	}

	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_parent'    => $post_id,
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'meta_key'       => '_fmovie_tmdb_poster', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $path, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}

	$title = get_the_title( $post_id );
	$id    = wp_insert_attachment(
		array(
			'post_title'     => $title,
			'post_mime_type' => 'image/jpeg',
			'post_status'    => 'inherit',
			'guid'           => FMOVIE_TMDB_IMAGES . 'w780' . $path,
		),
		false,
		$post_id,
		true
	);

	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	update_post_meta( $id, '_fmovie_tmdb_poster', $path );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	wp_update_attachment_metadata(
		$id,
		array(
			'width'  => 780,
			'height' => 1170,
			'file'   => '',
			'sizes'  => array(),
		)
	);

	return (int) $id;
}

/**
 * Deletes the poster attachments of a title except the ones to keep, e.g.
 * those of other titles tried with the Fetch button before saving.
 *
 * @param int   $post_id Title.
 * @param int[] $keep    Attachments to keep.
 */
function fmovie_poster_cleanup( int $post_id, array $keep ): void {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_parent'    => $post_id,
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'meta_key'       => '_fmovie_tmdb_poster', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'post__not_in'   => array_filter( $keep ),
		)
	);

	foreach ( $ids as $id ) {
		wp_delete_attachment( (int) $id, true );
	}
}

/**
 * Makes the TMDB poster the featured image of a title, or keeps it in step
 * with the poster path. An image the owner chose by hand is never replaced.
 *
 * @param int $post_id Title.
 */
function fmovie_sync_featured_poster( int $post_id ): void {
	if ( 'post' !== get_post_type( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	$thumb = (int) get_post_thumbnail_id( $post_id );

	if ( $thumb && '' === fmovie_poster_attachment_path( $thumb ) ) {
		fmovie_poster_cleanup( $post_id, array( $thumb ) );
		return;
	}

	$id = fmovie_poster_attachment( $post_id, trim( (string) get_post_meta( $post_id, 'poster_path', true ) ) );

	if ( $id ) {
		if ( $id !== $thumb ) {
			set_post_thumbnail( $post_id, $id );
		}
	} elseif ( $thumb ) {
		delete_post_thumbnail( $post_id );
	}

	fmovie_poster_cleanup( $post_id, array( $id ) );
}

/**
 * Address of a poster attachment.
 *
 * @param string $url           Address WordPress worked out.
 * @param int    $attachment_id Attachment.
 * @return string
 */
function fmovie_poster_attachment_url( $url, $attachment_id ) {
	$path = fmovie_poster_attachment_path( (int) $attachment_id );

	return '' !== $path ? FMOVIE_TMDB_IMAGES . 'w780' . $path : $url;
}
add_filter( 'wp_get_attachment_url', 'fmovie_poster_attachment_url', 10, 2 );

/**
 * "File" of a poster attachment: its TMDB address. Without one, WordPress
 * (wp_attachment_is_image()) and SEO plugins would not count it as an image.
 * WordPress never deletes files outside the uploads folder, so removing the
 * attachment leaves TMDB alone.
 *
 * @param string|false $file          File WordPress found.
 * @param int          $attachment_id Attachment.
 * @return string|false
 */
function fmovie_poster_attached_file( $file, $attachment_id ) {
	$path = fmovie_poster_attachment_path( (int) $attachment_id );

	return '' !== $path ? FMOVIE_TMDB_IMAGES . 'w780' . $path : $file;
}
add_filter( 'get_attached_file', 'fmovie_poster_attached_file', 10, 2 );

/**
 * Sizes of a poster attachment, served by TMDB in the matching width.
 *
 * @param array|false  $image         Short-circuit value.
 * @param int          $attachment_id Attachment.
 * @param string|int[] $size          Size name, or width and height.
 * @return array|false
 */
function fmovie_poster_downsize( $image, $attachment_id, $size ) {
	$path = fmovie_poster_attachment_path( (int) $attachment_id );

	if ( '' === $path ) {
		return $image;
	}

	$variants = fmovie_poster_variants();

	if ( is_array( $size ) ) {
		$width = (int) ( $size[0] ?? 0 );
		$size  = 'full';
		foreach ( $variants as $name => $variant ) {
			if ( $variant[1] >= $width ) {
				$size = $name;
				break;
			}
		}
	}

	[ $name, $width, $height ] = $variants[ $size ] ?? $variants['full'];

	return array( FMOVIE_TMDB_IMAGES . $name . $path, $width, $height, 'full' !== $size );
}
add_filter( 'image_downsize', 'fmovie_poster_downsize', 10, 3 );

/**
 * Poster attachments have no files, so no srcset of local files.
 *
 * @param array|false $sources       Sources WordPress found.
 * @param array       $size_array    Requested size.
 * @param string      $image_src     Image address.
 * @param array       $image_meta    Attachment metadata.
 * @param int         $attachment_id Attachment.
 * @return array|false
 */
function fmovie_poster_srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id ) {
	return '' !== fmovie_poster_attachment_path( (int) $attachment_id ) ? false : $sources;
}
add_filter( 'wp_calculate_image_srcset', 'fmovie_poster_srcset', 10, 5 );

/**
 * Keeps the poster attachments out of the Media Library: there is one per
 * title and they are managed by the theme.
 *
 * @param array $query Attachment query of the media grid.
 * @return array
 */
function fmovie_poster_hide_in_media( $query ): array {
	$query                 = (array) $query;
	$query['meta_query']   = (array) ( $query['meta_query'] ?? array() ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	$query['meta_query'][] = array(
		'key'     => '_fmovie_tmdb_poster',
		'compare' => 'NOT EXISTS',
	);

	return $query;
}
add_filter( 'ajax_query_attachments_args', 'fmovie_poster_hide_in_media' );

/**
 * Same for the list view of the Media Library.
 *
 * @param WP_Query $query Query being prepared.
 */
function fmovie_poster_hide_in_media_list( WP_Query $query ): void {
	if ( ! is_admin() || ! $query->is_main_query() || 'attachment' !== $query->get( 'post_type' ) ) {
		return;
	}

	$meta   = (array) $query->get( 'meta_query' );
	$meta[] = array(
		'key'     => '_fmovie_tmdb_poster',
		'compare' => 'NOT EXISTS',
	);
	$query->set( 'meta_query', $meta );
}
add_action( 'pre_get_posts', 'fmovie_poster_hide_in_media_list' );

/**
 * A title deleted for good takes its poster attachment with it.
 *
 * @param int $post_id Post being deleted.
 */
function fmovie_poster_delete_with_title( int $post_id ): void {
	$thumb = (int) get_post_thumbnail_id( $post_id );

	if ( '' !== fmovie_poster_attachment_path( $thumb ) ) {
		wp_delete_attachment( $thumb, true );
	}
}
add_action( 'before_delete_post', 'fmovie_poster_delete_with_title' );

/**
 * Gives every title that has a TMDB poster its featured image (theme setup).
 */
function fmovie_sync_all_posters(): void {
	$ids = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'meta_key'       => 'poster_path', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);

	foreach ( $ids as $post_id ) {
		fmovie_sync_featured_poster( (int) $post_id );
	}
}

/*
 * ---------------------------------------------------------------------------
 * Service categories
 * ---------------------------------------------------------------------------
 */

/**
 * IDs of the categories that only feed the home page boxes.
 *
 * @return int[]
 */
function fmovie_service_category_ids(): array {
	return array_values( fmovie_service_term_ids( array( 'slider', 'recommended', 'trending' ) ) );
}

/**
 * Keeps the service categories out of the WordPress sitemap.
 *
 * @param array  $args     Term query.
 * @param string $taxonomy Taxonomy of the sitemap.
 * @return array
 */
function fmovie_sitemap_terms( array $args, string $taxonomy ): array {
	if ( 'category' === $taxonomy ) {
		$args['exclude'] = array_merge( (array) ( $args['exclude'] ?? array() ), fmovie_service_category_ids() );
	}

	return $args;
}
add_filter( 'wp_sitemaps_taxonomies_query_args', 'fmovie_sitemap_terms', 10, 2 );

/**
 * Same for the Yoast SEO sitemap.
 *
 * @param int[] $ids Terms Yoast SEO leaves out.
 * @return int[]
 */
function fmovie_yoast_sitemap_terms( $ids ): array {
	return array_merge( (array) $ids, fmovie_service_category_ids() );
}
add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', 'fmovie_yoast_sitemap_terms' );

/**
 * Whether the page is the archive of a service category.
 */
function fmovie_is_service_archive(): bool {
	return is_category() && in_array( (int) get_queried_object_id(), fmovie_service_category_ids(), true );
}

/**
 * Service category archives stay out of the search results.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function fmovie_service_robots( array $robots ): array {
	if ( fmovie_is_service_archive() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}

	return $robots;
}
add_filter( 'wp_robots', 'fmovie_service_robots' );

/**
 * Same, when Yoast SEO prints the robots tag.
 *
 * @param string $robots Robots value.
 * @return string
 */
function fmovie_yoast_service_robots( $robots ) {
	return fmovie_is_service_archive() ? 'noindex, follow' : $robots;
}
add_filter( 'wpseo_robots', 'fmovie_yoast_service_robots' );

/*
 * ---------------------------------------------------------------------------
 * Structured data
 * ---------------------------------------------------------------------------
 */

/**
 * People of a taxonomy as schema.org Person items.
 *
 * @param int    $post_id  Title.
 * @param string $taxonomy Taxonomy.
 * @return array[]
 */
function fmovie_schema_people( int $post_id, string $taxonomy ): array {
	$terms = taxonomy_exists( $taxonomy ) ? get_the_terms( $post_id, $taxonomy ) : false;

	if ( ! $terms || is_wp_error( $terms ) ) {
		return array();
	}

	return array_map(
		static fn( WP_Term $term ): array => array(
			'@type' => 'Person',
			'name'  => $term->name,
			'url'   => get_term_link( $term ),
		),
		$terms
	);
}

/**
 * Movie or TVSeries data of a title.
 *
 * @param int    $post_id Title.
 * @param string $url     Address of the page.
 * @return array
 */
function fmovie_title_schema( int $post_id, string $url ): array {
	$is_tv  = fmovie_is_tv( $post_id );
	$meta   = static fn( string $key ): string => trim( (string) get_post_meta( $post_id, $key, true ) );
	$type   = $is_tv ? 'TVSeries' : 'Movie';
	$poster = get_the_post_thumbnail_url( $post_id, 'full' );
	$date   = $meta( $is_tv ? 'first_air_date' : 'movie_date' );

	$data = array(
		'@type'       => $type,
		'@id'         => $url . '#' . strtolower( $type ),
		'name'        => get_the_title( $post_id ),
		'url'         => $url,
		'description' => wp_strip_all_tags( get_the_excerpt( $post_id ) ),
	);

	if ( $poster ) {
		$data['image'] = $poster;
	}
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		$data[ $is_tv ? 'startDate' : 'datePublished' ] = $date;
	}

	$genres = array();
	foreach ( (array) get_the_category( $post_id ) as $category ) {
		if ( ! in_array( (int) $category->term_id, fmovie_hidden_category_ids(), true ) ) {
			$genres[] = $category->name;
		}
	}
	if ( $genres ) {
		$data['genre'] = $genres;
	}

	$people = array(
		$is_tv ? 'creator' : 'director' => fmovie_schema_people( $post_id, $is_tv ? 'creator' : 'director' ),
		'actor'                         => fmovie_schema_people( $post_id, 'actors' ),
	);
	foreach ( array_filter( $people ) as $key => $list ) {
		$data[ $key ] = $list;
	}

	$minutes = (int) $meta( 'Runtime' );
	if ( $minutes > 0 && ! $is_tv ) {
		$data['duration'] = 'PT' . $minutes . 'M';
	}
	if ( '' !== $meta( 'Rated' ) ) {
		$data['contentRating'] = $meta( 'Rated' );
	}
	if ( $is_tv && (int) $meta( 'number_of_seasons' ) > 0 ) {
		$data['numberOfSeasons'] = (int) $meta( 'number_of_seasons' );
	}
	if ( $is_tv && (int) $meta( 'number_of_episodes' ) > 0 ) {
		$data['numberOfEpisodes'] = (int) $meta( 'number_of_episodes' );
	}

	// The votes of this site's visitors: search engines accept only ratings
	// collected on the page itself, not those of another site.
	$stats = fmovie_rating_stats( $post_id );
	if ( $stats['count'] > 0 ) {
		$data['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => $stats['average'],
			'bestRating'  => 5,
			'worstRating' => 1,
			'ratingCount' => $stats['count'],
		);
	}

	$same = array();
	if ( preg_match( '/^tt\d+$/', $meta( 'imdb_id' ) ) ) {
		$same[] = 'https://www.imdb.com/title/' . $meta( 'imdb_id' ) . '/';
	}
	if ( ctype_digit( $meta( 'id' ) ) ) {
		$same[] = 'https://www.themoviedb.org/' . ( $is_tv ? 'tv' : 'movie' ) . '/' . $meta( 'id' );
	}
	if ( $same ) {
		$data['sameAs'] = $same;
	}

	return $data;
}

/**
 * Adds the Movie / TVSeries piece to the Yoast SEO graph.
 *
 * @param array $pieces  Graph pieces.
 * @param mixed $context Yoast SEO page context.
 * @return array
 */
function fmovie_yoast_schema_pieces( $pieces, $context ) {
	if ( class_exists( '\Yoast\WP\SEO\Generators\Schema\Abstract_Schema_Piece' ) ) {
		require_once get_theme_file_path( 'inc/class-fmovie-schema-title.php' );
		$pieces[] = new FMovie_Schema_Title( $context );
	}

	return $pieces;
}
add_filter( 'wpseo_schema_graph_pieces', 'fmovie_yoast_schema_pieces', 11, 2 );

/**
 * Social image of a title: its poster, when Yoast SEO has none of its own.
 * Yoast SEO stores a title's data when the post is created, before the theme
 * sets the poster, and does not see the poster arrive afterwards.
 *
 * @param mixed $images Yoast SEO Open Graph images.
 * @return mixed
 */
function fmovie_yoast_social_image( $images ) {
	if ( ! is_singular( 'post' ) || ! is_object( $images ) || ! method_exists( $images, 'has_images' ) || $images->has_images() ) {
		return $images;
	}

	$thumb = (int) get_post_thumbnail_id( get_queried_object_id() );
	if ( $thumb ) {
		$images->add_image_by_id( $thumb );
	}

	return $images;
}
add_filter( 'wpseo_add_opengraph_additional_images', 'fmovie_yoast_social_image' );

/**
 * Without Yoast SEO, the theme prints the same data itself.
 */
function fmovie_print_title_schema(): void {
	if ( defined( 'WPSEO_VERSION' ) || ! is_singular( 'post' ) ) {
		return;
	}

	$data = array( '@context' => 'https://schema.org' ) + fmovie_title_schema( get_queried_object_id(), (string) get_permalink() );

	printf( '<script type="application/ld+json">%s</script>' . "\n", wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
}
add_action( 'wp_head', 'fmovie_print_title_schema' );

/**
 * Without an SEO plugin, the theme prints a short page description itself:
 * the plot of a title, the description of a genre, else the site tagline.
 */
function fmovie_meta_description(): void {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
		return;
	}

	$text = '';

	if ( is_singular() && ! is_front_page() ) {
		$text = get_the_excerpt( get_queried_object_id() );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$text = term_description();
	}

	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $text ) ) );
	$text = '' !== $text ? $text : get_bloginfo( 'description', 'display' );

	if ( '' !== $text ) {
		echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $text, 160, '…' ) ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'fmovie_meta_description', 1 );

/*
 * ---------------------------------------------------------------------------
 * Yoast SEO variables
 * ---------------------------------------------------------------------------
 */

/**
 * %%fmovie_year%% and %%fmovie_type%% for the Yoast SEO titles and
 * descriptions, e.g. "Watch %%title%% (%%fmovie_year%%) online".
 */
function fmovie_yoast_variables(): void {
	if ( ! function_exists( 'wpseo_register_var_replacement' ) ) {
		return;
	}

	wpseo_register_var_replacement(
		'%%fmovie_year%%',
		static fn(): string => is_singular( 'post' ) ? (string) get_post_meta( get_queried_object_id(), 'release_date', true ) : '',
		'advanced',
		__( 'Release year of the title', 'fmovie' )
	);
	wpseo_register_var_replacement(
		'%%fmovie_type%%',
		static fn(): string => is_singular( 'post' ) ? ( fmovie_is_tv( get_queried_object_id() ) ? __( 'TV Series', 'fmovie' ) : __( 'Movie', 'fmovie' ) ) : '',
		'advanced',
		__( 'Movie or TV Series', 'fmovie' )
	);
}
add_action( 'wpseo_register_extra_replacements', 'fmovie_yoast_variables' );
