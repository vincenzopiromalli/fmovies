<?php
/**
 * Front-end sign in, sign up and lost password, inside the header modal.
 *
 * Everything goes through WordPress itself: wp_signon() for signing in,
 * wp_insert_user() for new accounts (only while "Anyone can register" is
 * ticked in Settings > General) and retrieve_password() for the reset link,
 * which opens the standard WordPress "choose a new password" screen.
 *
 * The whole feature is switched by the theme option "admin_login" (1 = on).
 *
 * @package fmovie
 */

/** Shortest password accepted by the sign up form. */
const FMOVIE_LOGIN_MIN_PASSWORD = 8;

/**
 * Whether the header login is switched on in the theme options.
 *
 * @return bool
 */
function fmovie_login_enabled(): bool {
	return 1 == get_option( 'admin_login' );
}

/**
 * Whether visitors may create an account from the modal.
 *
 * @return bool
 */
function fmovie_signup_enabled(): bool {
	return fmovie_login_enabled() && get_option( 'users_can_register' );
}

/**
 * Whether the current page has to carry the modal and its script.
 *
 * The front page is the search splash and has no header, so no button.
 *
 * @return bool
 */
function fmovie_login_modal_needed(): bool {
	return fmovie_login_enabled() && ! is_user_logged_in() && ! is_front_page();
}

/**
 * Address the Logout button sends to: sign out, then back to the same page.
 *
 * @return string
 */
function fmovie_logout_url(): string {
	global $wp;

	$path = empty( $wp->request ) ? '/' : user_trailingslashit( '/' . $wp->request );

	return wp_logout_url( home_url( $path ) );
}

/**
 * Prints the modal before the footer scripts.
 */
function fmovie_login_modal(): void {
	if ( fmovie_login_modal_needed() ) {
		get_template_part( 'template-parts/login/modal' );
	}
}
add_action( 'wp_footer', 'fmovie_login_modal' );

/**
 * Loads the modal script and its settings.
 */
function fmovie_login_scripts(): void {
	if ( ! fmovie_login_modal_needed() ) {
		return;
	}

	fmovie_script(
		'fmovie-login',
		'login',
		'FMovieLogin',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'fmovie_login' ),
			'minPassword' => FMOVIE_LOGIN_MIN_PASSWORD,
			'text'        => array(
				'sending'   => __( 'Sending user info, please wait...', 'fmovie' ),
				'failed'    => __( 'Something went wrong. Please try again.', 'fmovie' ),
				'required'  => __( 'This field is required', 'fmovie' ),
				'email'     => __( 'Please enter a valid email address', 'fmovie' ),
				'equalTo'   => __( 'Please enter the same value again.', 'fmovie' ),
				/* translators: %d: number of characters. */
				'minLength' => __( 'Enter at least %d characters', 'fmovie' ),
				'username'  => __( 'Letters, numbers and underscores only', 'fmovie' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'fmovie_login_scripts', 20 );

/**
 * Common checks of the three requests: feature on, valid nonce, not too many
 * attempts from the same address. Answers and stops when one fails.
 *
 * @param string $bucket Name of the attempt counter.
 * @param int    $limit  Attempts allowed inside the window.
 * @param int    $window Window length in seconds.
 */
function fmovie_login_guard( string $bucket, int $limit, int $window ): void {
	if ( ! fmovie_login_enabled() ) {
		wp_send_json_error( array( 'message' => __( 'Sign in is not available.', 'fmovie' ) ), 403 );
	}
	if ( ! check_ajax_referer( 'fmovie_login', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Your session has expired. Reload the page and try again.', 'fmovie' ) ), 403 );
	}
	if ( fmovie_rate_limited( $bucket, $limit, $window ) ) {
		wp_send_json_error( array( 'message' => __( 'Too many attempts. Please try again later.', 'fmovie' ) ), 429 );
	}
}

/**
 * Reads a text field of the request.
 *
 * @param string $name Field name.
 * @return string
 */
function fmovie_login_field( string $name ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in fmovie_login_guard().
	return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) ) : '';
}

/**
 * Reads a password of the request.
 *
 * Passwords are neither unslashed nor sanitized: WordPress hashes them exactly
 * as they arrive (wp-login.php does the same), so any change here would lock
 * out accounts whose password has a quote or a backslash.
 *
 * @param string $name Field name.
 * @return string
 */
function fmovie_login_password( string $name ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- see above.
	return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? $_POST[ $name ] : '';
}

/**
 * Signs the visitor in.
 */
function fmovie_login_ajax_signin(): void {
	fmovie_login_guard( 'login', 10, 10 * MINUTE_IN_SECONDS );

	$user = wp_signon(
		array(
			'user_login'    => fmovie_login_field( 'username' ),
			'user_password' => fmovie_login_password( 'password' ),
			'remember'      => true,
		)
	);

	if ( is_wp_error( $user ) ) {
		// One answer for every failure: never tell which half was wrong.
		wp_send_json_error( array( 'message' => __( 'Wrong username or password.', 'fmovie' ) ) );
	}

	wp_send_json_success(
		array(
			'message' => __( 'Login successful, redirecting...', 'fmovie' ),
			'reload'  => true,
		)
	);
}
add_action( 'wp_ajax_nopriv_fmovie_login', 'fmovie_login_ajax_signin' );

/**
 * Creates an account and signs the new user in.
 */
function fmovie_login_ajax_signup(): void {
	fmovie_login_guard( 'signup', 5, HOUR_IN_SECONDS );

	if ( ! fmovie_signup_enabled() ) {
		wp_send_json_error( array( 'message' => __( 'User registration is currently not allowed.', 'fmovie' ) ), 403 );
	}

	$login    = fmovie_login_field( 'username' );
	$email    = fmovie_login_field( 'email' );
	$password = fmovie_login_password( 'password' );
	$errors   = array();

	if ( '' === $login ) {
		$errors['username'] = __( 'This field is required', 'fmovie' );
	} elseif ( ! preg_match( '/^\w{2,60}$/', $login ) || ! validate_username( $login ) ) {
		$errors['username'] = __( 'Letters, numbers and underscores only', 'fmovie' );
	} elseif ( username_exists( $login ) ) {
		$errors['username'] = __( 'This username is already taken.', 'fmovie' );
	}

	if ( '' === $email ) {
		$errors['email'] = __( 'This field is required', 'fmovie' );
	} elseif ( ! is_email( $email ) ) {
		$errors['email'] = __( 'Please enter a valid email address', 'fmovie' );
	} elseif ( email_exists( $email ) ) {
		$errors['email'] = __( 'This email is already registered', 'fmovie' );
	}

	if ( strlen( $password ) < FMOVIE_LOGIN_MIN_PASSWORD ) {
		/* translators: %d: number of characters. */
		$errors['password'] = sprintf( __( 'Enter at least %d characters', 'fmovie' ), FMOVIE_LOGIN_MIN_PASSWORD );
	} elseif ( fmovie_login_password( 'password2' ) !== $password ) {
		$errors['password2'] = __( 'Please enter the same value again.', 'fmovie' );
	}

	if ( $errors ) {
		wp_send_json_error(
			array(
				'message' => __( 'Please check the fields below.', 'fmovie' ),
				'errors'  => $errors,
			)
		);
	}

	// Lets anti-spam and membership plugins veto the registration, as they
	// would on the standard WordPress form.
	$veto = apply_filters( 'registration_errors', new WP_Error(), $login, $email );
	if ( is_wp_error( $veto ) && $veto->has_errors() ) {
		wp_send_json_error( array( 'message' => wp_strip_all_tags( $veto->get_error_message() ) ) );
	}

	$user_id = wp_insert_user(
		array(
			'user_login' => $login,
			'user_email' => $email,
			'user_pass'  => $password,
			'role'       => get_option( 'default_role' ),
		)
	);
	if ( is_wp_error( $user_id ) ) {
		wp_send_json_error( array( 'message' => wp_strip_all_tags( $user_id->get_error_message() ) ) );
	}

	wp_new_user_notification( $user_id, null, 'admin' );
	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id );

	wp_send_json_success(
		array(
			'message' => __( 'Signup successful', 'fmovie' ),
			'reload'  => true,
		)
	);
}
add_action( 'wp_ajax_nopriv_fmovie_signup', 'fmovie_login_ajax_signup' );

/**
 * E-mails the password reset link.
 *
 * The answer is the same whether or not the account exists, so the form
 * cannot be used to find out who is registered.
 */
function fmovie_login_ajax_lostpassword(): void {
	fmovie_login_guard( 'lostpassword', 5, HOUR_IN_SECONDS );

	$login = fmovie_login_field( 'email' );
	if ( '' === $login ) {
		wp_send_json_error(
			array(
				'message' => __( 'Please enter your Username or E-mail address', 'fmovie' ),
				'errors'  => array( 'email' => __( 'This field is required', 'fmovie' ) ),
			)
		);
	}

	retrieve_password( $login );

	wp_send_json_success(
		array(
			'message' => __( 'If that account exists, we have just sent it an email with password reset instructions.', 'fmovie' ),
			'reload'  => false,
		)
	);
}
add_action( 'wp_ajax_nopriv_fmovie_lostpassword', 'fmovie_login_ajax_lostpassword' );
