<?php
/**
 * What a fresh site needs to work: the pages, the menus and the sidebar.
 *
 * The pages are checked at every setup run, because the site depends on them.
 * Menus, widgets and the rest are prepared once, on the first activation, so
 * later choices of the owner are never undone.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages of the site: slug => title, template and content.
 *
 * @return array<string,array{0:string,1:string,2:string}>
 */
function fmovie_install_page_list(): array {
	return array(
		'home'         => array( 'Home', 'home.php', '' ),
		'favorites'    => array( 'Favorites', 'pages/favorites.php', '' ),
		'top-imdb'     => array( 'Top IMDB', 'pages/top.php', '' ),
		'most-watched' => array( 'Most Watched', 'pages/most-watched.php', '' ),
		'contact'      => array( 'Contact', 'pages/contact.php', '' ),
		'request'      => array( 'Request', 'pages/request.php', '' ),
		'faqs'         => array( 'FAQs', 'pages/faq.php', fmovie_faq_default_content() ),
		'filters'      => array( 'Filters', 'pages/filters.php', '' ),
		'az-list'      => array( 'AZ List', 'pages/az-list.php', '' ),
	);
}

/**
 * Texts older versions of the theme put in its pages.
 *
 * @return string[]
 */
function fmovie_install_placeholders(): array {
	return array(
		'Home Content',
		'Favorites Content',
		'Top IMDB Content',
		'Most Watched Content',
		'Contact Content',
		'Request Content',
		'FAQ Content',
		'This is the page for Filters, do not delete this page!',
		'This is the page for AZ List, do not delete this page!',
	);
}

/**
 * ID of the page that uses a template, or 0.
 */
function fmovie_install_find_page( string $slug, string $template ): int {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $template, // phpcs:ignore WordPress.DB.SlowDBQuery
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
		)
	);

	if ( $pages ) {
		return (int) $pages[0];
	}

	$page = get_page_by_path( $slug );

	return $page ? (int) $page->ID : 0;
}

/**
 * Creates the missing pages and gives each one its template.
 *
 * @return array<string,int> slug => page ID.
 */
function fmovie_install_pages(): array {
	$ids = array();

	foreach ( fmovie_install_page_list() as $slug => [ $title, $template, $content ] ) {
		$page_id = fmovie_install_find_page( $slug, $template );

		if ( ! $page_id ) {
			$page_id = (int) wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_title'     => $title,
					'post_name'      => $slug,
					'post_status'    => 'publish',
					'post_content'   => $content,
					'ping_status'    => 'closed',
					'comment_status' => 'closed',
				)
			);
		}

		// Older versions filled the pages with a placeholder; an empty page that
		// has starting content (the FAQ) gets it, so it can be edited.
		$current = trim( (string) get_post_field( 'post_content', $page_id ) );
		if ( $page_id && ( in_array( $current, fmovie_install_placeholders(), true ) || ( '' === $current && '' !== $content ) ) ) {
			wp_update_post(
				array(
					'ID'           => $page_id,
					'post_content' => $content,
				)
			);
		}

		if ( $page_id && $template !== get_post_meta( $page_id, '_wp_page_template', true ) ) {
			update_post_meta( $page_id, '_wp_page_template', $template );
		}

		$ids[ $slug ] = $page_id;
	}

	return $ids;
}

/**
 * Gives a menu to every menu position that has none.
 *
 * @param array<string,int> $pages slug => page ID.
 */
function fmovie_install_menus( array $pages ): void {
	$menus = array(
		'header'       => array( 'Header', array( 'home', 'category:movies', 'category:tv-series' ) ),
		'footer_left'  => array( 'Footer Left', array( 'home', 'az-list', 'most-watched', 'top-imdb', 'favorites' ) ),
		'footer_right' => array( 'Footer Right', array( 'faqs', 'contact', 'request' ) ),
	);

	$locations = get_nav_menu_locations();

	foreach ( $menus as $location => [ $name, $items ] ) {
		if ( ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
			continue;
		}

		$menu    = wp_get_nav_menu_object( $name );
		$menu_id = $menu ? (int) $menu->term_id : wp_create_nav_menu( $name );

		if ( is_wp_error( $menu_id ) ) {
			continue;
		}

		if ( ! $menu ) {
			foreach ( $items as $item ) {
				$term = str_starts_with( $item, 'category:' ) ? fmovie_service_term_id( substr( $item, 9 ), true ) : 0;

				if ( $term ) {
					$link = array(
						'menu-item-type'      => 'taxonomy',
						'menu-item-object'    => 'category',
						'menu-item-object-id' => $term,
					);
				} elseif ( ! empty( $pages[ $item ] ) ) {
					$link = array(
						'menu-item-type'      => 'post_type',
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $pages[ $item ],
					);
				} else {
					continue;
				}

				wp_update_nav_menu_item( $menu_id, 0, $link + array( 'menu-item-status' => 'publish' ) );
			}
		}

		$locations[ $location ] = (int) $menu_id;
	}

	set_theme_mod( 'nav_menu_locations', $locations );
}

/**
 * Adds a widget and returns its ID.
 */
function fmovie_install_widget( string $id_base, array $settings ): string {
	$instances = (array) get_option( 'widget_' . $id_base, array() );
	$numbers   = array_filter( array_keys( $instances ), 'is_int' );
	$number    = $numbers ? max( $numbers ) + 1 : 2;

	$instances[ $number ]      = $settings;
	$instances['_multiwidget'] = 1;
	update_option( 'widget_' . $id_base, $instances );

	return $id_base . '-' . $number;
}

/**
 * Fills the sidebar with the Top list and the genres when it is empty.
 */
function fmovie_install_widgets(): void {
	$sidebars = wp_get_sidebars_widgets();

	if ( ! empty( $sidebars['sidebar-1'] ) ) {
		return;
	}

	$sidebars['sidebar-1'] = array(
		fmovie_install_widget(
			'tabs_widget',
			array( 'title' => '' )
		),
		fmovie_install_widget(
			'categories_custom',
			array(
				'title' => 'Genres',
				'count' => 1,
			)
		),
	);

	wp_set_sidebars_widgets( $sidebars );
}

/**
 * Puts the widgets back in the sidebar after another theme was used.
 *
 * WordPress saves the sidebar when a theme is left, but with a single sidebar
 * it does not look at that copy on the way back when the other theme had no
 * sidebar of its own: the widgets stay among the inactive ones.
 */
function fmovie_install_restore_widgets(): void {
	$saved    = get_theme_mod( 'sidebars_widgets' );
	$sidebars = wp_get_sidebars_widgets();

	if ( ! is_array( $saved ) || empty( $saved['data']['sidebar-1'] ) || ! empty( $sidebars['sidebar-1'] ) ) {
		return;
	}

	$inactive = (array) ( $sidebars['wp_inactive_widgets'] ?? array() );
	$back     = array_values( array_intersect( (array) $saved['data']['sidebar-1'], $inactive ) );

	if ( $back ) {
		$sidebars['sidebar-1']           = $back;
		$sidebars['wp_inactive_widgets'] = array_values( array_diff( $inactive, $back ) );

		wp_set_sidebars_widgets( $sidebars );
		remove_theme_mod( 'sidebars_widgets' );
	}
}

/**
 * Moves the WordPress sample post to the trash on a site with no other post:
 * it would be listed as a TV series.
 */
function fmovie_install_drop_sample_post(): void {
	$sample = get_post( 1 );

	if ( $sample && 'post' === $sample->post_type && 'hello-world' === $sample->post_name && 1 === (int) wp_count_posts()->publish ) {
		wp_trash_post( 1 );
	}
}

/**
 * First activation only: menus, sidebar, genre addresses and the sample post.
 *
 * @param array<string,int> $pages slug => page ID.
 */
function fmovie_install_once( array $pages ): void {
	if ( get_option( 'fmovie_installed' ) ) {
		return;
	}

	fmovie_install_menus( $pages );
	fmovie_install_widgets();
	fmovie_install_drop_sample_post();

	if ( '' === (string) get_option( 'category_base' ) ) {
		update_option( 'category_base', 'genre' );
	}

	update_option( 'fmovie_installed', FMOVIE_VERSION );
}
