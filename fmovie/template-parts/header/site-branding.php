<?php
/**
 * Header logo: the custom logo, or the site name.
 *
 * @package fmovie
 */

if ( has_custom_logo() ) {
	the_custom_logo();
	return;
}

$fmovie_name = get_bloginfo( 'name' );

if ( '' === $fmovie_name ) {
	return;
}
?>
<p class="site-title"><a href="<?php echo esc_url( home_url( '/home' ) ); ?>"><?php echo esc_html( $fmovie_name ); ?></a></p>
