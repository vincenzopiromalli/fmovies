<?php
/**
 * Site basics: script loading, search rules
 * and the Posts list of the dashboard.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/*
 * Emoji helpers WordPress prints on every page.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );

// Without this action the comment form prints no "save my name" checkbox,
// which the layout has no room for.
remove_action( 'set_comment_cookies', 'wp_set_comment_cookies' );

// Widgets are managed on the classic screen; theme updates are manual.
add_filter( 'use_widgets_block_editor', '__return_false' );
add_filter( 'auto_update_theme', '__return_false' );

/**
 * Removes the stock widgets the sidebars never use.
 */
function fmovie_unregister_widgets(): void {
	$widgets = array(
		'WP_Widget_Block',
		'WP_Nav_Menu_Widget',
		'WP_Widget_Media_Audio',
		'WP_Widget_Media_Image',
		'WP_Widget_Media_Video',
		'WP_Widget_Media_Gallery',
		'WP_Widget_RSS',
		'WP_Widget_Recent_Comments',
		'WP_Widget_Recent_Posts',
		'WP_Widget_Categories',
		'WP_Widget_Calendar',
		'WP_Widget_Search',
		'WP_Widget_Tag_Cloud',
	);

	array_map( 'unregister_widget', $widgets );
}
add_action( 'widgets_init', 'fmovie_unregister_widgets', 11 );

/**
 * Front-end scripts are printed in the footer.
 */
function fmovie_core_scripts(): void {
	remove_action( 'wp_head', 'wp_print_scripts' );
	remove_action( 'wp_head', 'wp_print_head_scripts', 9 );
	remove_action( 'wp_head', 'wp_enqueue_scripts', 1 );
}
add_action( 'wp_enqueue_scripts', 'fmovie_core_scripts' );

/**
 * Drops the block styles after WordPress has queued them.
 */
function fmovie_core_styles(): void {
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
}
add_action( 'wp_enqueue_scripts', 'fmovie_core_styles', 100 );

remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

/**
 * Search looks only at titles of the catalogue, never at pages.
 *
 * @param WP_Query $query Query being prepared.
 */
function fmovie_search_posts_only( WP_Query $query ): void {
	if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
		$query->set( 'post_type', array( 'post' ) );
	}
}
add_action( 'pre_get_posts', 'fmovie_search_posts_only' );

/**
 * A search without results shows the "not found" layout.
 *
 * @param string $template Search template.
 * @return string
 */
function fmovie_core_search_template( string $template ): string {
	if ( ! have_posts() ) {
		$not_found = locate_template( array( '404.php' ) );
		if ( $not_found ) {
			return $not_found;
		}
	}

	return $template;
}
add_filter( 'search_template', 'fmovie_core_search_template' );

/**
 * Archive headings show the bare term name, without "Category:" and the like.
 *
 * @param string $title Default heading.
 * @return string
 */
function fmovie_core_archive_title( $title ): string {
	if ( is_category() || is_tag() || is_tax() ) {
		return (string) single_term_title( '', false );
	}
	if ( is_post_type_archive() ) {
		return (string) post_type_archive_title( '', false );
	}

	return (string) $title;
}
add_filter( 'get_the_archive_title', 'fmovie_core_archive_title' );

/*
 * -------------------------------------------------------------------------
 * Dashboard
 * -------------------------------------------------------------------------
 */

/**
 * Columns of the Posts list.
 *
 * @param array $columns Default columns.
 * @return array
 */
function fmovie_posts_columns( array $columns ): array {
	unset( $columns['author'], $columns['tags'], $columns['comments'], $columns['date'] );

	$columns['Year']       = __( 'Year', 'fmovie' );
	$columns['categories'] = __( 'Genre', 'fmovie' );
	$columns['Poster']     = __( 'Poster', 'fmovie' );
	$columns['Type']       = __( 'Type', 'fmovie' );
	$columns['Rating']     = __( 'Score', 'fmovie' );

	return $columns;
}
add_filter( 'manage_edit-post_columns', 'fmovie_posts_columns', 20 );

/**
 * Content of the custom columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function fmovie_posts_column( string $column, int $post_id ): void {
	switch ( $column ) {
		case 'Poster':
			$poster = get_post_meta( $post_id, 'poster_path', true );
			if ( has_post_thumbnail( $post_id ) ) {
				$src = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
			} elseif ( $poster ) {
				$src = 'https://image.tmdb.org/t/p/w92' . $poster;
			} else {
				$src = get_template_directory_uri() . '/assets/img/placeholder.png';
			}
			echo '<img width="53" height="80" loading="lazy" src="' . esc_url( $src ) . '" style="border-radius:5px;" alt="">';
			break;

		case 'Type':
			echo esc_html( fmovie_is_tv( $post_id ) ? __( 'TV', 'fmovie' ) : __( 'MOVIE', 'fmovie' ) );
			break;

		case 'Year':
			echo esc_html( get_post_meta( $post_id, 'release_date', true ) ?: '—' );
			break;

		case 'Rating':
			$vote = substr( (string) get_post_meta( $post_id, 'vote_average', true ), 0, 3 );
			if ( '' !== $vote ) {
				echo '<i style="color:#f7e330;margin-right:5px;" class="dashicons dashicons-star-filled"></i>' . esc_html( $vote );
			}
			break;
	}
}
add_action( 'manage_post_posts_custom_column', 'fmovie_posts_column', 10, 2 );

/**
 * Year and Rating can be sorted.
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function fmovie_posts_sortable( array $columns ): array {
	$columns['Year']   = 'Year';
	$columns['Rating'] = 'Rating';

	return $columns;
}
add_filter( 'manage_edit-post_sortable_columns', 'fmovie_posts_sortable' );

/**
 * Applies the Year and Rating sort orders of the Posts list.
 *
 * @param WP_Query $query Query being prepared.
 */
function fmovie_posts_sort( WP_Query $query ): void {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$keys = array(
		'Year'   => 'release_date',
		'Rating' => 'vote_average',
	);
	$sort = $query->get( 'orderby' );

	if ( is_string( $sort ) && isset( $keys[ $sort ] ) ) {
		$query->set( 'meta_key', $keys[ $sort ] );
		$query->set( 'orderby', 'meta_value_num' );
	}
}
add_action( 'pre_get_posts', 'fmovie_posts_sort' );

/**
 * Shortcuts to the theme pages in the admin bar.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
function fmovie_admin_bar( WP_Admin_Bar $bar ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$pages = array(
		FMOVIE_OPTIONS_PAGE => __( 'Settings', 'fmovie' ),
		'fmovie-importer'   => __( 'Importer', 'fmovie' ),
	);

	$bar->add_node(
		array(
			'id'    => 'fmovie',
			'title' => 'FMovies',
			'href'  => admin_url( 'admin.php?page=' . FMOVIE_OPTIONS_PAGE ),
		)
	);

	foreach ( $pages as $slug => $title ) {
		$bar->add_node(
			array(
				'id'     => 'fmovie-' . $slug,
				'parent' => 'fmovie',
				'title'  => $title,
				'href'   => admin_url( 'admin.php?page=' . $slug ),
			)
		);
	}
}
add_action( 'admin_bar_menu', 'fmovie_admin_bar', 999 );

/*
 * -------------------------------------------------------------------------
 * Template helpers
 * -------------------------------------------------------------------------
 */

if ( ! function_exists( 'fmovie_excerpt' ) ) {
	/**
	 * Prints the excerpt cut at a word boundary.
	 *
	 * @param int $length Maximum number of characters.
	 */
	function fmovie_excerpt( int $length ): void {
		$excerpt = get_the_excerpt();
		$length  = (int) $length + 1;

		if ( mb_strlen( $excerpt ) <= $length ) {
			echo $excerpt; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by get_the_excerpt filters.
			return;
		}

		// Cut, then drop the last (probably broken) word.
		$cut   = mb_substr( $excerpt, 0, $length - 5 );
		$words = explode( ' ', $cut );
		$tail  = mb_strlen( $words[ count( $words ) - 1 ] );

		echo ( $tail > 0 ? mb_substr( $cut, 0, -$tail ) : $cut ) . '...'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * The catalogue taxonomies (actors, directors, countries...) and the
 * shortcodes live in the FMovies Companion plugin, so that the theme itself
 * stays within the theme review rules. This notice tells the owner to install
 * or switch on the plugin when the theme cannot see it.
 */
function fmovie_companion_notice(): void {
	if ( defined( 'FMOVIES_COMPANION' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$plugin = 'fmovies-companion/fmovies-companion.php';
	$path   = WP_PLUGIN_DIR . '/' . $plugin;

	if ( file_exists( $path ) ) {
		$action = wp_nonce_url(
			self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $plugin ) ),
			'activate-plugin_' . $plugin
		);
		$link   = ' <a href="' . esc_url( $action ) . '">' . esc_html__( 'Activate it now.', 'fmovie' ) . '</a>';
		$text   = __( 'FMovies needs the FMovies Companion plugin for the title details (actors, directors, countries...) and the forms.', 'fmovie' );
	} else {
		$link = '';
		$text = __( 'FMovies needs the FMovies Companion plugin for the title details (actors, directors, countries...) and the forms. Add it to the plugins folder and activate it.', 'fmovie' );
	}

	echo '<div class="notice notice-warning"><p>' . esc_html( $text ) . $link . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link is built and escaped above.
}
add_action( 'admin_notices', 'fmovie_companion_notice' );
