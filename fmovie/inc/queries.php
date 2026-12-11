<?php
/**
 * Shared listing queries for the custom page templates.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Current page number for a paginated custom listing.
 */
function fmovie_current_page(): int {
	return max( 1, (int) get_query_var( 'paged' ) );
}

/**
 * Letter requested on the A-Z page ("0"-"9" or "A"-"Z"), or '' for all.
 */
function fmovie_requested_letter(): string {
	if ( ! isset( $_GET['letter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '';
	}

	$letter = strtoupper( substr( sanitize_text_field( wp_unslash( $_GET['letter'] ) ), 0, 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	return preg_match( '/^[0-9A-Z]$/', $letter ) ? $letter : '';
}

/**
 * Posts whose title starts with $letter (all posts when empty), paginated in SQL.
 *
 * The old code loaded the ID of every matching title into PHP first and then
 * passed them back to MySQL in a giant IN() list.
 */
function fmovie_letter_query( string $letter ): WP_Query {
	$args = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => (int) get_option( 'posts_per_page' ),
		'paged'          => fmovie_current_page(),
	);

	if ( '' !== $letter ) {
		$args['fmovie_letter'] = $letter;
		$args['orderby']       = 'title';
		$args['order']         = 'ASC';
	}

	return new WP_Query( $args );
}

add_filter( 'posts_where', 'fmovie_letter_where', 10, 2 );
function fmovie_letter_where( string $where, WP_Query $query ): string {
	$letter = $query->get( 'fmovie_letter' );

	if ( $letter ) {
		global $wpdb;
		$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_title LIKE %s", $wpdb->esc_like( $letter ) . '%' );
	}

	return $where;
}

/**
 * Posts ordered by a numeric meta value (rating, views...), paginated.
 */
function fmovie_meta_ranking_query( string $meta_key ): WP_Query {
	return new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => (int) get_option( 'posts_per_page' ),
			'paged'               => fmovie_current_page(),
			'meta_key'            => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'             => 'meta_value_num',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
		)
	);
}

/**
 * Prints the items of a listing query.
 *
 * @param WP_Query $query      Listing query.
 * @param string   $empty_text Shown when there are no results.
 * @param int      $eager      How many posters at the top of the page load at once.
 */
function fmovie_render_items( WP_Query $query, string $empty_text = '', int $eager = 0 ): void {
	if ( ! $query->have_posts() ) {
		if ( '' !== $empty_text ) {
			echo '<div class="no-item text-center p-5">' . esc_html( $empty_text ) . '</div>';
		}
		return;
	}

	while ( $query->have_posts() ) {
		$query->the_post();

		$load = 0 === $query->current_post ? 'first' : 'eager';
		get_template_part( 'template-parts/content/content', 'loop', array( 'load' => $query->current_post < $eager ? $load : 'lazy' ) );
	}
	wp_reset_postdata();
}

/**
 * Links of the A-Z page: All, 0-9, A-Z.
 */
function fmovie_letter_links(): void {
	$current = fmovie_requested_letter();
	$page    = home_url( '/az-list/' );
	$letters = array_merge( array( '' ), array_map( 'strval', range( 0, 9 ) ), range( 'A', 'Z' ) );

	echo '<ul class="az-filters">' . "\n";
	foreach ( $letters as $letter ) {
		printf(
			'<li><a rel="nofollow" href="%s" class="btn%s">%s</a></li>' . "\n",
			esc_url( '' === $letter ? $page : add_query_arg( 'letter', $letter, $page ) ),
			$letter === $current ? ' active' : '',
			esc_html( '' === $letter ? __( 'All', 'fmovie' ) : $letter )
		);
	}
	echo "</ul>\n";
}

/**
 * The five most viewed titles, shown under the front page search.
 *
 * @return int[]
 */
function fmovie_top_search_ids(): array {
	$ids = get_transient( 'fmovie_top_search_ids' );

	if ( false === $ids ) {
		$ids = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => 5,
				'fields'              => 'ids',
				'meta_key'            => 'post_views_count', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'             => 'meta_value_num',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		set_transient( 'fmovie_top_search_ids', $ids, HOUR_IN_SECONDS );
	}

	return (array) $ids;
}

/**
 * Titles of a home page section.
 *
 * Sections are the service categories (slider, recommended, trending, movies,
 * tv-series), found through fmovie_service_term_id(), so they keep working
 * whatever their name, address or ID on this site.
 *
 * @param string $section Category slug of the section.
 * @param int    $count   How many titles; 0 for the site's posts per page.
 * @param array  $options "without": category slug to leave out (e.g. the
 *                        series, to list only movies); "updated": true to
 *                        list the most recently changed first.
 * @return WP_Query
 */
function fmovie_section_query( $section, $count = 0, $options = array() ) {
	$tax_query = array(
		array(
			'taxonomy' => 'category',
			'field'    => 'term_id',
			'terms'    => fmovie_service_term_id( $section ) ?: array( 0 ),
		),
	);

	$without = empty( $options['without'] ) ? 0 : fmovie_service_term_id( $options['without'] );
	if ( $without ) {
		$tax_query[] = array(
			'taxonomy' => 'category',
			'field'    => 'term_id',
			'terms'    => $without,
			'operator' => 'NOT IN',
		);
	}

	$args = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => $count ?: (int) get_option( 'posts_per_page' ),
		'no_found_rows'  => true,
		'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	);
	if ( ! empty( $options['updated'] ) ) {
		$args['orderby'] = 'modified';
		$args['order']   = 'DESC';
	}

	return new WP_Query( $args );
}

/**
 * Titles of the home slider, asked once: the page head needs the first one too.
 */
function fmovie_slider_query(): WP_Query {
	static $query = null;

	$query ??= fmovie_section_query( 'slider', 6 );

	return $query;
}

/**
 * Address of a service category archive ("View more" links).
 *
 * @param string $slug Category slug.
 * @return string
 */
function fmovie_section_url( string $slug ): string {
	$id = fmovie_service_term_id( $slug );

	return $id ? get_category_link( $id ) : home_url( '/' );
}
