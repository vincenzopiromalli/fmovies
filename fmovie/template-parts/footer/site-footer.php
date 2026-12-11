<?php
/**
 * Site footer: logo, menus and legal lines.
 *
 * @package fmovie
 */

$fmovie_menus = array(
	'start' => 'footer_left',
	'end'   => 'footer_right',
);
?>
<footer class="site-footer" id="colophon">
	<div class="container">
		<div class="head">
			<div class="start"></div>
			<div class="end">
				<?php if ( has_custom_logo() ) : ?>
					<div class="logo"><?php the_custom_logo(); ?></div>
				<?php else : ?>
					<div class="logo_txt"><?php bloginfo( 'name' ); ?></div>
				<?php endif; ?>
			</div>
		</div>
		<div class="body">
			<?php foreach ( $fmovie_menus as $fmovie_side => $fmovie_location ) : ?>
				<div class="<?php echo esc_attr( $fmovie_side ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => $fmovie_location,
							'container'      => '',
							'menu_class'     => str_replace( '_', '-', $fmovie_location ),
							'fallback_cb'    => '__return_false',
							'items_wrap'     => "<ul class=\"%2\$s\">\n%3\$s\n</ul>\n",
							'depth'          => 1,
						)
					);
					?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="abs">
			<div><?php echo wp_kses_post( SLOGAN ); ?></div>
			<div class="bottom-text"><?php esc_html_e( 'This site does not store any files on our server, we only linked to the media which is hosted on 3rd party services.', 'fmovie' ); ?></div>
			<div class="text-muted small">
				<p class="footer-copyright">
					<?php echo esc_html( sprintf( /* translators: 1: site name, 2: year. */ __( '%1$s © %2$s. All Rights Reserved', 'fmovie' ), get_bloginfo( 'name' ), wp_date( 'Y' ) ) ); ?>
				</p>
				<?php fmovie_site_info(); ?>
			</div>
		</div>
	</div>
</footer>
