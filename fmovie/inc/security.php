<?php
/**
 * Small helpers shared by the public endpoints (rating, report, forms, login).
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the visitor IP address.
 *
 * Only REMOTE_ADDR is trusted by default: forwarded headers can be set by
 * anyone, which would let a visitor vote or submit as many times as wanted.
 * When the site really sits behind a reverse proxy or a CDN, name the header
 * that proxy sets in wp-config.php, for example:
 *
 *     define( 'FMOVIE_TRUSTED_IP_HEADER', 'HTTP_CF_CONNECTING_IP' );
 *
 * @return string A valid IP address, or an empty string.
 */
function fmovie_client_ip(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

	if ( defined( 'FMOVIE_TRUSTED_IP_HEADER' ) && ! empty( $_SERVER[ FMOVIE_TRUSTED_IP_HEADER ] ) ) {
		$forwarded = sanitize_text_field( wp_unslash( $_SERVER[ FMOVIE_TRUSTED_IP_HEADER ] ) );
		$forwarded = trim( explode( ',', $forwarded )[0] );
		if ( filter_var( $forwarded, FILTER_VALIDATE_IP ) ) {
			$ip = $forwarded;
		}
	}

	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Counts one attempt in a per-visitor bucket and tells whether the visitor
 * went over the limit.
 *
 * @param string $bucket Name of the action being limited.
 * @param int    $limit  Attempts allowed inside the window.
 * @param int    $window Window length in seconds.
 * @return bool True when the visitor must be refused.
 */
function fmovie_rate_limited( string $bucket, int $limit, int $window ): bool {
	$key   = 'fmovie_rl_' . md5( $bucket . '|' . fmovie_client_ip() );
	$count = (int) get_transient( $key );

	if ( $count >= $limit ) {
		return true;
	}

	set_transient( $key, $count + 1, $window );

	return false;
}

/** Seconds a visitor waits, after sending a form, before sending it again. */
const FMOVIE_COOLDOWN = 10 * MINUTE_IN_SECONDS;

/**
 * Signed timestamp printed with a form. It proves the request starts from a
 * page of this site and tells how long ago that page was printed. It holds no
 * visitor data, so pages kept by a cache plugin keep working.
 *
 * @param string $action What the token is for.
 * @return string
 */
function fmovie_token( string $action ): string {
	$time = time();

	return $time . '.' . wp_hash( $time . '|' . $action );
}

/**
 * Seconds since a token was issued.
 *
 * @param string $token  Value sent by the browser.
 * @param string $action What the token is for.
 * @return int|false False when the token was not issued by this site.
 */
function fmovie_token_age( string $token, string $action ): int|false {
	$parts = explode( '.', $token );

	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) || ! hash_equals( wp_hash( $parts[0] . '|' . $action ), $parts[1] ) ) {
		return false;
	}

	return time() - (int) $parts[0];
}

/**
 * Whether a public POST comes from a page of this site. Browsers send Origin
 * (or Referer) with it; scripts calling the endpoint directly often do not.
 */
function fmovie_same_site(): bool {
	$source = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ORIGIN'] ?? ( $_SERVER['HTTP_REFERER'] ?? '' ) ) );
	$host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );

	return '' !== $source && strtolower( (string) wp_parse_url( $source, PHP_URL_HOST ) ) === strtolower( $host );
}

/**
 * Transient key of a visitor's wait for one form.
 *
 * @param string $action Form name.
 * @return string
 */
function fmovie_cooldown_key( string $action ): string {
	return 'fmovie_cd_' . md5( $action . '|' . fmovie_client_ip() );
}

/**
 * Seconds the visitor still has to wait before sending a form again.
 *
 * @param string $action Form name.
 * @return int
 */
function fmovie_cooldown_left( string $action ): int {
	return max( 0, (int) get_transient( fmovie_cooldown_key( $action ) ) - time() );
}

/**
 * Starts the wait after a form is sent.
 *
 * @param string $action Form name.
 */
function fmovie_cooldown_start( string $action ): void {
	set_transient( fmovie_cooldown_key( $action ), time() + FMOVIE_COOLDOWN, FMOVIE_COOLDOWN );
}

/**
 * Cancels the wait, when the e-mail could not be sent after all.
 *
 * @param string $action Form name.
 */
function fmovie_cooldown_clear( string $action ): void {
	delete_transient( fmovie_cooldown_key( $action ) );
}

/**
 * Text telling the visitor how long to wait.
 *
 * @param int $seconds Seconds left.
 * @return string
 */
function fmovie_cooldown_message( int $seconds ): string {
	$minutes = max( 1, (int) ceil( $seconds / MINUTE_IN_SECONDS ) );

	/* translators: %d: minutes left. */
	return sprintf( _n( 'You already sent this. Please wait %d minute before sending again.', 'You already sent this. Please wait %d minutes before sending again.', $minutes, 'fmovie' ), $minutes );
}

/**
 * Sends a plain-text e-mail to the site administrator.
 *
 * The sender is left to WordPress (wp_mail_from), which is what mail servers
 * of the hosting expect; the visitor address, when there is one, goes into
 * Reply-To so the administrator can answer directly.
 *
 * @param string $subject  Subject line.
 * @param string $message  Plain-text body.
 * @param string $reply_to Optional visitor e-mail address.
 * @return bool Whether the e-mail was handed to the mail server.
 */
function fmovie_mail_admin( string $subject, string $message, string $reply_to = '' ): bool {
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

	if ( $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}

	// Line breaks in a subject would allow header injection.
	$subject = trim( preg_replace( '/[\r\n]+/', ' ', wp_strip_all_tags( $subject ) ) );

	return wp_mail( get_option( 'admin_email' ), $subject, $message, $headers );
}

/**
 * Keeps e-mails deliverable on hosts whose name makes an invalid default
 * sender (for example a local "wordpress@sitename" without a domain).
 *
 * @param string $from Sender address chosen by WordPress.
 * @return string
 */
function fmovie_mail_from( $from ): string {
	return is_email( $from ) ? (string) $from : (string) get_option( 'admin_email' );
}
add_filter( 'wp_mail_from', 'fmovie_mail_from' );
