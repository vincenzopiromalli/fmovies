<?php
/**
 * Template tags: the small pieces of a title the templates print.
 * They all work on the current post of the loop.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

const FMOVIE_TMDB_IMAGES = 'https://image.tmdb.org/t/p/';

const FMOVIE_POSTER_SIZES = array(
	'card'  => array( 'w300_and_h450_bestv2', 'w600_and_h900_bestv2' ),
	'thumb' => array( 'w92', 'w185' ),
);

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
 * @param string $size "card" or "thumb".
 */
function fmovie_poster( string $size = 'card' ): void {
	$path   = fmovie_meta( 'poster_path' );
	$srcset = '';

	$thumb = (int) get_post_thumbnail_id();

	// An uploaded image wins; the TMDB poster attachment is drawn as before.
	if ( $thumb && '' === fmovie_poster_attachment_path( $thumb ) ) {
		$src = (string) get_the_post_thumbnail_url( get_the_ID(), 'thumb' === $size ? 'thumbnail' : 'full' );
	} elseif ( '' === $path || 'null' === $path ) {
		$src = get_template_directory_uri() . '/assets/img/noimage.webp';
	} else {
		[ $small, $large ] = FMOVIE_POSTER_SIZES[ $size ] ?? FMOVIE_POSTER_SIZES['card'];
		$src               = FMOVIE_TMDB_IMAGES . $small . $path;
		$srcset            = $src . ' 1x, ' . FMOVIE_TMDB_IMAGES . $large . $path . ' 2x';
	}

	printf(
		'<img loading="lazy" src="%s"%s alt="%s">',
		esc_url( $src ),
		$srcset ? ' srcset="' . esc_attr( $srcset ) . '"' : '',
		the_title_attribute( array( 'echo' => false ) )
	);
}

/**
 * Wide picture of the current post: an uploaded cover, else the TMDB backdrop.
 *
 * @param string $size TMDB size name.
 */
function fmovie_backdrop_url( string $size = 'w1920_and_h1080_bestv2' ): string {
	$cover = (int) get_post_meta( get_the_ID(), 'cover', true );

	if ( $cover ) {
		return (string) wp_get_attachment_image_url( $cover, 'cover' );
	}

	$path = fmovie_meta( 'backdrop_path' );

	return '' === $path ? '' : FMOVIE_TMDB_IMAGES . $size . $path;
}

/**
 * Background picture attribute: printed straight away, or left to the page
 * script, which loads it when the element comes near the screen.
 */
function fmovie_backdrop( string $size = 'w1920_and_h1080_bestv2', bool $lazy = true ): void {
	$url = fmovie_backdrop_url( $size );

	if ( '' === $url ) {
		return;
	}

	if ( $lazy ) {
		echo ' data-bg="' . esc_url( $url ) . '"';
	} else {
		echo ' style="background-image: url(' . esc_url( $url ) . ')"';
	}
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
