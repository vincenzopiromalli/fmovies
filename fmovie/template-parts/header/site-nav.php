<?php
/**
 * Header menu and its toggle button.
 *
 * @package fmovie
 */

?>
<div id="menu-toggler"><i class="bi bi-list-nested"></i></div>
<?php if ( has_nav_menu( 'header' ) ) : ?>
	<div id="menu">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'header',
				'container'      => false,
				'fallback_cb'    => '__return_false',
				'items_wrap'     => "<ul>\n%3\$s\n</ul>\n",
				'depth'          => 2,
			)
		);
		?>
	</div>
<?php endif; ?>
