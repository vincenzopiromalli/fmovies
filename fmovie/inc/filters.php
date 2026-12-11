<?php
/**
 * Built-in movie filter (replaces the Search & Filter Pro plugin).
 *
 * The form submits with GET to the "Filters" page, so every filtered list has
 * its own shareable URL and is served by a single WP_Query.
 *
 * URL parameters:
 *   q        keyword
 *   type     movies | tv
 *   genre[]  category slugs
 *   origin[] country slugs   ("country" is already a WordPress query var)
 *   release[] years slugs    ("year" / "years" are WordPress query vars)
 *   rated    MPA rating (meta "Rated")
 *   sort     key of fmovie_filter_sort_options()
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sort options: key => label, orderby, order and optional numeric meta key.
 */
function fmovie_filter_sort_options(): array {
	return array(
		'updated'    => array( 'label' => __( 'Updated', 'fmovie' ), 'orderby' => 'modified', 'order' => 'DESC' ),
		'added'      => array( 'label' => __( 'Added', 'fmovie' ), 'orderby' => 'date', 'order' => 'DESC' ),
		'release'    => array( 'label' => __( 'Release date', 'fmovie' ), 'meta' => 'release_date', 'order' => 'DESC' ),
		'title_asc'  => array( 'label' => __( 'Name A-Z', 'fmovie' ), 'orderby' => 'title', 'order' => 'ASC' ),
		'title_desc' => array( 'label' => __( 'Name Z-A', 'fmovie' ), 'orderby' => 'title', 'order' => 'DESC' ),
		'average'    => array( 'label' => __( 'Average', 'fmovie' ), 'meta' => 'vote_average', 'order' => 'DESC' ),
		'popularity' => array( 'label' => __( 'Popularity', 'fmovie' ), 'meta' => 'popularity', 'order' => 'DESC' ),
		'votes'      => array( 'label' => __( 'Votes', 'fmovie' ), 'meta' => 'vote_count', 'order' => 'DESC' ),
		'views'      => array( 'label' => __( 'Views', 'fmovie' ), 'meta' => 'post_views_count', 'order' => 'DESC' ),
		'random'     => array( 'label' => __( 'Random', 'fmovie' ), 'orderby' => 'random' ),
	);
}

/**
 * MPA ratings offered in the "Rating" dropdown.
 */
function fmovie_filter_rated_options(): array {
	return array( 'R', 'PG-13', 'PG', 'G', 'TV-14', 'TV-MA', 'NR', 'TV-Y', 'TV-PG', 'TV-G' );
}

/**
 * Terms shown in the dropdowns, cached because they rarely change.
 *
 * @return array{genre: WP_Term[], origin: WP_Term[], release: WP_Term[]}
 */
function fmovie_filter_terms(): array {
	static $terms = null;

	if ( null !== $terms ) {
		return $terms;
	}

	$terms = get_transient( 'fmovie_filter_terms' );
	if ( is_array( $terms ) ) {
		return $terms;
	}

	$terms = array(
		'genre'   => get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => true,
				'exclude'    => fmovie_hidden_category_ids(),
			)
		),
		'origin'  => get_terms(
			array(
				'taxonomy'   => 'country',
				'hide_empty' => true,
			)
		),
		'release' => get_terms(
			array(
				'taxonomy'   => 'years',
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'DESC',
			)
		),
	);

	foreach ( $terms as $key => $list ) {
		$terms[ $key ] = is_wp_error( $list ) ? array() : $list;
	}

	// "Trending" is a home page section, not a genre.
	$terms['genre'] = array_values(
		array_filter(
			$terms['genre'],
			function ( $term ) {
				return 'trending' !== $term->slug;
			}
		)
	);

	set_transient( 'fmovie_filter_terms', $terms, 12 * HOUR_IN_SECONDS );

	return $terms;
}

/**
 * Drop the cached dropdown terms when terms or their assignments change.
 */
function fmovie_filter_flush_terms(): void {
	delete_transient( 'fmovie_filter_terms' );
}
add_action( 'created_term', 'fmovie_filter_flush_terms' );
add_action( 'edited_term', 'fmovie_filter_flush_terms' );
add_action( 'delete_term', 'fmovie_filter_flush_terms' );
add_action( 'set_object_terms', 'fmovie_filter_flush_terms' );

/**
 * Reads and validates the filter values from the URL.
 *
 * Only values that exist in the dropdowns are accepted, so random input in
 * the URL can never produce odd or expensive queries.
 *
 * @return array
 */
function fmovie_filter_values(): array {
	static $values = null;

	if ( null !== $values ) {
		return $values;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET filter.
	$get = wp_unslash( $_GET );
	// phpcs:enable

	$terms = fmovie_filter_terms();

	$pick_slugs = function ( $key ) use ( $get, $terms ) {
		if ( empty( $get[ $key ] ) ) {
			return array();
		}
		$wanted  = array_map( 'sanitize_title', (array) $get[ $key ] );
		$allowed = wp_list_pluck( $terms[ $key ], 'slug' );
		return array_values( array_intersect( $allowed, $wanted ) );
	};

	$type = isset( $get['type'] ) && in_array( $get['type'], array( 'movies', 'tv' ), true ) ? $get['type'] : '';

	$rated = isset( $get['rated'] ) ? sanitize_text_field( $get['rated'] ) : '';
	if ( ! in_array( $rated, fmovie_filter_rated_options(), true ) ) {
		$rated = '';
	}

	$sort = isset( $get['sort'] ) ? sanitize_key( $get['sort'] ) : '';
	if ( ! array_key_exists( $sort, fmovie_filter_sort_options() ) ) {
		$sort = '';
	}

	$values = array(
		'q'       => isset( $get['q'] ) ? sanitize_text_field( $get['q'] ) : '',
		'type'    => $type,
		'genre'   => $pick_slugs( 'genre' ),
		'origin'  => $pick_slugs( 'origin' ),
		'release' => $pick_slugs( 'release' ),
		'rated'   => $rated,
		'sort'    => $sort,
	);

	// On a genre / country / year archive, preselect the archive's own term.
	$map = array(
		'category' => 'genre',
		'country'  => 'origin',
		'years'    => 'release',
	);
	if ( ( is_category() || is_tax( array( 'country', 'years' ) ) ) && ! array_filter( $values ) ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && isset( $map[ $term->taxonomy ] ) ) {
			$key = $map[ $term->taxonomy ];
			if ( in_array( $term->slug, wp_list_pluck( $terms[ $key ], 'slug' ), true ) ) {
				$values[ $key ] = array( $term->slug );
			} elseif ( fmovie_service_term_id( 'tv-series' ) === (int) $term->term_id ) {
				$values['type'] = 'tv';
			} elseif ( fmovie_service_term_id( 'movies' ) === (int) $term->term_id ) {
				$values['type'] = 'movies';
			}
		}
	}

	return $values;
}

/**
 * Builds the results query for the Filters page.
 *
 * @return WP_Query
 */
function fmovie_filter_query(): WP_Query {
	$values = fmovie_filter_values();

	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 21,
		'paged'               => max( 1, (int) get_query_var( 'paged' ) ),
		'ignore_sticky_posts' => true,
	);

	if ( '' !== $values['q'] ) {
		$args['s'] = $values['q'];
	}

	$tax_query = array();
	if ( $values['type'] ) {
		$tax_query[] = array(
			'taxonomy' => 'category',
			'field'    => 'term_id',
			'terms'    => fmovie_service_term_id( 'tv' === $values['type'] ? 'tv-series' : 'movies' ) ?: array( 0 ),
		);
	}
	$taxonomies = array(
		'genre'   => 'category',
		'origin'  => 'country',
		'release' => 'years',
	);
	foreach ( $taxonomies as $key => $taxonomy ) {
		if ( $values[ $key ] ) {
			$tax_query[] = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'slug',
				'terms'            => $values[ $key ],
				'include_children' => false,
			);
		}
	}
	if ( $tax_query ) {
		$tax_query['relation'] = 'AND';
		$args['tax_query']     = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}

	$meta_query = array();
	if ( $values['rated'] ) {
		$meta_query[] = array(
			'key'   => 'Rated',
			'value' => $values['rated'],
		);
	}

	$sort = fmovie_filter_sort_options()[ $values['sort'] ?: 'added' ];

	if ( isset( $sort['meta'] ) ) {
		// Keep titles without the value (e.g. never viewed), listed last.
		$meta_query['sort_clause'] = array(
			'relation'   => 'OR',
			'sort_value' => array(
				'key'     => $sort['meta'],
				'compare' => 'EXISTS',
				'type'    => 'NUMERIC',
			),
			array(
				'key'     => $sort['meta'],
				'compare' => 'NOT EXISTS',
			),
		);
		$args['orderby'] = array(
			'sort_value' => $sort['order'],
			'date'       => 'DESC',
		);
	} elseif ( 'random' === $sort['orderby'] ) {
		// A daily seed keeps the order stable across pages of the same list.
		$args['orderby'] = 'RAND(' . (int) gmdate( 'Ymd' ) . ')';
	} else {
		$args['orderby'] = $sort['orderby'];
		$args['order']   = $sort['order'];
	}

	if ( $meta_query ) {
		$meta_query['relation'] = 'AND';
		$args['meta_query']     = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}

	return new WP_Query( $args );
}

/**
 * URL of the Filters page.
 */
function fmovie_filter_page_url(): string {
	static $url = null;

	if ( null === $url ) {
		$page = get_page_by_path( 'filters' );
		$url  = $page ? (string) get_permalink( $page ) : home_url( '/filters/' );
	}

	return $url;
}

/**
 * Prints one dropdown of radio buttons.
 *
 * @param string $name        Field name.
 * @param string $placeholder Label shown when nothing is selected.
 * @param string $css         Extra class of the dropdown wrapper.
 * @param array  $options     value => label.
 * @param string $current     Selected value.
 */
function fmovie_filter_radio_dropdown( string $name, string $placeholder, string $css, array $options, string $current ): void {
	$button_label = $options[ $current ] ?? $placeholder;
	?>
	<div class="dropdown responsive <?php echo esc_attr( $css ); ?>">
		<button type="button" class="btn btn-secondary dropdown-toggle" data-toggle="dropdown" data-flip="false" aria-haspopup="true" aria-expanded="false">
			<span data-placeholder="<?php echo esc_attr( $placeholder ); ?>" class="value"><?php echo esc_html( $button_label ); ?></span>
		</button>
		<ul class="noclose dropdown-menu c1">
			<?php
			$options = array( '' => $placeholder ) + $options;
			foreach ( $options as $value => $label ) :
				$id = 'f-' . $name . '-' . sanitize_html_class( $value ?: 'all' );
				?>
				<li class="filter-option<?php echo (string) $value === $current ? ' filter-option-active' : ''; ?>">
					<input class="filter-radio" type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php checked( (string) $value, $current ); ?>>
					<label class="filter-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

/**
 * Prints one dropdown of checkboxes for a list of terms.
 *
 * @param string    $name        Field name (without []).
 * @param string    $placeholder Label shown when nothing is selected.
 * @param string    $menu_class  Grid class of the menu (lg c4, md c3...).
 * @param WP_Term[] $terms       Terms to list.
 * @param string[]  $current     Selected slugs.
 */
function fmovie_filter_checkbox_dropdown( string $name, string $placeholder, string $menu_class, array $terms, array $current ): void {
	$selected = array_values(
		array_filter(
			$terms,
			function ( $term ) use ( $current ) {
				return in_array( $term->slug, $current, true );
			}
		)
	);

	/* translators: %d: number of selected options. */
	$selected_text = __( 'Selected: %d', 'fmovie' );

	if ( 1 === count( $selected ) ) {
		$button_label = $selected[0]->name;
	} elseif ( count( $selected ) > 1 ) {
		$button_label = sprintf( $selected_text, count( $selected ) );
	} else {
		$button_label = $placeholder;
	}
	?>
	<div class="dropdown responsive">
		<button type="button" class="btn btn-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
			<span class="value" data-placeholder="<?php echo esc_attr( $placeholder ); ?>" data-selected="<?php echo esc_attr( $selected_text ); ?>"><?php echo esc_html( $button_label ); ?></span>
		</button>
		<ul class="noclose dropdown-menu <?php echo esc_attr( $menu_class ); ?>" id="<?php echo esc_attr( $name ); ?>">
			<?php
			foreach ( $terms as $term ) :
				$id = 'f-' . $name . '-' . $term->term_id;
				?>
				<li class="filter-option">
					<input class="filter-checkbox" type="checkbox" name="<?php echo esc_attr( $name ); ?>[]" value="<?php echo esc_attr( $term->slug ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php checked( in_array( $term->slug, $current, true ) ); ?>>
					<label class="filter-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $term->name ); ?></label>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

/**
 * Prints the filter form.
 */
function fmovie_filter_form(): void {
	$values = fmovie_filter_values();
	$terms  = fmovie_filter_terms();

	$sort_labels = wp_list_pluck( fmovie_filter_sort_options(), 'label' );
	$rated       = array_combine( fmovie_filter_rated_options(), fmovie_filter_rated_options() );
	?>
	<form action="<?php echo esc_url( fmovie_filter_page_url() ); ?>" method="get" class="filters fmovie-filter" autocomplete="off">
		<ul>
			<li class="filter-search filter">
				<label>
					<input placeholder="<?php esc_attr_e( 'Search...', 'fmovie' ); ?>" name="q" class="filter-text" type="text" value="<?php echo esc_attr( $values['q'] ); ?>">
				</label>
			</li>
			<li class="filter-type filter">
				<?php
				fmovie_filter_radio_dropdown(
					'type',
					__( 'Type', 'fmovie' ),
					'Type',
					array(
						'movies' => __( 'Movies', 'fmovie' ),
						'tv'     => __( 'TV Series', 'fmovie' ),
					),
					$values['type']
				);
				?>
			</li>
			<li class="filter-genre filter">
				<?php fmovie_filter_checkbox_dropdown( 'genre', __( 'Genre', 'fmovie' ), 'lg c4', $terms['genre'], $values['genre'] ); ?>
			</li>
			<li class="filter-country filter">
				<?php fmovie_filter_checkbox_dropdown( 'origin', __( 'Country', 'fmovie' ), 'lg c4', $terms['origin'], $values['origin'] ); ?>
			</li>
			<li class="filter-year filter">
				<?php fmovie_filter_checkbox_dropdown( 'release', __( 'Year', 'fmovie' ), 'md c3', $terms['release'], $values['release'] ); ?>
			</li>
			<li class="filter-rated filter">
				<?php fmovie_filter_radio_dropdown( 'rated', _x( 'Rating', 'age rating of a title', 'fmovie' ), 'rating', $rated, $values['rated'] ); ?>
			</li>
			<li class="filter-sort filter">
				<?php fmovie_filter_radio_dropdown( 'sort', __( 'Sort by', 'fmovie' ), 'sort-by', $sort_labels, $values['sort'] ); ?>
			</li>
			<li class="filter-reset filter">
				<a class="btn btn-secondary" href="<?php echo esc_url( fmovie_filter_page_url() ); ?>"><?php echo esc_html__( 'reset', 'fmovie' ); ?></a>
			</li>
			<li class="filter-submit filter">
				<button class="btn-filter btn btn-primary" type="submit"><i class="bi bi-x-diamond-fill"></i> <?php esc_html_e( 'Filter', 'fmovie' ); ?></button>
			</li>
		</ul>
	</form>
	<?php
}

/**
 * Keep filtered result pages out of search engines (endless combinations),
 * while the plain Filters page stays indexable.
 */
function fmovie_filter_robots( array $robots ): array {
	if ( is_page( 'filters' ) && array_filter( fmovie_filter_values() ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'fmovie_filter_robots' );
