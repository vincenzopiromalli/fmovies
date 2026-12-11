<?php
/**
 * Importer: browse TMDB and add titles to the catalogue with one click.
 *
 * The page lives under the theme menu. Its behaviour is in
 * admin/js/importer.js; the TMDB work is in inc/tmdb.php.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * TMDB genres offered by the Discover filter: id => name.
 *
 * @param string $type "movie" or "tv".
 * @return array<int,string>
 */
function fmovie_importer_genres( string $type ): array {
	if ( 'tv' === $type ) {
		return array(
			10759 => 'Action & Adventure',
			16    => 'Animation',
			35    => 'Comedy',
			80    => 'Crime',
			99    => 'Documentary',
			18    => 'Drama',
			10751 => 'Family',
			10762 => 'Kids',
			9648  => 'Mystery',
			10763 => 'News',
			10764 => 'Reality',
			10765 => 'Sci-Fi & Fantasy',
			10766 => 'Soap',
			10767 => 'Talk',
			10768 => 'War & Politics',
			37    => 'Western',
		);
	}

	return array(
		28    => 'Action',
		12    => 'Adventure',
		16    => 'Animation',
		35    => 'Comedy',
		80    => 'Crime',
		99    => 'Documentary',
		18    => 'Drama',
		10751 => 'Family',
		14    => 'Fantasy',
		36    => 'History',
		27    => 'Horror',
		10402 => 'Music',
		9648  => 'Mystery',
		10749 => 'Romance',
		878   => 'Science Fiction',
		10770 => 'TV Movie',
		53    => 'Thriller',
		10752 => 'War',
		37    => 'Western',
	);
}

/**
 * Sort orders offered by the Discover filter: value => label.
 *
 * @param string $type "movie" or "tv".
 * @return array<string,string>
 */
function fmovie_importer_sorts( string $type ): array {
	$date  = 'tv' === $type ? 'first_air_date' : 'release_date';
	$sorts = array(
		'popularity.desc'   => __( 'Most popular', 'fmovie' ),
		'popularity.asc'    => __( 'Least popular', 'fmovie' ),
		$date . '.desc'     => __( 'Newest', 'fmovie' ),
		$date . '.asc'      => __( 'Oldest', 'fmovie' ),
		'vote_average.desc' => __( 'Best rated', 'fmovie' ),
		'vote_average.asc'  => __( 'Worst rated', 'fmovie' ),
	);

	if ( 'movie' === $type ) {
		$sorts['revenue.desc']    = __( 'Highest revenue', 'fmovie' );
		$sorts['vote_count.desc'] = __( 'Most voted', 'fmovie' );
	}

	return $sorts;
}

/**
 * Adds the page to the theme menu.
 */
function fmovie_importer_menu(): void {
	$hook = add_submenu_page(
		FMOVIE_OPTIONS_PAGE,
		__( 'Importer', 'fmovie' ),
		__( 'Importer', 'fmovie' ),
		'manage_options',
		'fmovie-importer',
		'fmovie_importer_page'
	);

	add_action( 'admin_print_styles-' . $hook, 'fmovie_importer_assets' );
}
add_action( 'admin_menu', 'fmovie_importer_menu', 20 );

/**
 * Loads the page script and its settings.
 */
function fmovie_importer_assets(): void {
	$settings = array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'fmovie_importer' ),
		'year'    => (int) gmdate( 'Y' ),
		'types'   => array(),
		'text'    => array(
			/* translators: 1: page number, 2: number of pages, 3: number of titles */
			'summary'  => __( 'Page %1$s of %2$s, %3$s titles', 'fmovie' ),
			'empty'    => __( 'No results were found for your query.', 'fmovie' ),
			'imported' => __( 'In the catalogue', 'fmovie' ),
			/* translators: 1: titles done, 2: titles to import */
			'progress' => __( 'Importing %1$s of %2$s…', 'fmovie' ),
			/* translators: 1: imported titles, 2: failed titles */
			'done'     => __( 'Imported: %1$s. Failed: %2$s.', 'fmovie' ),
			'failed'   => __( 'The request failed, try again.', 'fmovie' ),
		),
	);

	foreach ( array( 'movie', 'tv' ) as $type ) {
		$settings['types'][ $type ] = array(
			'modes'  => wp_list_pluck( fmovie_tmdb_modes( $type ), 'label' ),
			'genres' => fmovie_importer_genres( $type ),
			'sorts'  => fmovie_importer_sorts( $type ),
		);
	}

	wp_enqueue_script( 'fmovie-importer', get_template_directory_uri() . '/admin/js/importer.js', array(), filemtime( get_template_directory() . '/admin/js/importer.js' ), true );
	wp_add_inline_script( 'fmovie-importer', 'var FMovieImporter = ' . wp_json_encode( $settings ) . ';', 'before' );
}

/**
 * Prints the page.
 */
function fmovie_importer_page(): void {
	$type = isset( $_GET['type'] ) && 'tv' === $_GET['type'] ? 'tv' : 'movie'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$url  = admin_url( 'admin.php?page=fmovie-importer' );
	?>
<style>
.fmovie-importer .toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 16px 0; padding: 12px; background: #fff; border: 1px solid #c3c4c7; }
.fmovie-importer .toolbar input[type="search"] { min-width: 260px; }
.fmovie-importer .toolbar input[type="number"] { width: 90px; }
.fmovie-importer .toolbar .right { margin-left: auto; display: flex; gap: 8px; align-items: center; }
.fmovie-importer .grid { display: grid; grid-template-columns: repeat(auto-fill, 154px); gap: 14px; }
.fmovie-importer .title { position: relative; margin: 0; padding: 0; border: 0; background: #dcdcde; width: 154px; height: 231px; cursor: pointer; overflow: hidden; border-radius: 3px; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
.fmovie-importer .title img { display: block; width: 154px; height: 231px; object-fit: cover; transition: opacity .2s, transform .2s; }
.fmovie-importer .title:hover img, .fmovie-importer .title:focus img { transform: scale(1.04); }
.fmovie-importer .title .name { position: absolute; left: 0; right: 0; bottom: 0; padding: 18px 6px 6px; color: #fff; font-size: 12px; line-height: 1.3; text-align: left; background: linear-gradient(transparent, rgba(0,0,0,.85)); }
.fmovie-importer .title .state { position: absolute; top: 6px; right: 6px; padding: 2px 7px; border-radius: 3px; color: #fff; font-size: 11px; font-weight: 600; display: none; }
.fmovie-importer .title.is-imported { cursor: default; }
.fmovie-importer .title.is-imported img, .fmovie-importer .title.is-busy img { opacity: .35; transform: none; }
.fmovie-importer .title.is-imported .state { display: block; background: #00a32a; }
.fmovie-importer .title.is-busy .state { display: block; background: #2271b1; }
.fmovie-importer .title.is-failed .state { display: block; background: #d63638; position: static; border-radius: 0; }
.fmovie-importer .title.is-failed img { opacity: .35; }
.fmovie-importer .title.is-failed .name { top: 0; background: rgba(0,0,0,.6); }
.fmovie-importer .pager { display: flex; gap: 8px; align-items: center; margin: 16px 0; }
.fmovie-importer .message { margin: 16px 0; }
</style>
<div class="wrap fmovie-importer" data-type="<?php echo esc_attr( $type ); ?>">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Importer', 'fmovie' ); ?></h1>
	<hr class="wp-header-end">

	<nav class="nav-tab-wrapper">
		<a class="nav-tab<?php echo 'movie' === $type ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Movies', 'fmovie' ); ?></a>
		<a class="nav-tab<?php echo 'tv' === $type ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( $url . '&type=tv' ); ?>"><?php esc_html_e( 'TV Series', 'fmovie' ); ?></a>
	</nav>

	<form class="toolbar">
		<select name="mode" aria-label="<?php esc_attr_e( 'Listing', 'fmovie' ); ?>"></select>
		<input type="search" name="query" placeholder="<?php echo esc_attr( 'tv' === $type ? __( 'Enter TV Show title', 'fmovie' ) : __( 'Enter Movie title', 'fmovie' ) ); ?>">
		<input type="number" name="year" min="1900" max="<?php echo esc_attr( gmdate( 'Y' ) + 1 ); ?>" aria-label="<?php esc_attr_e( 'Year', 'fmovie' ); ?>">
		<select name="sort" aria-label="<?php esc_attr_e( 'Sort by', 'fmovie' ); ?>"></select>
		<select name="genre" aria-label="<?php esc_attr_e( 'Genre', 'fmovie' ); ?>"></select>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Search', 'fmovie' ); ?></button>
		<span class="spinner"></span>
		<span class="right">
			<span class="progress" aria-live="polite"></span>
			<button type="button" class="button bulk" hidden><?php esc_html_e( 'Bulk import', 'fmovie' ); ?></button>
		</span>
	</form>

	<div class="message" aria-live="polite"></div>
	<div class="grid"></div>
	<div class="pager" hidden>
		<button type="button" class="button back"><?php esc_html_e( 'Back', 'fmovie' ); ?></button>
		<span class="summary"></span>
		<button type="button" class="button next"><?php esc_html_e( 'Next', 'fmovie' ); ?></button>
	</div>
</div>
	<?php
}

/**
 * Checks that an importer request comes from the page and from an
 * administrator.
 */
function fmovie_importer_guard(): void {
	if ( ! check_ajax_referer( 'fmovie_importer', 'nonce', false ) || ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( 'You are not allowed to do this, reload the page and try again.', 'fmovie' ), 403 );
	}
}

/**
 * AJAX: one page of TMDB titles.
 */
function fmovie_importer_list(): void {
	fmovie_importer_guard();

	$list = fmovie_tmdb_list(
		sanitize_key( $_POST['type'] ?? '' ),
		sanitize_key( $_POST['mode'] ?? '' ),
		array(
			'query' => sanitize_text_field( wp_unslash( $_POST['query'] ?? '' ) ),
			'year'  => absint( $_POST['year'] ?? 0 ),
			'sort'  => preg_replace( '/[^a-z_.]/', '', (string) wp_unslash( $_POST['sort'] ?? '' ) ),
			'genre' => absint( $_POST['genre'] ?? 0 ),
			'page'  => absint( $_POST['page'] ?? 1 ),
		)
	);

	if ( is_wp_error( $list ) ) {
		wp_send_json_error( $list->get_error_message(), 400 );
	}

	wp_send_json_success( $list );
}
add_action( 'wp_ajax_fmovie_importer_list', 'fmovie_importer_list' );

/**
 * AJAX: imports one title.
 */
function fmovie_importer_add(): void {
	fmovie_importer_guard();

	$post_id = fmovie_import_title( sanitize_key( $_POST['type'] ?? '' ), absint( $_POST['id'] ?? 0 ) );

	if ( is_wp_error( $post_id ) ) {
		wp_send_json_error( $post_id->get_error_message(), 'exists' === $post_id->get_error_code() ? 409 : 400 );
	}

	wp_send_json_success(
		array(
			'post_id' => $post_id,
			'edit'    => get_edit_post_link( $post_id, 'raw' ),
			'view'    => get_permalink( $post_id ),
		)
	);
}
add_action( 'wp_ajax_fmovie_importer_add', 'fmovie_importer_add' );
