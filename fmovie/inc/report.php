<?php
/**
 * "Report an issue" modal of the watch page.
 *
 * A report is sent to the site administrator by e-mail; nothing is stored.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Issues a visitor can report: key => label.
 *
 * @return array<string,string>
 */
function fmovie_report_reasons(): array {
	return array(
		'no-video'    => __( 'No video', 'fmovie' ),
		'spam'        => __( 'Spam', 'fmovie' ),
		'wrong-video' => __( 'Wrong video', 'fmovie' ),
		'no-audio'    => __( 'No Audio', 'fmovie' ),
		'copyright'   => __( 'Copyright Infringement', 'fmovie' ),
	);
}

/**
 * AJAX: e-mails a report to the administrator.
 */
function fmovie_report_send(): void {
	// Cheap checks first: a request that did not start from a page of this
	// site is refused before anything is read or written.
	$age = fmovie_token_age( sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) ), 'fmovie_report' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the signed token replaces the nonce.
	if ( ! fmovie_same_site() || false === $age || $age < 2 || $age > DAY_IN_SECONDS ) {
		wp_send_json_error( __( 'Your session expired, reload the page and try again.', 'fmovie' ), 403 );
	}

	$wait = fmovie_cooldown_left( 'report' );
	if ( $wait ) {
		header( 'Retry-After: ' . $wait );
		/* translators: %d: minutes left. */
		wp_send_json_error( sprintf( __( 'You already sent a report. You can send another one in %d min.', 'fmovie' ), (int) ceil( $wait / MINUTE_IN_SECONDS ) ), 429 );
	}

	$post_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$reason  = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$reasons = fmovie_report_reasons();

	if ( ! isset( $reasons[ $reason ] ) || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_error( __( 'Report data must not be empty.', 'fmovie' ), 400 );
	}

	// The wait starts before the e-mail, so parallel requests cannot slip through.
	fmovie_cooldown_start( 'report' );

	$title = get_the_title( $post_id );
	$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

	$message  = "Hi admin,\n\n";
	$message .= "A video issue has been reported on your website {$site}.\n\n";
	$message .= 'Post: ' . wp_specialchars_decode( $title, ENT_QUOTES ) . "\n";
	$message .= 'View the article: ' . get_permalink( $post_id ) . "\n";
	$message .= 'Edit the article: ' . admin_url( 'post.php?post=' . $post_id . '&action=edit' ) . "\n\n";
	$message .= "Report:\n\n";
	$message .= 'Issue: ' . $reasons[ $reason ] . "\n";
	$message .= 'Time: ' . current_time( 'mysql' ) . "\n";
	$message .= 'IP: ' . ( fmovie_client_ip() ?: 'Unknown' );

	if ( ! fmovie_mail_admin( 'New Video Report: ' . $title, $message ) ) {
		fmovie_cooldown_clear( 'report' );
		wp_send_json_error( __( 'The report could not be sent, please try again later.', 'fmovie' ), 500 );
	}

	wp_send_json_success( __( 'Thanks for your report!', 'fmovie' ) );
}
add_action( 'wp_ajax_fmovie_report', 'fmovie_report_send' );
add_action( 'wp_ajax_nopriv_fmovie_report', 'fmovie_report_send' );
