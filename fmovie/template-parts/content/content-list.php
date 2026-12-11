<?php
/**
 * A page of titles: heading, optional tools, the grid, page links, sidebar.
 *
 * Arguments: "title" (heading text), "query" (WP_Query, the main query when
 * left out), "tools" ("filters" or "letters"), "empty" (text shown without
 * results), "class" (classes of the grid).
 *
 * @package fmovie
 */

$fmovie_query = $args['query'] ?? $GLOBALS['wp_query'];
$fmovie_tools = $args['tools'] ?? '';
?>
<div class="container">
	<div class="aside-wrapper">
		<aside class="main">
			<section>
				<div class="head">
					<div class="start">
						<h2 class="title"><i class="bi bi-file-play-fill"></i> <?php echo esc_html( $args['title'] ?? get_the_title() ); ?></h2>
					</div>
				</div>
				<?php
				if ( 'filters' === $fmovie_tools ) {
					fmovie_filter_form();
				} elseif ( 'letters' === $fmovie_tools ) {
					fmovie_letter_links();
				}
				?>
				<div class="clearfix"></div>
				<div class="<?php echo esc_attr( $args['class'] ?? 'filmlist movies items active' ); ?>">
					<?php fmovie_render_items( $fmovie_query, $args['empty'] ?? '' ); ?>
				</div>
				<nav class="navigation">
					<?php fmovie_pagination( (int) $fmovie_query->max_num_pages ); ?>
				</nav>
			</section>
		</aside>
		<?php get_template_part( 'template-parts/content/content', 'sidebar' ); ?>
	</div>
</div>
