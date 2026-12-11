<?php
/**
 * Theme options: the "FMovies" page in the dashboard and the texts and
 * switches the templates read.
 *
 * Everything is described once, in three tables:
 *  - fmovie_options_texts(): the texts the owner can replace. Each one becomes
 *    a constant (SLOGAN, APIKEY...) holding the saved text or its default.
 *  - fmovie_options_switches(): the switches and their defaults.
 *  - fmovie_options_tabs(): the tabs of the page and their fields.
 * The page is built with the WordPress Settings API, so saving, checks and
 * notices are the ones of every WordPress settings screen.
 *
 * The words of the site itself (Season, Watch Now...) are not options: they
 * are translated through the language files in /languages.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

const FMOVIE_OPTIONS_PAGE = 'fmovie-settings';

/**
 * Replaceable texts: constant => array( option name, default text ).
 *
 * "{site}" in a default stands for the site's host name.
 *
 * @return array<string,array{0:string,1:string}>
 */
function fmovie_options_texts(): array {
	return array(
		// General.
		'APIKEY'        => array( 'admin_apikey', '' ),
		'APILANGUAGE'   => array( 'admin_apilanguage', 'en-US' ),
		// Appearance.
		'DESCHOME'      => array( 'admin_deschome', '{site}  - the ultimate online movie streaming website that brings the magic of cinema to your fingertips. With a vast and diverse database, as well as a multitude of exciting features, {site} offers an unparalleled movie-watching experience for film enthusiasts worldwide.

  At {site}, we take pride in our extensive database that encompasses a wide range of movies from various genres, eras, and countries. From Hollywood blockbusters to independent gems, we have something for everyone. Our database is continuously updated with the latest releases, ensuring that you stay up-to-date with the hottest films in the industry.

One of the standout features of {site} is our personalized recommendation system. Our sophisticated algorithms analyze your viewing history, preferences, and ratings to curate a customized list of movie recommendations tailored specifically to your tastes. Discover new films you\'ll love and embark on exciting cinematic adventures you never knew existed.

In addition to our large database and personalized recommendations, {site} offers high-quality streaming for an immersive viewing experience. Enjoy movies in stunning high-definition resolution, accompanied by crisp audio, bringing the theater experience right to your home. Our adaptive streaming technology ensures smooth playback, adjusting to your internet connection for uninterrupted enjoyment.

{site} also understands the importance of convenience and accessibility. Our platform is compatible with various devices, including laptops, tablets, and smartphones, allowing you to watch movies anytime, anywhere. Whether you\'re at home or on the go, {site} keeps you connected to your favorite films.

Furthermore, {site} fosters a vibrant community of movie enthusiasts. Engage in discussions, share reviews, and interact with fellow cinephiles through our dedicated forums and social features. Connect with like-minded individuals, exchange recommendations, and dive deeper into the world of cinema.

In summary, {site} is the ultimate online movie streaming destination, offering a vast database, personalized recommendations, high-quality streaming, device compatibility, and an engaging community. Prepare to be captivated by the world of cinema as you embark on a cinematic journey like no other. Welcome to {site}, where movies come to life.' ),
		'SLOGAN'        => array( 'admin_slogan', '{site} is top of free streaming website, where to watch movies online free without registration required. With a big database and great features, we\'re confident. {site} is the best free movies online website in the space that you can\'t simply miss!' ),
		// Advertising.
		'SPONSOR1'      => array( 'admin_sponsor1', '' ),
		'BUTTON1'       => array( 'admin_button1', 'ADVERTISE HERE' ),
		'SPONSOR2'      => array( 'admin_sponsor2', '' ),
		'BUTTON2'       => array( 'admin_button2', 'ADVERTISING' ),
	);
}

/**
 * Switches and choices: option name => default value.
 *
 * Switches hold 1 (on) or 2 (off), as they always have.
 *
 * @return array<string,int|string>
 */
function fmovie_options_switches(): array {
	return array(
		'admin_color_style'   => 'green',
		'admin_login'         => 2,
		'admin_slider'        => 2,
		'admin_reccomended'   => 2,
		'admin_trend'         => 2,
		'admin_latest_movies' => 1,
		'admin_latest_series' => 1,
		'admin_related_post'  => 2,
		'admin_sharebuttons'  => 2,
		'admin_sponsor'       => 2,
		'admin_credit'        => 1,
	);
}

/**
 * Embed servers the owner has entered, each as name, movie address and TV
 * address. The theme ships with none: a fresh install lists no server until
 * the owner adds one here.
 *
 * Address placeholders: {tmdb}, {imdb}, {season}, {episode}.
 *
 * @return array<int,array{name:string,movie:string,tv:string}>
 */
function fmovie_servers(): array {
	$saved = get_option( 'admin_servers', array() );

	return is_array( $saved ) ? array_values( $saved ) : array();
}

/**
 * Cleans the server list before it is saved: trims names, keeps the address
 * placeholders (esc_url_raw would drop the braces), drops empty rows.
 *
 * @param mixed $value Raw value from the form.
 * @return array<int,array{name:string,movie:string,tv:string}>
 */
function fmovie_servers_sanitize( mixed $value ): array {
	$clean = array();

	foreach ( is_array( $value ) ? $value : array() as $row ) {
		$name  = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
		$movie = fmovie_server_address( (string) ( $row['movie'] ?? '' ) );
		$tv    = fmovie_server_address( (string) ( $row['tv'] ?? '' ) );

		if ( '' !== $name || '' !== $movie || '' !== $tv ) {
			$clean[] = array(
				'name'  => $name,
				'movie' => $movie,
				'tv'    => $tv,
			);
		}
	}

	return $clean;
}

/**
 * Cleans one server address while keeping its {tmdb}/{imdb}/{season}/{episode}
 * placeholders, which a URL filter would strip.
 */
function fmovie_server_address( string $url ): string {
	$url = trim( $url );
	if ( '' === $url ) {
		return '';
	}

	$marks   = array( '{tmdb}', '{imdb}', '{season}', '{episode}' );
	$holders = array( 'FMTMDB', 'FMIMDB', 'FMSEASON', 'FMEPISODE' );

	return str_replace( $holders, $marks, esc_url_raw( str_replace( $marks, $holders, $url ) ) );
}

/**
 * Options of the old "Translate" page, replaced by the language files.
 *
 * @return string[]
 */
function fmovie_options_retired(): array {
	return array( 'admin_textlatest', 'admin_txtrecently_updated', 'admin_textfilter', 'admin_textviewall', 'admin_recommended', 'admin_txttrending', 'admin_trending', 'admin_txtmovies', 'admin_txtmoviesmini', 'admin_tvseries', 'admin_tvseriesmini', 'admin_genre', 'admin_year', 'admin_country', 'admin_search', 'admin_creator', 'admin_stars', 'admin_season', 'admin_episode', 'admin_director', 'admin_share', 'admin_txtreport', 'admin_trailer', 'admin_txtlight', 'admin_watch', 'admin_txtcomments', 'admin_mostwatched', 'admin_related', 'admin_textautoembed', 'admin_txttopsearch', 'admin_txtgotohomepage', 'admin_disqus', 'admin_comments', 'admin_server_1_text', 'admin_server_2_text', 'admin_server_3_text', 'admin_server_2', 'admin_server_3' );
}

/**
 * Default text of a constant, with the site name filled in.
 */
function fmovie_options_default( string $constant ): string {
	$texts = fmovie_options_texts();
	$host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );

	return str_replace( '{site}', ucfirst( $host ), $texts[ $constant ][1] );
}

/**
 * Saved text of an option, ready to use.
 *
 * Older versions stored the texts escaped and with backslashes; undoing that
 * here is harmless for the ones saved since.
 */
function fmovie_options_saved_text( string $option ): string {
	return html_entity_decode( stripslashes( (string) get_option( $option, '' ) ), ENT_QUOTES );
}

// The constants the templates use: saved text, or the default when empty.
foreach ( fmovie_options_texts() as $fmovie_constant => $fmovie_text ) {
	if ( ! defined( $fmovie_constant ) ) {
		$fmovie_saved = fmovie_options_saved_text( $fmovie_text[0] );
		define( $fmovie_constant, '' !== $fmovie_saved ? $fmovie_saved : fmovie_options_default( $fmovie_constant ) );
	}
}
unset( $fmovie_constant, $fmovie_text, $fmovie_saved );

/**
 * Creates the options that do not exist yet and drops the retired ones
 * (theme setup).
 *
 * Texts start empty, which means "use the default". Having the rows also
 * spares WordPress a database query for each missing one on every page.
 */
function fmovie_options_install(): void {
	foreach ( fmovie_options_texts() as $text ) {
		add_option( $text[0], '' );
	}
	foreach ( fmovie_options_switches() as $option => $default ) {
		add_option( $option, $default );
	}
	add_option( 'admin_servers', array() );
	foreach ( fmovie_options_retired() as $option ) {
		delete_option( $option );
	}
}

/**
 * Puts every option back to its default.
 */
function fmovie_options_reset(): void {
	foreach ( fmovie_options_texts() as $text ) {
		update_option( $text[0], '' );
	}
	foreach ( fmovie_options_switches() as $option => $default ) {
		update_option( $option, $default );
	}
	update_option( 'admin_servers', array() );
}

/*
 * ---------------------------------------------------------------------------
 * Settings page
 * ---------------------------------------------------------------------------
 */

/**
 * A text field.
 *
 * @param string $constant Constant the text feeds.
 * @param string $label    Field label.
 * @param string $help     Optional explanation (may contain links).
 * @param string $type     "text" or "textarea".
 */
function fmovie_options_text_field( string $constant, string $label, string $help = '', string $type = 'text', string $placeholder = '' ): array {
	return array(
		'type'        => $type,
		'name'        => fmovie_options_texts()[ $constant ][0],
		'constant'    => $constant,
		'label'       => $label,
		'help'        => $help,
		'placeholder' => $placeholder,
	);
}

/**
 * An on / off switch.
 *
 * @param string $name  Option name.
 * @param string $label Field label.
 * @param string $text  What ticking the box does.
 * @param string $help  Optional explanation.
 */
function fmovie_options_switch_field( string $name, string $label, string $text, string $help = '' ): array {
	return array(
		'type'  => 'switch',
		'name'  => $name,
		'label' => $label,
		'text'  => $text,
		'help'  => $help,
	);
}

/**
 * Tabs of the page: slug => title and sections, each with its fields.
 */
function fmovie_options_tabs(): array {
	static $tabs = null;

	if ( null !== $tabs ) {
		return $tabs;
	}

	$link = static fn( string $url, string $text ): string => '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>';

	$tabs = array(
		'general'     => array(
			'title'    => __( 'General', 'fmovie' ),
			'sections' => array(
				array(
					'title'  => __( 'The Movie Database', 'fmovie' ),
					'help'   => __( 'Titles, posters and episodes are read from TMDB.', 'fmovie' ),
					'fields' => array(
						fmovie_options_text_field(
							'APIKEY',
							__( 'API key', 'fmovie' ),
							/* translators: %s: link to the TMDB documentation. */
							sprintf( __( 'Your TMDB API key. %s', 'fmovie' ), $link( 'https://developer.themoviedb.org/docs/getting-started', __( 'How to get one', 'fmovie' ) ) )
						),
						fmovie_options_text_field(
							'APILANGUAGE',
							__( 'Language', 'fmovie' ),
							/* translators: %s: link to the TMDB documentation. */
							sprintf( __( 'Language of titles and plots, for example en-US, es-ES, fr-FR, it-IT, de-DE, pt-BR, hi-IN. %s', 'fmovie' ), $link( 'https://developer.themoviedb.org/docs/languages', __( 'All languages', 'fmovie' ) ) )
						),
					),
				),
			),
		),
		'home'        => array(
			'title'    => __( 'Home', 'fmovie' ),
			'sections' => array(
				array(
					'title'  => __( 'Home page', 'fmovie' ),
					'fields' => array(
						fmovie_options_switch_field( 'admin_slider', __( 'Slider', 'fmovie' ), __( 'Show the slider', 'fmovie' ), __( 'It lists the titles of the "Slider" category.', 'fmovie' ) ),
						fmovie_options_switch_field( 'admin_reccomended', __( 'Recommended', 'fmovie' ), __( 'Show the recommended tabs', 'fmovie' ), __( 'They list the titles of the "Recommended" category.', 'fmovie' ) ),
						fmovie_options_switch_field( 'admin_trend', __( 'Trending', 'fmovie' ), __( 'Show the trending row', 'fmovie' ), __( 'It lists the titles of the "Trending" category.', 'fmovie' ) ),
						fmovie_options_switch_field( 'admin_latest_movies', __( 'Latest Movies', 'fmovie' ), __( 'Show the latest movies', 'fmovie' ) ),
						fmovie_options_switch_field( 'admin_latest_series', __( 'Latest TV Series', 'fmovie' ), __( 'Show the latest TV series', 'fmovie' ) ),
					),
				),
				array(
					'title'  => __( 'Whole site', 'fmovie' ),
					'fields' => array(
						fmovie_options_switch_field( 'admin_login', __( 'Login', 'fmovie' ), __( 'Show the Login / Logout button in the header', 'fmovie' ), __( 'New accounts can sign up only while "Anyone can register" is ticked in Settings > General.', 'fmovie' ) ),
						fmovie_options_switch_field( 'admin_related_post', __( 'Related titles', 'fmovie' ), __( 'Show "You may also like" under every title', 'fmovie' ) ),
						fmovie_options_switch_field( 'admin_sharebuttons', __( 'Share buttons', 'fmovie' ), __( 'Show the social sharing buttons', 'fmovie' ) ),
						fmovie_options_switch_field( 'admin_credit', __( 'Footer credit', 'fmovie' ), __( 'Show the theme credit in the footer', 'fmovie' ), __( 'A small link to the theme. Keeping it helps other people find FMovies.', 'fmovie' ) ),
					),
				),
			),
		),
		'appearance'  => array(
			'title'    => __( 'Appearance', 'fmovie' ),
			'sections' => array(
				array(
					'fields' => array(
						array(
							'type'  => 'color',
							'name'  => 'admin_color_style',
							'label' => __( 'Theme color', 'fmovie' ),
							'help'  => '',
						),
						fmovie_options_text_field( 'DESCHOME', __( 'Home description', 'fmovie' ), __( 'Text under the search box of the front page. Leave empty for the standard text.', 'fmovie' ), 'textarea' ),
						fmovie_options_text_field( 'SLOGAN', __( 'Footer description', 'fmovie' ), __( 'Text of the footer. Leave empty for the standard text.', 'fmovie' ), 'textarea' ),
					),
				),
			),
		),
		'advertising' => array(
			'title'    => __( 'Advertising', 'fmovie' ),
			'sections' => array(
				array(
					'fields' => array(
						fmovie_options_switch_field( 'admin_sponsor', __( 'Banners', 'fmovie' ), __( 'Show the two banners', 'fmovie' ) ),
						fmovie_options_text_field( 'SPONSOR1', __( 'Link of banner 1', 'fmovie' ), __( 'Where the banner sends people when clicked.', 'fmovie' ), 'text', 'https://example.com' ),
						fmovie_options_text_field( 'BUTTON1', __( 'Text of banner 1', 'fmovie' ) ),
						fmovie_options_text_field( 'SPONSOR2', __( 'Link of banner 2', 'fmovie' ), __( 'Where the banner sends people when clicked.', 'fmovie' ), 'text', 'https://example.com' ),
						fmovie_options_text_field( 'BUTTON2', __( 'Text of banner 2', 'fmovie' ) ),
					),
				),
			),
		),
		'player'      => array(
			'title'    => __( 'Player', 'fmovie' ),
			'sections' => array(
				array(
					'fields' => array(
						array(
							'type'  => 'servers',
							'name'  => 'admin_servers',
							'label' => __( 'Servers', 'fmovie' ),
							'help'  => __( 'The theme comes with no server. Add your own: a name, the movie address and the TV address. Leave the list empty to show no player source at all.', 'fmovie' ),
						),
					),
				),
			),
		),
		'reset'       => array(
			'title'    => __( 'Reset', 'fmovie' ),
			'sections' => array(),
		),
	);

	return $tabs;
}

/**
 * Tab being shown.
 */
function fmovie_options_current_tab(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects which tab to show.
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

	return array_key_exists( $tab, fmovie_options_tabs() ) ? $tab : 'general';
}

/**
 * Address of a tab.
 */
function fmovie_options_url( string $tab = 'general' ): string {
	return add_query_arg(
		array(
			'page' => FMOVIE_OPTIONS_PAGE,
			'tab'  => 'general' === $tab ? false : $tab,
		),
		admin_url( 'admin.php' )
	);
}

/**
 * What a field may hold: the check run before its value is saved.
 */
function fmovie_options_sanitizer( array $field ): callable {
	return match ( $field['type'] ) {
		'switch'  => static fn( mixed $value ): int => 1 === (int) $value ? 1 : 2,
		'color'   => static fn( mixed $value ): string => is_string( $value ) && isset( FMOVIE_COLORS[ $value ] ) ? $value : fmovie_color_scheme(),
		'servers' => 'fmovie_servers_sanitize',
		// Texts may carry simple formatting (links, bold), never scripts.
		default   => static fn( mixed $value ): string => trim( wp_kses_post( (string) $value ) ),
	};
}

/**
 * Registers every option, section and field with the Settings API.
 */
function fmovie_options_register(): void {
	foreach ( fmovie_options_tabs() as $tab => $data ) {
		$group = 'fmovie_' . $tab;

		foreach ( $data['sections'] as $index => $section ) {
			$section_id = $group . '_' . $index;
			$help       = $section['help'] ?? '';

			add_settings_section(
				$section_id,
				$section['title'] ?? '',
				static function () use ( $help ): void {
					echo $help ? '<p>' . esc_html( $help ) . '</p>' : '';
				},
				$group
			);

			foreach ( $section['fields'] as $field ) {
				register_setting( $group, $field['name'], array( 'sanitize_callback' => fmovie_options_sanitizer( $field ) ) );

				add_settings_field(
					$field['name'],
					$field['label'],
					'fmovie_options_render_field',
					$group,
					$section_id,
					$field + ( in_array( $field['type'], array( 'switch', 'color' ), true ) ? array() : array( 'label_for' => $field['name'] ) )
				);
			}
		}
	}
}
add_action( 'admin_init', 'fmovie_options_register' );

/**
 * Adds the "FMovies" menu.
 */
function fmovie_options_menu(): void {
	add_menu_page( 'FMovies', 'FMovies', 'manage_options', FMOVIE_OPTIONS_PAGE, 'fmovie_options_render', 'dashicons-controls-play', 61 );
	add_submenu_page( FMOVIE_OPTIONS_PAGE, __( 'Settings', 'fmovie' ), __( 'Settings', 'fmovie' ), 'manage_options', FMOVIE_OPTIONS_PAGE, 'fmovie_options_render' );
}
add_action( 'admin_menu', 'fmovie_options_menu' );

/**
 * The few styles of the page, on that page only.
 */
function fmovie_options_assets( string $hook ): void {
	if ( 'toplevel_page_' . FMOVIE_OPTIONS_PAGE === $hook ) {
		wp_enqueue_style( 'fmovie-settings', get_template_directory_uri() . '/admin/css/settings.css', array(), FMOVIE_VERSION );
		wp_enqueue_script( 'fmovie-settings', get_template_directory_uri() . '/admin/js/settings.js', array(), FMOVIE_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'fmovie_options_assets' );

/**
 * Prints one field.
 *
 * @param array $field Field description.
 */
function fmovie_options_render_field( array $field ): void {
	$name = $field['name'];
	$help = $field['help'] ?? '';

	switch ( $field['type'] ) {
		case 'switch':
			printf(
				'<label for="%1$s"><input type="checkbox" id="%1$s" name="%1$s" value="1"%2$s> %3$s</label>',
				esc_attr( $name ),
				checked( 1, (int) get_option( $name, fmovie_options_switches()[ $name ] ?? 2 ), false ),
				esc_html( $field['text'] )
			);
			break;

		case 'color':
			echo '<fieldset class="fmovie-colors"><legend class="screen-reader-text">' . esc_html( $field['label'] ) . '</legend>';
			foreach ( FMOVIE_COLORS as $scheme => $color ) {
				printf(
					'<label><input type="radio" name="%1$s" value="%2$s"%3$s><span style="background:%4$s"></span>%5$s</label>',
					esc_attr( $name ),
					esc_attr( $scheme ),
					checked( fmovie_color_scheme(), $scheme, false ),
					esc_attr( $color ),
					esc_html( fmovie_color_name( $scheme ) )
				);
			}
			echo '</fieldset>';
			break;

		case 'servers':
			fmovie_options_render_servers( $name );
			break;

		case 'textarea':
			printf(
				'<textarea id="%1$s" name="%1$s" class="large-text" rows="6" placeholder="%2$s">%3$s</textarea>',
				esc_attr( $name ),
				esc_attr( $field['placeholder'] ?: fmovie_options_default( $field['constant'] ) ),
				esc_textarea( fmovie_options_saved_text( $name ) )
			);
			break;

		default:
			printf(
				'<input type="text" id="%1$s" name="%1$s" class="regular-text" value="%2$s" placeholder="%3$s">',
				esc_attr( $name ),
				esc_attr( fmovie_options_saved_text( $name ) ),
				esc_attr( $field['placeholder'] ?: fmovie_options_default( $field['constant'] ) )
			);
	}

	if ( $help ) {
		echo '<p class="description">' . wp_kses_post( $help ) . '</p>';
	}
}

/**
 * Prints the repeatable server list: a row of name, movie address and TV
 * address, with add and remove. admin/js/settings.js clones the template row.
 *
 * @param string $name Option name (admin_servers).
 */
function fmovie_options_render_servers( string $name ): void {
	$servers = fmovie_servers();
	$row     = static function ( int $index, array $server ) use ( $name ): void {
		printf(
			'<div class="fmovie-server">
				<p><label>%1$s<br><input type="text" name="%2$s[%3$d][name]" value="%4$s" class="regular-text" placeholder="%5$s"></label></p>
				<p><label>%6$s<br><input type="text" name="%2$s[%3$d][movie]" value="%7$s" class="large-text code" placeholder="%8$s"></label></p>
				<p><label>%9$s<br><input type="text" name="%2$s[%3$d][tv]" value="%10$s" class="large-text code" placeholder="%11$s"></label></p>
				<p><button type="button" class="button-link fmovie-server-remove">%12$s</button></p>
			</div>',
			esc_html__( 'Name', 'fmovie' ),
			esc_attr( $name ),
			$index,
			esc_attr( $server['name'] ?? '' ),
			esc_attr__( 'e.g. Server 1', 'fmovie' ),
			esc_html__( 'Movie address', 'fmovie' ),
			esc_attr( $server['movie'] ?? '' ),
			'https://example.com/movie/{imdb}',
			esc_html__( 'TV address', 'fmovie' ),
			esc_attr( $server['tv'] ?? '' ),
			'https://example.com/tv/{tmdb}/{season}/{episode}',
			esc_html__( 'Remove', 'fmovie' )
		);
	};

	echo '<div class="fmovie-servers" data-name="' . esc_attr( $name ) . '">';
	echo '<div class="fmovie-server-list">';
	foreach ( $servers as $index => $server ) {
		$row( (int) $index, $server );
	}
	echo '</div>';

	echo '<p class="fmovie-server-empty"' . ( $servers ? ' hidden' : '' ) . '>' . esc_html__( 'No server yet.', 'fmovie' ) . '</p>';
	echo '<p><button type="button" class="button fmovie-server-add">' . esc_html__( 'Add server', 'fmovie' ) . '</button></p>';

	echo '<p class="description">';
	printf(
		/* translators: %s: list of the placeholders, already formatted. */
		esc_html__( 'In the addresses you can use these placeholders: %s. The theme replaces them with the real values.', 'fmovie' ),
		'<code>{tmdb}</code>, <code>{imdb}</code>, <code>{season}</code>, <code>{episode}</code>'
	);
	echo '</p>';

	// The empty row cloned by the script when "Add server" is pressed.
	echo '<template class="fmovie-server-template">';
	$row( 0, array() );
	echo '</template>';
	echo '</div>';
}

/**
 * Prints the page: tabs and the form of the current one.
 */
function fmovie_options_render(): void {
	$tabs    = fmovie_options_tabs();
	$current = fmovie_options_current_tab();
	?>
	<div class="wrap fmovie-settings">
		<h1>FMovies <span class="title-count"><?php echo esc_html( FMOVIE_VERSION ); ?></span></h1>
		<?php settings_errors(); ?>
		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Settings', 'fmovie' ); ?>">
			<?php foreach ( $tabs as $tab => $data ) : ?>
				<a class="nav-tab<?php echo $tab === $current ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( fmovie_options_url( $tab ) ); ?>"<?php echo $tab === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $data['title'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php if ( 'reset' === $current ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fmovie_reset_options">
				<?php wp_nonce_field( 'fmovie_reset_options' ); ?>
				<h2><?php esc_html_e( 'Restore the default settings', 'fmovie' ); ?></h2>
				<p><?php esc_html_e( 'Every setting of these tabs goes back to its starting value. Titles, pages, menus and widgets are not touched.', 'fmovie' ); ?></p>
				<p><label for="fmovie-reset-confirm"><input type="checkbox" id="fmovie-reset-confirm" name="confirm" value="1" required> <?php esc_html_e( 'Yes, reset the settings', 'fmovie' ); ?></label></p>
				<?php submit_button( __( 'Reset settings', 'fmovie' ), 'delete' ); ?>
			</form>
		<?php else : ?>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'fmovie_' . $current );
				do_settings_sections( 'fmovie_' . $current );
				submit_button();
				?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Handles the Reset form.
 */
function fmovie_options_handle_reset(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'fmovie' ), 403 );
	}

	check_admin_referer( 'fmovie_reset_options' );

	if ( ! empty( $_POST['confirm'] ) ) {
		fmovie_options_reset();
		add_settings_error( 'fmovie', 'fmovie_reset', __( 'The settings are back to their default values.', 'fmovie' ), 'success' );
		set_transient( 'settings_errors', get_settings_errors(), 30 );
	}

	wp_safe_redirect( add_query_arg( 'settings-updated', 'true', fmovie_options_url( 'reset' ) ) );
	exit;
}
add_action( 'admin_post_fmovie_reset_options', 'fmovie_options_handle_reset' );
