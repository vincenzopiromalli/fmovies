<?php
/**
 * Header search box, printed by get_search_form().
 *
 * @package fmovie
 */

?>
<div class="step">
	<div class="search-box">
		<button class="search-toggler" aria-label="<?php esc_attr_e( 'Search...', 'fmovie' ); ?>">
			<span class="sr-only"><?php esc_html_e( 'Search...', 'fmovie' ); ?></span>
			<i class="bi bi-search"></i>
		</button>
		<div class="search-wrap">
			<?php get_template_part( 'template-parts/header/search-form', null, array( 'labels' => true ) ); ?>
			<div class="suggestions"></div>
		</div>
	</div>
</div>
