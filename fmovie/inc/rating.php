<?php
/**
 * Five-star rating of posts.
 *
 * Votes live in the {prefix}fmovies_rating table (one row per vote), the same
 * table the former FMovies Rating plugin used, so existing votes are kept.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Name of the votes table.
 */
function fmovie_rating_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'fmovies_rating';
}

/**
 * Creates the votes table when it is missing. Called by the theme setup.
 */
function fmovie_rating_install(): void {
	global $wpdb;

	$table   = fmovie_rating_table();
	$charset = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	dbDelta(
		"CREATE TABLE $table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			user_ip VARCHAR(45) NOT NULL,
			rating TINYINT UNSIGNED NOT NULL,
			datetime DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY user_ip (user_ip)
		) $charset;"
	);
}

/**
 * Number of votes and average for a post.
 *
 * @param int $post_id Post ID.
 * @return array{count:int,average:float}
 */
function fmovie_rating_stats( int $post_id ): array {
	global $wpdb;

	$table = fmovie_rating_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS votes, AVG(rating) AS average FROM $table WHERE post_id = %d", $post_id ) );

	return array(
		'count'   => $row ? (int) $row->votes : 0,
		'average' => ( $row && $row->average ) ? round( (float) $row->average, 1 ) : 0,
	);
}

/**
 * Whether the current visitor already voted on a post.
 *
 * Members are recognised by their account, anonymous visitors by a cookie
 * and by their IP address.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function fmovie_rating_has_voted( int $post_id ): bool {
	global $wpdb;

	if ( isset( $_COOKIE[ 'fmovies_rated_' . $post_id ] ) ) {
		return true;
	}

	$table   = fmovie_rating_table();
	$user_id = get_current_user_id();

	if ( $user_id ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE post_id = %d AND user_id = %d LIMIT 1", $post_id, $user_id ) );
	}

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE post_id = %d AND user_id = 0 AND user_ip = %s LIMIT 1", $post_id, fmovie_client_ip() ) );
}

/**
 * Markup of the rating box: five stars and the score under them.
 *
 * Stars are buttons while the visitor can still vote, plain icons after.
 */
function fmovie_rating_render( int $post_id, bool $clickable ): string {
	$stats = fmovie_rating_stats( $post_id );
	$full  = (int) floor( $stats['average'] );
	$half  = $stats['average'] - $full >= 0.5;
	$stars = '';

	for ( $i = 1; $i <= 5; $i++ ) {
		$icon = match ( true ) {
			$i <= $full               => 'bi-star-fill',
			$i === $full + 1 && $half => 'bi-star-half',
			default                   => 'bi-star',
		};

		$stars .= $clickable
			/* translators: %d: number of stars */
			? sprintf( '<button type="button" class="bi %s" value="%d" aria-label="%s"></button>', $icon, $i, esc_attr( sprintf( _n( '%d star', '%d stars', $i, 'fmovie' ), $i ) ) )
			: sprintf( '<i class="bi %s"></i>', $icon );
		$stars .= "\n";
	}

	$count = (int) $stats['count'];
	/* translators: 1: average vote, 2: number of votes */
	$score = sprintf( _n( '%1$s out of 5. %2$s vote.', '%1$s out of 5. %2$s votes.', $count, 'fmovie' ), $stats['average'], $count );

	return sprintf(
		"<div class=\"user-rating%s\" data-id=\"%d\" data-average=\"%s\"%s>\n<div class=\"stars\">\n%s</div>\n<div class=\"score\">%s</div>\n</div>\n",
		$clickable ? ' open' : '',
		$post_id,
		esc_attr( $stats['average'] ),
		$clickable ? ' data-nonce="' . esc_attr( wp_create_nonce( 'fmovies_rating_nonce' ) ) . '"' : '',
		$stars,
		esc_html( $score )
	);
}

/**
 * [fmovies_rating] shortcode, and its old name [bws-rating]; the FMovies
 * Companion plugin registers both.
 *
 * @param array|string $atts Shortcode attributes (post_id).
 * @return string
 */
function fmovie_rating_shortcode( $atts ): string {
	$atts    = shortcode_atts( array( 'post_id' => 0 ), $atts );
	$post_id = absint( $atts['post_id'] ) ?: get_the_ID();

	if ( ! $post_id ) {
		return '';
	}

	fmovie_watch_script();

	return fmovie_rating_render( $post_id, ! fmovie_rating_has_voted( $post_id ) );
}

/**
 * AJAX: stores one vote and returns the refreshed, read-only box.
 */
function fmovie_rating_save(): void {
	global $wpdb;

	if ( ! check_ajax_referer( 'fmovies_rating_nonce', 'fmovies_nonce', false ) ) {
		wp_send_json_error( __( 'Your session expired, reload the page and try again.', 'fmovie' ), 403 );
	}

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$rating  = isset( $_POST['rating'] ) ? absint( $_POST['rating'] ) : 0;

	if ( $rating < 1 || $rating > 5 || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_error( __( 'Invalid vote.', 'fmovie' ), 400 );
	}

	if ( fmovie_rating_has_voted( $post_id ) ) {
		wp_send_json_error( __( 'You already voted.', 'fmovie' ), 409 );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->insert(
		fmovie_rating_table(),
		array(
			'post_id'  => $post_id,
			'user_id'  => get_current_user_id(),
			'user_ip'  => fmovie_client_ip(),
			'rating'   => $rating,
			'datetime' => current_time( 'mysql' ),
		),
		array( '%d', '%d', '%s', '%d', '%s' )
	);

	setcookie(
		'fmovies_rated_' . $post_id,
		'1',
		array(
			'expires'  => time() + YEAR_IN_SECONDS,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);

	wp_send_json_success( array( 'html' => fmovie_rating_render( $post_id, false ) ) );
}
add_action( 'wp_ajax_fmovies_rating_save', 'fmovie_rating_save' );
add_action( 'wp_ajax_nopriv_fmovies_rating_save', 'fmovie_rating_save' );
