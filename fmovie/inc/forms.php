<?php
/**
 * Contact and request forms.
 *
 * [fmovie_form id="contact"] and [fmovie_form id="request"] print a form whose
 * submissions are e-mailed to the site administrator. Pages written for the
 * Contact Form 7 plugin keep working: its shortcode is answered here too.
 *
 * Spam is kept out without any external service: a signed timestamp (forms
 * sent within seconds, or kept open for many hours, are refused), a field
 * hidden from people that only robots fill in, and a limit of messages per
 * visitor and per hour.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * The forms of the site.
 *
 * @return array<string,array>
 */
function fmovie_forms(): array {
	return array(
		'contact' => array(
			'group'   => 'form-group',
			'submit'  => __( 'Send', 'fmovie' ),
			'button'  => 'btn btn-primary w-100 mt-2 submit',
			'subject' => 'your-subject',
			'fields'  => array(
				'your-email'   => array(
					'label'    => __( 'Your email', 'fmovie' ),
					'type'     => 'email',
					'required' => true,
				),
				'your-subject' => array(
					'label' => __( 'Subject', 'fmovie' ),
					'type'  => 'text',
				),
				'your-message' => array(
					'label' => __( 'What we can help you with?', 'fmovie' ),
					'type'  => 'textarea',
					'mail'  => __( 'Message', 'fmovie' ),
				),
			),
		),
		'request' => array(
			'group'   => 'form-group lg',
			'submit'  => __( 'Send request', 'fmovie' ),
			'button'  => 'submit w-100 btn btn-lg mt-4 btn-primary',
			'subject' => 'your-subject',
			'fields'  => array(
				'your-email'   => array(
					'label'       => __( 'Your email', 'fmovie' ),
					'type'        => 'email',
					'required'    => true,
					'placeholder' => __( 'Your email', 'fmovie' ),
				),
				'your-subject' => array(
					'label'       => __( 'Title', 'fmovie' ),
					'type'        => 'text',
					'required'    => true,
					'placeholder' => __( 'Movie/TV name', 'fmovie' ),
				),
				'link'         => array(
					'label'       => __( 'Link to IMDb or any if possible', 'fmovie' ),
					'type'        => 'url',
					'required'    => true,
					'placeholder' => __( 'Enter link here', 'fmovie' ),
					'mail'        => __( 'Link', 'fmovie' ),
				),
				'message'      => array(
					'label'       => __( 'Description', 'fmovie' ),
					'type'        => 'textarea',
					'required'    => true,
					'placeholder' => __( 'More details about it if possible', 'fmovie' ),
				),
			),
		),
	);
}

/**
 * Validates a submission and e-mails it.
 *
 * @param string $form_id Form key.
 * @param array  $input   Posted values, unslashed.
 * @return array status (sent, invalid, spam, failed), message, errors
 *               (field => message) and values.
 */
function fmovie_form_process( string $form_id, array $input ): array {
	$forms = fmovie_forms();
	$form  = $forms[ $form_id ] ?? null;
	$error = __( 'There was an error trying to send your message. Please try again later.', 'fmovie' );

	if ( ! $form ) {
		return array( 'status' => 'failed', 'message' => $error, 'errors' => array(), 'values' => array() );
	}

	// Clean and check every field.
	$values = array();
	$errors = array();
	foreach ( $form['fields'] as $name => $field ) {
		$raw   = isset( $input[ $name ] ) && is_scalar( $input[ $name ] ) ? trim( (string) $input[ $name ] ) : '';
		$limit = 'textarea' === $field['type'] ? 2000 : 400;

		if ( 'textarea' === $field['type'] ) {
			$value = sanitize_textarea_field( $raw );
		} elseif ( 'email' === $field['type'] ) {
			$value = sanitize_text_field( $raw );
		} elseif ( 'url' === $field['type'] ) {
			// People type "imdb.com/title/…" without the scheme.
			$value = ( '' !== $raw && ! preg_match( '#^https?://#i', $raw ) && str_contains( $raw, '.' ) ) ? 'http://' . $raw : $raw;
			$value = sanitize_text_field( $value );
		} else {
			$value = sanitize_text_field( $raw );
		}
		$values[ $name ] = $value;

		if ( '' === $value ) {
			if ( ! empty( $field['required'] ) ) {
				$errors[ $name ] = __( 'Please fill out this field.', 'fmovie' );
			}
		} elseif ( mb_strlen( $value ) > $limit ) {
			$errors[ $name ] = __( 'This field has a too long input.', 'fmovie' );
		} elseif ( 'email' === $field['type'] && ! is_email( $value ) ) {
			$errors[ $name ] = __( 'Please enter an email address.', 'fmovie' );
		} elseif ( 'url' === $field['type'] && ( esc_url_raw( $value, array( 'http', 'https' ) ) !== $value || ! wp_parse_url( $value, PHP_URL_HOST ) ) ) {
			$errors[ $name ] = __( 'Please enter a URL.', 'fmovie' );
		}
	}

	$result = array( 'values' => $values, 'errors' => $errors );

	// Robots: filled the hidden field, posted from elsewhere, answered in
	// under three seconds, or replayed a form printed long ago. Nothing is
	// read from or written to the database for them.
	$age = fmovie_token_age( (string) ( $input['fmovie_token'] ?? '' ), 'fmovie_form' );
	if ( ! empty( $input['website'] ) || ! fmovie_same_site() || false === $age || $age < 3 || $age > DAY_IN_SECONDS ) {
		return $result + array( 'status' => 'spam', 'message' => $error );
	}

	$wait = fmovie_cooldown_left( 'form-' . $form_id );
	if ( $wait ) {
		return $result + array( 'status' => 'wait', 'message' => fmovie_cooldown_message( $wait ) );
	}

	if ( $errors ) {
		return $result + array(
			'status'  => 'invalid',
			'message' => __( 'One or more fields have an error. Please check and try again.', 'fmovie' ),
		);
	}

	// The message.
	$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$lines = array();
	foreach ( $form['fields'] as $name => $field ) {
		if ( '' === $values[ $name ] ) {
			continue;
		}
		$label   = $field['mail'] ?? $field['label'];
		$lines[] = 'textarea' === $field['type'] ? "\n{$label}:\n{$values[ $name ]}" : "{$label}: {$values[ $name ]}";
	}
	$lines[] = "\n-- \n" . sprintf(
		/* translators: 1: site name, 2: site address */
		__( 'This message was sent from a form on your website (%1$s %2$s).', 'fmovie' ),
		$site,
		home_url()
	);

	$subject = sprintf( '%1$s "%2$s"', $site, $values[ $form['subject'] ] );

	fmovie_cooldown_start( 'form-' . $form_id );
	$sent = fmovie_mail_admin( $subject, implode( "\n", $lines ), $values['your-email'] );

	if ( ! $sent ) {
		fmovie_cooldown_clear( 'form-' . $form_id );
		return $result + array( 'status' => 'failed', 'message' => $error );
	}

	return array(
		'status'  => 'sent',
		'message' => __( 'Thank you for your message. It has been sent.', 'fmovie' ),
		'errors'  => array(),
		'values'  => array(),
	);
}

/**
 * Remembers the outcome of a submission made without JavaScript, so that the
 * form can show it when the page is printed.
 *
 * @param string     $form_id Form key.
 * @param array|null $result  Outcome to remember; omit to read it.
 * @return array|null
 */
function fmovie_form_result( string $form_id, ?array $result = null ): ?array {
	static $results = array();

	if ( null !== $result ) {
		$results[ $form_id ] = $result;
	}

	return $results[ $form_id ] ?? null;
}

/**
 * Handles a form posted to its own page (browsers without JavaScript).
 */
function fmovie_form_handle_post(): void {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['fmovie_form'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form, protected by fmovie_form_process().
		return;
	}

	$form_id = sanitize_key( $_POST['fmovie_form'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	fmovie_form_result( $form_id, fmovie_form_process( $form_id, wp_unslash( $_POST ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
}
add_action( 'template_redirect', 'fmovie_form_handle_post' );

/**
 * AJAX: handles a form sent by assets/js/forms.js.
 */
function fmovie_form_ajax(): void {
	$form_id = sanitize_key( $_POST['fmovie_form'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form, protected by fmovie_form_process().
	$result  = fmovie_form_process( $form_id, wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	unset( $result['values'] );
	wp_send_json( $result );
}
add_action( 'wp_ajax_fmovie_form', 'fmovie_form_ajax' );
add_action( 'wp_ajax_nopriv_fmovie_form', 'fmovie_form_ajax' );

/**
 * Prints a form.
 *
 * @param array|string $atts Shortcode attributes: id (contact or request).
 * @return string
 */
function fmovie_form_shortcode( $atts ): string {
	$atts    = shortcode_atts( array( 'id' => 'contact', 'title' => '' ), $atts );
	$forms   = fmovie_forms();
	$form_id = sanitize_key( $atts['id'] );

	// Shortcodes written for Contact Form 7 carry that plugin's own ids.
	if ( ! isset( $forms[ $form_id ] ) ) {
		$form_id = ( 'd708142' === $form_id || false !== stripos( $atts['title'], 'request' ) ) ? 'request' : 'contact';
	}

	$form   = $forms[ $form_id ];
	$result = fmovie_form_result( $form_id );
	$status = $result['status'] ?? 'init';
	$dom_id = 'fmovie-form-' . $form_id;

	fmovie_script( 'fmovie-forms', 'forms' );

	ob_start();
	?>
<div class="fmovie-form" id="<?php echo esc_attr( $dom_id ); ?>">
<form action="#<?php echo esc_attr( $dom_id ); ?>" method="post" class="<?php echo esc_attr( $status ); ?>" novalidate data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
<div class="form-hidden">
	<input type="hidden" name="fmovie_form" value="<?php echo esc_attr( $form_id ); ?>">
	<input type="hidden" name="fmovie_token" value="<?php echo esc_attr( fmovie_token( 'fmovie_form' ) ); ?>">
	<label><?php esc_html_e( 'Leave this field empty', 'fmovie' ); ?> <input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>
</div>
	<?php
	foreach ( $form['fields'] as $name => $field ) :
		$field_id = $dom_id . '-' . $name;
		$value    = $result['values'][ $name ] ?? '';
		$error    = $result['errors'][ $name ] ?? '';
		$common   = sprintf(
			'id="%1$s" name="%2$s" class="form-control%3$s" maxlength="%4$d"%5$s%6$s',
			esc_attr( $field_id ),
			esc_attr( $name ),
			$error ? ' has-error' : '',
			'textarea' === $field['type'] ? 2000 : 400,
			empty( $field['required'] ) ? '' : ' required aria-required="true"',
			empty( $field['placeholder'] ) ? '' : ' placeholder="' . esc_attr( $field['placeholder'] ) . '"'
		);
		?>
<div class="<?php echo esc_attr( $form['group'] ); ?>">
	<p><label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
		<?php if ( 'textarea' === $field['type'] ) : ?>
<textarea cols="40" rows="3" <?php echo $common; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_textarea( $value ); ?></textarea>
		<?php else : ?>
<input size="40" type="<?php echo esc_attr( $field['type'] ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php echo $common; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php endif; ?>
		<?php echo $error ? '<span class="form-tip">' . esc_html( $error ) . '</span>' : ''; ?>
	</p>
</div>
	<?php endforeach; ?>
<p><input class="<?php echo esc_attr( $form['button'] ); ?>" type="submit" value="<?php echo esc_attr( $form['submit'] ); ?>"><span class="form-spinner"></span>
</p>
<div class="form-response" role="status" aria-live="polite"><?php echo esc_html( $result['message'] ?? '' ); ?></div>
</form>
</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Whether the page draws its form with Contact Form 7 itself.
 */
function fmovie_form_uses_cf7(): bool {
	return defined( 'WPCF7_VERSION' ) && has_shortcode( (string) get_post_field( 'post_content' ), 'contact-form-7' );
}

/**
 * Prints the form of the Contact and Request templates once.
 *
 * Pages from older installs still hold a form shortcode: it is dropped from
 * the text, so the form is not drawn twice.
 *
 * @param string $form_id Form id: contact or request.
 */
function fmovie_page_form( string $form_id ): void {
	if ( ! fmovie_form_uses_cf7() ) {
		echo fmovie_form_shortcode( array( 'id' => $form_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the form is already escaped.
	}
}

/**
 * Removes the form shortcodes from the text of the form pages.
 *
 * @param string $content Page text.
 * @return string
 */
function fmovie_form_page_content( string $content ): string {
	if ( is_page_template( array( 'pages/contact.php', 'pages/request.php' ) ) && ! fmovie_form_uses_cf7() ) {
		$content = (string) preg_replace( '/\[(?:fmovie_form|contact-form-7|contact-form)\b[^\]]*\]/', '', $content );
	}

	return $content;
}
add_filter( 'the_content', 'fmovie_form_page_content', 5 );
