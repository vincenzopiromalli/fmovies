<?php
/**
 * Front-end styles and scripts.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers a theme script with the settings object it reads.
 *
 * @param string $handle   Script handle; assets/js/<file>.js.
 * @param string $file     File name without extension.
 * @param string $name     Name of the global settings object, '' for none.
 * @param array  $settings Settings.
 */
function fmovie_script( string $handle, string $file, string $name = '', array $settings = array() ): void {
	wp_enqueue_script(
		$handle,
		get_template_directory_uri() . '/assets/js/' . $file . '.js',
		array(),
		FMOVIE_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( '' !== $name ) {
		$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
		$json  = preg_replace_callback( '~^ +~m', fn( $lead ) => str_repeat( '  ', intdiv( strlen( $lead[0] ), 4 ) ), wp_json_encode( $settings, $flags ) );
		wp_add_inline_script( $handle, 'var ' . $name . ' = ' . $json . ';', 'before' );
	}
}

function fmovie_scripts(): void {
	wp_enqueue_style( 'style', get_stylesheet_uri(), array(), FMOVIE_VERSION );

	if ( is_front_page() ) {
		return;
	}

	fmovie_script( 'script', 'script' );

	if ( is_single() ) {
		fmovie_watch_script();
	}

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'fmovie_scripts' );

/**
 * Script of the title page: player, episodes, rating, report, view counter.
 * The rating shortcode loads it on other pages too.
 */
function fmovie_watch_script(): void {
	if ( wp_script_is( 'fmovie-watch' ) ) {
		return;
	}

	$post_id = is_single() ? get_queried_object_id() : 0;

	fmovie_script(
		'fmovie-watch',
		'watch',
		'FMovieWatch',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'postId'      => $post_id,
			'reportToken' => fmovie_token( 'fmovie_report' ),
			'reportPause' => FMOVIE_COOLDOWN,
			/* translators: %d: minutes left. */
			'reportWait'  => __( 'You already sent a report. You can send another one in %d min.', 'fmovie' ),
			'reportThank' => __( 'Thanks for your report!', 'fmovie' ),
			'countView'   => $post_id && fmovie_counts_views(),
			'tv'          => $post_id ? fmovie_watch_tv_settings( $post_id ) : null,
		)
	);
}

/**
 * Fonts and icons live in the theme: the two used on every page are fetched
 * early, the posters' host is connected to early, and so is the large picture
 * at the top of the home and of a title.
 */
function fmovie_resource_hints(): void {
	$fonts = get_template_directory_uri() . '/assets/fonts/';
	?>
	<link rel="preload" href="<?php echo esc_url( $fonts . 'work-sans-latin.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="<?php echo esc_url( $fonts . 'bootstrap-icons.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
	<link rel="preconnect" href="https://image.tmdb.org">
	<?php
	if ( is_singular( 'post' ) ) {
		fmovie_preload_backdrop( get_queried_object_id() );
	} elseif ( is_page_template( 'home.php' ) && 1 === (int) get_option( 'admin_slider' ) && fmovie_slider_query()->posts ) {
		fmovie_preload_backdrop( (int) fmovie_slider_query()->posts[0]->ID );
	}
}
add_action( 'wp_head', 'fmovie_resource_hints', 2 );

/**
 * Versions theme files by their modification time, so browsers fetch a file
 * again as soon as it changes.
 */
function fmovie_asset_version( string $src ): string {
	$base = get_template_directory_uri();

	if ( ! str_starts_with( $src, $base ) ) {
		return $src;
	}

	$path = get_template_directory() . wp_parse_url( substr( $src, strlen( $base ) ), PHP_URL_PATH );

	return is_file( $path ) ? add_query_arg( 'ver', filemtime( $path ), $src ) : $src;
}
add_filter( 'style_loader_src', 'fmovie_asset_version' );
add_filter( 'script_loader_src', 'fmovie_asset_version' );
