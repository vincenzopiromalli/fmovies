<?php
/**
 * Post view counter: the total in the post meta "post_views_count", and one
 * row per title and day in the table {prefix}fmovie_views, kept 31 days, for
 * the lists of the most viewed titles of today, the week and the month.
 *
 * Views are counted by a small request the browser sends after the page has
 * loaded, instead of writing to the database while the page is being built.
 * That keeps page generation read-only, ignores most crawlers, and keeps
 * counting right when pages are served from a cache.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/** Days of daily counts kept. */
const FMOVIE_VIEWS_DAYS = 31;

function fmovie_views_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'fmovie_views';
}

/**
 * Creates the table of daily counts (theme setup).
 */
function fmovie_views_install(): void {
	global $wpdb;

	$table   = fmovie_views_table();
	$charset = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	dbDelta(
		"CREATE TABLE $table (
			post_id BIGINT UNSIGNED NOT NULL,
			day DATE NOT NULL,
			views INT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (post_id,day),
			KEY day (day)
		) $charset;"
	);
}

/**
 * Number of views of a post.
 *
 * @param int $post_id Post ID.
 * @return int
 */
function fmovie_get_views( int $post_id ): int {
	return (int) get_post_meta( $post_id, 'post_views_count', true );
}

/**
 * Whether the current visitor's views are counted. Editors are skipped so
 * that working on the site does not inflate the numbers.
 */
function fmovie_counts_views(): bool {
	return ! current_user_can( 'edit_posts' );
}

/**
 * AJAX: adds one view to a post.
 */
function fmovie_view_count(): void {
	global $wpdb;

	$post_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

	if ( ! fmovie_counts_views() || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_success();
	}

	// One atomic statement, so two visitors at the same instant both count.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$updated = $wpdb->query(
		$wpdb->prepare(
			"UPDATE $wpdb->postmeta
			SET meta_value = IF( meta_value REGEXP '^[0-9]+$', meta_value + 1, 1 )
			WHERE post_id = %d AND meta_key = 'post_views_count'",
			$post_id
		)
	);

	if ( $updated ) {
		wp_cache_delete( $post_id, 'post_meta' );
	} else {
		add_post_meta( $post_id, 'post_views_count', 1, true );
	}

	$table = fmovie_views_table();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query(
		$wpdb->prepare(
			"INSERT INTO $table (post_id, day, views) VALUES (%d, %s, 1) ON DUPLICATE KEY UPDATE views = views + 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$post_id,
			current_time( 'Y-m-d' )
		)
	);

	// Now and then, forget the days nobody asks for any more.
	if ( 1 === wp_rand( 1, 200 ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE day < %s", fmovie_views_since( FMOVIE_VIEWS_DAYS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	wp_send_json_success();
}
add_action( 'wp_ajax_fmovie_view', 'fmovie_view_count' );
add_action( 'wp_ajax_nopriv_fmovie_view', 'fmovie_view_count' );

/**
 * First day of a period that ends today, in the site's time zone.
 *
 * @param int $days Length of the period in days (1 is today only).
 */
function fmovie_views_since( int $days ): string {
	return wp_date( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -' . ( $days - 1 ) . ' days' ) );
}

/**
 * IDs of the most viewed titles of the last days, most viewed first.
 *
 * @param int $days  Length of the period in days.
 * @param int $limit Most IDs returned.
 * @return int[]
 */
function fmovie_views_top( int $days, int $limit ): array {
	global $wpdb;

	$table = fmovie_views_table();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT v.post_id FROM $table v
			INNER JOIN $wpdb->posts p ON p.ID = v.post_id AND p.post_type = 'post' AND p.post_status = 'publish'
			WHERE v.day >= %s
			GROUP BY v.post_id
			ORDER BY SUM(v.views) DESC, v.post_id DESC
			LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			fmovie_views_since( $days ),
			$limit
		)
	);

	return array_map( 'intval', $ids );
}
