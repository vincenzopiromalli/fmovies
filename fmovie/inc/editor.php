<?php
/**
 * Post editor: TMDB fetch box, title details and video sources.
 *
 * The values are plain post meta with the same keys the importer writes, so
 * a title looks the same whether it was imported or typed by hand.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the post screen is the block editor (no Classic Editor plugin).
 */
function fmovie_editor_is_block(): bool {
	$screen = get_current_screen();

	return $screen && $screen->is_block_editor();
}

/**
 * Detail fields: meta key => label, input type and scope (all, movie, tv).
 *
 * @return array<string,array>
 */
function fmovie_editor_fields(): array {
	return array(
		'id'                   => array( __( 'TMDb', 'fmovie' ), 'text', 'all' ),
		'imdb_id'              => array( __( 'IMDb', 'fmovie' ), 'text', 'all' ),
		'vote_average'         => array( __( 'Vote average', 'fmovie' ), 'decimal', 'all' ),
		'vote_count'           => array( __( 'Vote count', 'fmovie' ), 'number', 'all' ),
		'release_date'         => array( __( 'Year', 'fmovie' ), 'number', 'all' ),
		'Runtime'              => array( __( 'Runtime', 'fmovie' ), 'text', 'all' ),
		'Rated'                => array( __( 'Certification', 'fmovie' ), 'text', 'all' ),
		'status'               => array( __( 'Status', 'fmovie' ), 'text', 'all' ),
		'original_title'       => array( __( 'Original title', 'fmovie' ), 'text', 'movie' ),
		'original_name'        => array( __( 'Original name', 'fmovie' ), 'text', 'tv' ),
		'tagline'              => array( __( 'Tagline', 'fmovie' ), 'text', 'all' ),
		'movie_date'           => array( __( 'Release date', 'fmovie' ), 'date', 'movie' ),
		'first_air_date'       => array( __( 'First air date', 'fmovie' ), 'date', 'tv' ),
		'last_air_date'        => array( __( 'Last air date', 'fmovie' ), 'date', 'tv' ),
		'number_of_seasons'    => array( __( 'Seasons', 'fmovie' ), 'number', 'tv' ),
		'number_of_episodes'   => array( __( 'Episodes', 'fmovie' ), 'number', 'tv' ),
		'last_episode_to_air'  => array( __( 'Last episode', 'fmovie' ), 'number', 'tv' ),
		'youtube_id'           => array( __( 'YouTube', 'fmovie' ), 'text', 'all' ),
		'homepage'             => array( __( 'Homepage', 'fmovie' ), 'url', 'all' ),
		'popularity'           => array( __( 'Popularity', 'fmovie' ), 'decimal', 'all' ),
		'budget'               => array( __( 'Budget', 'fmovie' ), 'number', 'movie' ),
		'revenue'              => array( __( 'Revenue', 'fmovie' ), 'number', 'movie' ),
		'production_companies' => array( __( 'Production', 'fmovie' ), 'text', 'all' ),
		'poster_path'          => array( __( 'Poster', 'fmovie' ), 'text', 'all' ),
		'backdrop_path'        => array( __( 'Backdrop', 'fmovie' ), 'text', 'all' ),
	);
}

/**
 * Cleans a detail value typed in the editor.
 *
 * @param string $value Raw value.
 * @param string $type  Input type of the field.
 * @return string
 */
function fmovie_editor_clean( mixed $value, string $type ): string {
	$value = trim( (string) $value );

	return match ( $type ) {
		'number'  => (string) preg_replace( '/[^0-9]/', '', $value ),
		'decimal' => (string) preg_replace( '/[^0-9.]/', '', str_replace( ',', '.', $value ) ),
		'date'    => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '',
		'url'     => esc_url_raw( $value ),
		default   => sanitize_text_field( $value ),
	};
}

/**
 * Registers the boxes and loads their assets on the post screens.
 */
function fmovie_editor_boxes(): void {
	// The classic editor shows the fetch box under the title; the block editor
	// has no such place, so there it is the first box under the content.
	if ( fmovie_editor_is_block() ) {
		add_meta_box( 'fmovie-fetch', __( 'TMDB', 'fmovie' ), 'fmovie_editor_fetch_fields', 'post', 'normal', 'high' );
	}
	add_meta_box( 'fmovie-details', __( 'Details', 'fmovie' ), 'fmovie_editor_details_box', 'post', 'normal', 'high' );
	add_meta_box( 'fmovie-sources', __( 'Servers', 'fmovie' ), 'fmovie_editor_sources_box', 'post', 'normal', 'high' );
}
add_action( 'add_meta_boxes_post', 'fmovie_editor_boxes' );

/**
 * Loads the editor script and style.
 *
 * @param string $hook Current admin page.
 */
function fmovie_editor_assets( string $hook ): void {
	$screen = get_current_screen();

	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'post' !== $screen->post_type ) {
		return;
	}

	$post_id = get_the_ID();
	$dir     = get_template_directory();
	$uri     = get_template_directory_uri();
	$block   = fmovie_editor_is_block();

	// REST address of each catalogue taxonomy, for the block editor.
	$bases = array();
	foreach ( get_object_taxonomies( 'post', 'objects' ) as $taxonomy ) {
		if ( $taxonomy->show_in_rest ) {
			$bases[ $taxonomy->name ] = $taxonomy->rest_base ? $taxonomy->rest_base : $taxonomy->name;
		}
	}

	wp_enqueue_style( 'fmovie-editor', $uri . '/admin/css/editor.css', array(), filemtime( $dir . '/admin/css/editor.css' ) );
	wp_enqueue_script(
		'fmovie-editor',
		$uri . '/admin/js/editor.js',
		$block ? array( 'wp-data', 'wp-blocks', 'wp-core-data', 'wp-editor', 'wp-preferences' ) : array( 'tags-box' ),
		filemtime( $dir . '/admin/js/editor.js' ),
		true
	);
	wp_add_inline_script(
		'fmovie-editor',
		'var FMovieEditor = ' . wp_json_encode(
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'fmovie_editor_fetch' ),
				'block'    => $block,
				'bases'    => (object) $bases,
				'types'    => array(
					'movie' => fmovie_type_category( 'movie' ),
					'tv'    => fmovie_type_category( 'tv' ),
				),
				'servers'  => fmovie_get_servers( $post_id ),
				'episodes' => (object) fmovie_get_episodes( $post_id ),
				'text'     => array(
					'fetching'   => __( 'Fetching…', 'fmovie' ),
					'failed'     => __( 'The request failed, try again.', 'fmovie' ),
					/* translators: %s: title name */
					'fetched'    => __( '%s loaded. Check the data and save the post.', 'fmovie' ),
					'host'       => __( 'Host name', 'fmovie' ),
					'url'        => __( 'Embed URL', 'fmovie' ),
					'remove'     => __( 'Remove', 'fmovie' ),
					'season'     => __( 'Season', 'fmovie' ),
					'episode'    => __( 'Episode', 'fmovie' ),
					'addEpisode' => __( 'Add episode', 'fmovie' ),
					/* translators: %s: server number */
					'server'     => __( 'Server %s', 'fmovie' ),
					/* translators: %s: link number */
					'link'       => __( 'Link %s', 'fmovie' ),
				),
			)
		) . ';',
		'before'
	);
}
add_action( 'admin_enqueue_scripts', 'fmovie_editor_assets' );

/**
 * Fields of the TMDB fetch box: the kind of title (movie or series), the id
 * and the Fetch button.
 *
 * @param WP_Post $post Post being edited.
 */
function fmovie_editor_fetch_fields( WP_Post $post ): void {
	$is_tv   = fmovie_is_tv( $post->ID );
	$tmdb_id = get_post_meta( $post->ID, 'id', true );

	wp_nonce_field( 'fmovie_editor', 'fmovie_editor_nonce' );
	?>
		<span class="culo">
			<label><input type="radio" name="fmovie_type" value="movie" <?php checked( ! $is_tv ); ?>> <?php esc_html_e( 'Movie', 'fmovie' ); ?></label>
			<label><input type="radio" name="fmovie_type" value="tv" <?php checked( $is_tv ); ?>> <?php esc_html_e( 'TV', 'fmovie' ); ?></label>
			<input type="text" id="fmovie-fetch-id" value="<?php echo esc_attr( $tmdb_id ); ?>" placeholder="<?php esc_attr_e( 'TMDb ID', 'fmovie' ); ?>" data-movie="<?php esc_attr_e( 'TMDb or IMDb ID', 'fmovie' ); ?>" data-tv="<?php esc_attr_e( 'TMDb ID', 'fmovie' ); ?>">
			<button type="button" class="button button-primary" id="fmovie-fetch-button"><?php esc_html_e( 'Fetch', 'fmovie' ); ?></button>
			<span class="spinner"></span>
		</span>
		<span id="fmovie-fetch-status" aria-live="polite"></span>
	<?php
}

/**
 * TMDB fetch box of the classic editor, right under the post title.
 *
 * @param WP_Post $post Post being edited.
 */
function fmovie_editor_fetch_box( WP_Post $post ): void {
	if ( 'post' !== $post->post_type ) {
		return;
	}
	?>
<div id="fmovie-fetch" class="postbox">
	<div class="inside">
		<?php fmovie_editor_fetch_fields( $post ); ?>
	</div>
</div>
	<?php
}
add_action( 'edit_form_after_title', 'fmovie_editor_fetch_box' );

/**
 * "Details" box.
 *
 * @param WP_Post $post Post being edited.
 */
function fmovie_editor_details_box( WP_Post $post ): void {
	echo '<div class="fmovie-fields">';
	foreach ( fmovie_editor_fields() as $key => $field ) {
		[ $label, $type, $scope ] = $field;

		$value = get_post_meta( $post->ID, $key, true );
		$input = in_array( $type, array( 'date', 'url' ), true ) ? $type : 'text';
		$hint  = '';

		if ( 'poster_path' === $key || 'backdrop_path' === $key ) {
			$hint = __( 'TMDB image path, for example /abc123.jpg', 'fmovie' );
		} elseif ( 'youtube_id' === $key ) {
			$hint = __( 'Trailer: YouTube video ID or address', 'fmovie' );
		} elseif ( 'Runtime' === $key ) {
			$hint = __( 'For example 109 min', 'fmovie' );
		}

		printf(
			'<p class="fmovie-field fmovie-scope-%1$s"><label for="fmovie-meta-%2$s">%3$s</label><input type="%4$s" id="fmovie-meta-%2$s" name="fmovie_meta[%2$s]" value="%5$s"%6$s>%7$s</p>',
			esc_attr( $scope ),
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $input ),
			esc_attr( $value ),
			in_array( $type, array( 'number', 'decimal' ), true ) ? ' inputmode="decimal"' : '',
			$hint ? '<span class="description">' . esc_html( $hint ) . '</span>' : ''
		);
	}
	echo '</div>';

	// Genres found by the fetch box that are not categories yet.
	echo '<div id="fmovie-new-genres"></div>';
}

/**
 * "Servers" box: automatic embeds or hand-entered sources.
 *
 * @param WP_Post $post Post being edited.
 */
function fmovie_editor_sources_box( WP_Post $post ): void {
	$manual_movie = '1' === (string) get_post_meta( $post->ID, 'manual_movies', true );
	$manual_tv    = '1' === (string) get_post_meta( $post->ID, 'manual_tv', true );
	?>
<input type="hidden" name="fmovie_sources" id="fmovie-sources-data" value="">

<div class="fmovie-scope-movie">
	<p>
		<strong><?php esc_html_e( 'Autoembed', 'fmovie' ); ?></strong>
		<label><input type="radio" name="fmovie_manual_movie" value="0" <?php checked( ! $manual_movie ); ?>> <?php esc_html_e( 'Yes', 'fmovie' ); ?></label>
		<label><input type="radio" name="fmovie_manual_movie" value="1" <?php checked( $manual_movie ); ?>> <?php esc_html_e( 'No', 'fmovie' ); ?></label>
	</p>
	<div class="fmovie-manual">
		<p class="description"><?php esc_html_e( 'These servers replace the automatic ones. With an empty list the automatic servers stay.', 'fmovie' ); ?></p>
		<table class="widefat fmovie-servers"><tbody></tbody></table>
		<p><button type="button" class="button" id="fmovie-add-server"><?php esc_html_e( 'Add Server', 'fmovie' ); ?></button></p>
	</div>
</div>

<div class="fmovie-scope-tv">
	<p>
		<strong><?php esc_html_e( 'Autoembed', 'fmovie' ); ?></strong>
		<label><input type="radio" name="fmovie_manual_tv" value="0" <?php checked( ! $manual_tv ); ?>> <?php esc_html_e( 'Yes', 'fmovie' ); ?></label>
		<label><input type="radio" name="fmovie_manual_tv" value="1" <?php checked( $manual_tv ); ?>> <?php esc_html_e( 'No', 'fmovie' ); ?></label>
	</p>
	<div class="fmovie-manual">
		<p class="description"><?php esc_html_e( 'Add only the episodes you have links for: every other episode keeps the automatic servers.', 'fmovie' ); ?></p>
		<div class="fmovie-seasons"></div>
		<p><button type="button" class="button" id="fmovie-add-season"><?php esc_html_e( 'Add season', 'fmovie' ); ?></button></p>
	</div>
</div>
	<?php
}

/**
 * Saves the boxes.
 *
 * @param int $post_id Post ID.
 */
function fmovie_editor_save( int $post_id ): void {
	if ( ! isset( $_POST['fmovie_editor_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fmovie_editor_nonce'] ), 'fmovie_editor' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$type = isset( $_POST['fmovie_type'] ) && 'tv' === $_POST['fmovie_type'] ? 'tv' : 'movie';
	update_post_meta( $post_id, 'custom_post_template', 'tv' === $type ? 'tv.php' : 'default' );

	// Details. Fields of the other kind are left as they are.
	$values = isset( $_POST['fmovie_meta'] ) ? (array) wp_unslash( $_POST['fmovie_meta'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	foreach ( fmovie_editor_fields() as $key => $field ) {
		if ( ! isset( $values[ $key ] ) || ( 'all' !== $field[2] && $type !== $field[2] ) ) {
			continue;
		}
		// Old imports left several rows for some keys; keep a single one.
		delete_post_meta( $post_id, $key );
		add_post_meta( $post_id, $key, wp_slash( fmovie_editor_clean( $values[ $key ], $field[1] ) ), true );
	}

	// The service category always follows the kind of title.
	$wanted = fmovie_type_category( $type );
	$other  = fmovie_type_category( 'tv' === $type ? 'movie' : 'tv' );
	$genres = isset( $_POST['fmovie_genres'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['fmovie_genres'] ) ) : array();
	$add    = fmovie_genre_categories( $genres );
	if ( $wanted ) {
		$add[] = $wanted;
	}
	if ( $add ) {
		wp_set_post_categories( $post_id, $add, true );
	}
	if ( $other ) {
		wp_remove_object_terms( $post_id, $other, 'category' );
	}

	// Sources of the current kind.
	$manual = isset( $_POST[ 'fmovie_manual_' . $type ] ) && '1' === $_POST[ 'fmovie_manual_' . $type ] ? '1' : '0';
	update_post_meta( $post_id, 'tv' === $type ? 'manual_tv' : 'manual_movies', $manual );

	$sources = isset( $_POST['fmovie_sources'] ) ? json_decode( wp_unslash( $_POST['fmovie_sources'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( is_array( $sources ) ) {
		if ( 'tv' === $type ) {
			fmovie_save_episodes( $post_id, $sources['episodes'] ?? array() );
		} else {
			fmovie_save_servers( $post_id, $sources['servers'] ?? array() );
		}
	}

	fmovie_sync_featured_poster( $post_id );
}
add_action( 'save_post_post', 'fmovie_editor_save' );

/**
 * AJAX: data of a TMDB title for the fetch box.
 */
function fmovie_editor_fetch(): void {
	if ( ! check_ajax_referer( 'fmovie_editor_fetch', 'nonce', false ) || ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( __( 'You are not allowed to do this, reload the page and try again.', 'fmovie' ), 403 );
	}

	$title = fmovie_tmdb_title( sanitize_key( $_POST['type'] ?? '' ), sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ) );

	if ( is_wp_error( $title ) ) {
		wp_send_json_error( $title->get_error_message(), 400 );
	}

	// The poster becomes the featured image right away; saving keeps it.
	$post_id = absint( $_POST['post'] ?? 0 );
	if ( $post_id && current_user_can( 'edit_post', $post_id ) && ! empty( $title['meta']['poster_path'] ) ) {
		$poster = fmovie_poster_attachment( $post_id, (string) $title['meta']['poster_path'] );
		if ( $poster ) {
			fmovie_poster_cleanup( $post_id, array( $poster, (int) get_post_thumbnail_id( $post_id ) ) );
			$title['featured'] = array(
				'id'   => $poster,
				'html' => _wp_post_thumbnail_html( $poster, $post_id ),
			);
		}
	}

	// Genres are ticked by category ID in both editors: renamed genres are
	// still found through their TMDB id. The block editor also sets the
	// other terms by ID: find them, or add the missing ones.
	$title['ids'] = array(
		'categories' => fmovie_genre_categories( $title['genres'] ),
		'terms'      => array(),
	);
	$title['ids']['names'] = (object) array_combine(
		$title['ids']['categories'],
		array_map( fn( int $id ): string => (string) get_cat_name( $id ), $title['ids']['categories'] )
	);
	if ( ! empty( $_POST['block'] ) ) {
		foreach ( $title['terms'] as $taxonomy => $names ) {
			$object = get_taxonomy( $taxonomy );
			if ( ! $object || ! current_user_can( $object->cap->assign_terms ) ) {
				continue;
			}
			$ids = array();
			foreach ( (array) $names as $name ) {
				$term = term_exists( $name, $taxonomy );
				$term = $term ? $term : wp_insert_term( $name, $taxonomy );
				if ( ! is_wp_error( $term ) ) {
					$ids[] = (int) $term['term_id'];
				}
			}
			$title['ids']['terms'][ $taxonomy ] = $ids;
		}
	}

	wp_send_json_success( $title );
}
add_action( 'wp_ajax_fmovie_editor_fetch', 'fmovie_editor_fetch' );
