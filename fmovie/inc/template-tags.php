<?php
/**
 * Template tags: the small pieces of a title the templates print.
 * They all work on the current post of the loop.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

const FMOVIE_TMDB_IMAGES = 'https://image.tmdb.org/t/p/';

/**
 * TMDB poster widths for each place a poster is shown, smallest first. The
 * grids and the small lists pick by screen density (1x, 2x); the title page
 * picks by the width the poster takes there.
 */
const FMOVIE_POSTER_SIZES = array(
	'card'  => array( 185, 342 ),
	'thumb' => array( 92, 154 ),
	'page'  => array( 342, 500, 780 ),
);

/** Space the poster of the title page takes: a dimmed backdrop on phones. */
const FMOVIE_POSTER_PAGE_SIZES = '(max-width: 991.98px) 45vw, 280px';

/** Small TMDB backdrops, for phones: of the large pictures and of the cards. */
const FMOVIE_BACKDROP_SMALL      = 'w780';
const FMOVIE_BACKDROP_CARD_SMALL = 'w533_and_h300_bestv2';

function fmovie_term_names( string $taxonomy, string $separator = ', ' ): string {
	$terms = get_the_terms( get_the_ID(), $taxonomy );

	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}

	return implode( $separator, wp_list_pluck( $terms, 'name' ) );
}

/**
 * Whether the current post has any content to show.
 */
function fmovie_has_content(): bool {
	return '' !== trim( (string) get_post_field( 'post_content', get_the_ID() ) );
}

function fmovie_meta( string $key ): string {
	return trim( (string) get_post_meta( get_the_ID(), $key, true ) );
}

function fmovie_quality_badge( string $tag = 'div' ): void {
	$quality = fmovie_term_names( 'quality' );

	if ( '' !== $quality ) {
		printf( '<%1$s class="quality">%2$s</%1$s>', tag_escape( $tag ), esc_html( $quality ) );
	}
}

function fmovie_rated(): void {
	echo esc_html( fmovie_meta( 'Rated' ) ?: 'NR' );
}

// Older imports stored " min" for titles without a runtime.
function fmovie_get_runtime(): string {
	$runtime = fmovie_meta( 'Runtime' );

	return 'min' === $runtime ? '' : $runtime;
}

function fmovie_runtime( string $fallback = '' ): void {
	$runtime = fmovie_get_runtime() ?: $fallback;

	if ( '' !== $runtime ) {
		echo '<span>' . esc_html( $runtime ) . '</span>';
	}
}

function fmovie_years(): void {
	echo esc_html( fmovie_term_names( 'years', '' ) );
}

function fmovie_release_year(): void {
	$year = fmovie_meta( 'release_date' );

	if ( '' !== $year ) {
		echo '<span>' . esc_html( $year ) . '</span>';
	}
}

function fmovie_vote_average(): void {
	echo esc_html( substr( fmovie_meta( 'vote_average' ), 0, 3 ) );
}

function fmovie_type_label(): void {
	echo esc_html( fmovie_is_tv( get_the_ID() ) ? __( 'TV', 'fmovie' ) : __( 'Movie', 'fmovie' ) );
}

function fmovie_seasons_label(): void {
	$seasons = fmovie_meta( 'number_of_seasons' );

	if ( '' !== $seasons ) {
		echo esc_html( 'SS ' . $seasons );
	} else {
		fmovie_years();
	}
}

function fmovie_episodes_label(): void {
	echo esc_html( 'EP ' . ( fmovie_meta( 'last_episode_to_air' ) ?: fmovie_meta( 'number_of_episodes' ) ) );
}

/**
 * Line above a title in the lists: type, year or seasons, runtime or episodes.
 */
function fmovie_card_facts(): void {
	echo '<span>';
	fmovie_type_label();
	echo '</span> <span>';

	if ( fmovie_is_tv( get_the_ID() ) ) {
		fmovie_seasons_label();
		echo '</span> <span>';
		fmovie_episodes_label();
		echo '</span>';
		return;
	}

	fmovie_years();
	echo '</span> ';
	fmovie_runtime();
}

/**
 * Poster of the current post: uploaded featured image, else TMDB, else "no image".
 *
 * @param string $size "card", "thumb" or "page" (the title page).
 * @param string $load "lazy", "eager" or "first" (eager and fetched first).
 */
function fmovie_poster( string $size = 'card', string $load = 'lazy' ): void {
	$path   = fmovie_meta( 'poster_path' );
	$widths = FMOVIE_POSTER_SIZES[ $size ] ?? FMOVIE_POSTER_SIZES['card'];
	$srcset = '';
	$width  = $widths[0];
	$height = (int) round( $width * 1.5 );

	$thumb = (int) get_post_thumbnail_id();

	// An uploaded image wins; the TMDB poster attachment is drawn as before.
	if ( $thumb && '' === fmovie_poster_attachment_path( $thumb ) ) {
		$image = wp_get_attachment_image_src( $thumb, 'thumb' === $size ? 'thumbnail' : 'full' );
		$src   = (string) ( $image[0] ?? '' );
		if ( ! empty( $image[1] ) && ! empty( $image[2] ) ) {
			[ , $width, $height ] = $image;
		}
	} elseif ( '' === $path || 'null' === $path ) {
		$src    = get_template_directory_uri() . '/assets/img/noimage.webp';
		$width  = 700;
		$height = 1019;
	} else {
		$src   = FMOVIE_TMDB_IMAGES . 'w' . $widths[0] . $path;
		$marks = array();
		foreach ( $widths as $index => $w ) {
			$marks[] = FMOVIE_TMDB_IMAGES . 'w' . $w . $path . ' ' . ( 'page' === $size ? $w . 'w' : ( $index + 1 ) . 'x' );
		}
		$srcset = implode( ', ', $marks );
	}

	$attributes = array(
		'lazy'  => 'loading="lazy" ',
		'first' => 'fetchpriority="high" ',
	);

	printf(
		'<img %ssrc="%s"%s%s width="%d" height="%d" alt="%s">',
		$attributes[ $load ] ?? '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text.
		esc_url( $src ),
		$srcset ? ' srcset="' . esc_attr( $srcset ) . '"' : '',
		$srcset && 'page' === $size ? ' sizes="' . esc_attr( FMOVIE_POSTER_PAGE_SIZES ) . '"' : '',
		(int) $width,
		(int) $height,
		the_title_attribute( array( 'echo' => false ) )
	);
}

/**
 * Wide picture of a post: an uploaded cover, else the TMDB backdrop.
 *
 * @param string $size    TMDB size name.
 * @param int    $post_id Post, the current one when left out.
 */
function fmovie_backdrop_url( string $size = 'w1920_and_h1080_bestv2', int $post_id = 0 ): string {
	$post_id = $post_id ?: (int) get_the_ID();
	$cover   = (int) get_post_meta( $post_id, 'cover', true );

	if ( $cover ) {
		return (string) wp_get_attachment_image_url( $cover, 'cover' );
	}

	$path = trim( (string) get_post_meta( $post_id, 'backdrop_path', true ) );

	return '' === $path ? '' : FMOVIE_TMDB_IMAGES . $size . $path;
}

/**
 * Background picture attribute: printed straight away, or left to the page
 * script, which loads it when the element comes near the screen. A smaller
 * picture comes with it for phones.
 *
 * @param string $size  TMDB size name.
 * @param bool   $lazy  Whether the page script loads it.
 * @param string $small TMDB size name for phones.
 */
function fmovie_backdrop( string $size = 'w1920_and_h1080_bestv2', bool $lazy = true, string $small = FMOVIE_BACKDROP_SMALL ): void {
	$url = fmovie_backdrop_url( $size );

	if ( '' === $url ) {
		return;
	}

	$small = fmovie_backdrop_url( $small );
	$small = $small === $url ? '' : $small;

	if ( $lazy ) {
		echo ' data-bg="' . esc_url( $url ) . '"';
		echo $small ? ' data-bg-s="' . esc_url( $small ) . '"' : '';
	} else {
		echo ' style="--bg: url(' . esc_url( $url ) . ')';
		echo $small ? '; --bg-s: url(' . esc_url( $small ) . ')' : '';
		echo '"';
	}
}

/**
 * Asks the browser for the large picture at the top of the page before it
 * reads the styles: the right one for a phone or for a wider screen.
 *
 * @param int $post_id Title the picture belongs to.
 */
function fmovie_preload_backdrop( int $post_id ): void {
	$large = fmovie_backdrop_url( 'w1920_and_h1080_bestv2', $post_id );
	$small = fmovie_backdrop_url( FMOVIE_BACKDROP_SMALL, $post_id );

	if ( '' === $large ) {
		return;
	}

	if ( $small === $large ) {
		echo '<link rel="preload" as="image" href="' . esc_url( $large ) . '" fetchpriority="high">' . "\n";
		return;
	}

	echo '<link rel="preload" as="image" href="' . esc_url( $small ) . '" media="(max-width: 767.98px)" fetchpriority="high">' . "\n";
	echo '<link rel="preload" as="image" href="' . esc_url( $large ) . '" media="(min-width: 768px)" fetchpriority="high">' . "\n";
}

/**
 * First two genres of the current post.
 *
 * @return WP_Term[]
 */
function fmovie_first_genres(): array {
	return array_slice( array_filter( (array) get_the_category() ), 0, 2 );
}

function fmovie_genre_links( string $separator = '' ): void {
	$links = array_map(
		fn( WP_Term $genre ): string => '<a href="' . esc_url( get_category_link( $genre ) ) . '">' . esc_html( $genre->name ) . '</a>',
		fmovie_first_genres()
	);

	echo implode( $separator, $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function fmovie_genre_labels(): void {
	foreach ( fmovie_first_genres() as $genre ) {
		echo '<span>' . esc_html( $genre->name ) . '</span>';
	}
}

/**
 * One row of the title page ("Genre: Action, Drama"); nothing without terms.
 */
function fmovie_detail_row( string $label, string $taxonomy ): void {
	$list = get_the_term_list( get_the_ID(), $taxonomy, '', ', ' );

	if ( $list && ! is_wp_error( $list ) ) {
		echo '<dt>' . esc_html( $label ) . ":</dt>\n<dd>" . $list . "</dd>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

function fmovie_detail_rows(): void {
	fmovie_detail_row( __( 'Country', 'fmovie' ), 'country' );
	fmovie_detail_row( __( 'Genre', 'fmovie' ), 'category' );
	fmovie_detail_row( __( 'Year', 'fmovie' ), 'years' );
	fmovie_detail_row( fmovie_is_tv( get_the_ID() ) ? __( 'Creator', 'fmovie' ) : __( 'Director', 'fmovie' ), 'director' );
	fmovie_detail_row( __( 'Stars', 'fmovie' ), 'actors' );
	fmovie_detail_row( __( 'Tags', 'fmovie' ), 'post_tag' );
}

function fmovie_card_country(): void {
	$list = get_the_term_list( get_the_ID(), 'country', '', ', ' );

	if ( $list && ! is_wp_error( $list ) ) {
		echo '<div><span>' . esc_html( __( 'Country', 'fmovie' ) ) . ':</span> <span>' . $list . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Favorite button; assets/js/favorites.js does the rest.
 *
 * @param string $tag   Element to print.
 * @param string $css   Extra classes.
 * @param string $label Text shown until the script takes over.
 */
function fmovie_favorite( string $tag = 'span', string $css = '', string $label = 'Favorite' ): void {
	printf(
		'<%1$s%2$s class="%3$sbookmark inactive" data-id="%4$d">%5$s</%1$s>',
		tag_escape( $tag ),
		'a' === $tag ? ' href="#"' : '',
		$css ? esc_attr( $css ) . ' ' : '',
		(int) get_the_ID(),
		esc_html( $label )
	);
}

// The meta may hold a bare YouTube id or a whole address.
function fmovie_youtube_id(): string {
	$value = fmovie_meta( 'youtube_id' );

	if ( preg_match( '~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/))([\w-]+)~', $value, $match ) ) {
		return $match[1];
	}

	return (string) preg_replace( '/[^\w-]/', '', $value );
}
