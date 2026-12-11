<?php
/**
 * Site header: menu, logo, search and login.
 *
 * @package fmovie
 */

?>
<header id="masthead"<?php echo is_page( 'home' ) ? ' class="abs-head"' : ''; ?>>
	<div class="container">
		<div class="wrapper justify-content-between align-items-center">
			<div class="start">
				<?php
				get_template_part( 'template-parts/header/site-nav' );
				get_template_part( 'template-parts/header/site-branding' );
				?>
			</div>
			<?php get_search_form(); ?>
			<div class="end">
				<?php get_template_part( 'template-parts/header/site-login' ); ?>
			</div>
		</div>
	</div>
</header>
