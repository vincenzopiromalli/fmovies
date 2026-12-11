<?php
/**
 * Page head and site header.
 *
 * @package fmovie
 */

?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<div class="wrapper">
		<?php
		if ( ! is_front_page() ) {
			get_template_part( 'template-parts/header/site-header' );
		}
		?>
		<main>
