<?php
/**
 * A promoted link: one of the two set in the theme options, at random. The
 * picture is the theme's own image (assets/img/zolvex.png), so nothing is
 * loaded from an outside service. With no link set the picture is still shown,
 * without a destination.
 *
 * @package fmovie
 */

if ( 1 !== (int) get_option( 'admin_sponsor' ) ) {
	return;
}

$fmovie_links = array(
	array( SPONSOR1, BUTTON1 ),
	array( SPONSOR2, BUTTON2 ),
);

[ $fmovie_link, $fmovie_text ] = $fmovie_links[ wp_rand( 0, 1 ) ];

$fmovie_image = get_template_directory_uri() . '/assets/img/zolvex.png';
?>
<div class="mt-4">
	<div class="mb-3 text-center">
		<?php if ( '' !== (string) $fmovie_link ) : ?>
		<a href="<?php echo esc_url( $fmovie_link ); ?>" target="_blank" rel="noopener">
			<img src="<?php echo esc_url( $fmovie_image ); ?>" alt="<?php echo esc_attr( $fmovie_text ); ?>" style="max-width: 100%">
		</a>
		<?php else : ?>
		<img src="<?php echo esc_url( $fmovie_image ); ?>" alt="<?php echo esc_attr( $fmovie_text ); ?>" style="max-width: 100%">
		<?php endif; ?>
	</div>
</div>
