<?php

defined( 'ABSPATH' ) || exit;

define( 'FMOVIE_VERSION', (string) wp_get_theme()->get( 'Version' ) );

$fmovies_includes = array(
	'options.php',
	'core.php',
	'security.php',
	'setup.php',
	'terms.php',
	'install.php',
	'comments.php',
	'styles.php',
	'widgets.php',
	'related.php',
	'template-tags.php',
	'pagination.php',
	'suggestions.php',
	'favorites.php',
	'colors.php',
	'queries.php',
	'filters.php',
	'rating.php',
	'report.php',
	'views.php',
	'tmdb.php',
	'sources.php',
	'watch.php',
	'importer.php',
	'forms.php',
	'login.php',
	'faq.php',
	'seo.php',
	'markup.php',
);

foreach ( $fmovies_includes as $file ) {
	require_once get_theme_file_path( 'inc/' . $file );
}

if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/editor.php' );
}
