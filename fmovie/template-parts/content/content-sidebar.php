<?php
/**
 * Sidebar: the widgets and the recently updated titles.
 *
 * @package fmovie
 */

$fmovie_query = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 10,
		'orderby'        => 'modified',
		'no_found_rows'  => true,
	)
);
?>
<aside class="sidebar">
	<?php if ( is_active_sidebar( 'sidebar-1' ) ) : ?>
		<?php dynamic_sidebar( 'sidebar-1' ); ?>
	<?php endif; ?>
	<section>
		<div class="head">
			<div class="start">
				<h2 class="title"><i class="bi bi-file-play-fill"></i> <?php esc_html_e( 'Recently Updated', 'fmovie' ); ?></h2>
			</div>
		</div>
		<div class="body">
			<div class="scaff top9 related items">
				<?php
				while ( $fmovie_query->have_posts() ) {
					$fmovie_query->the_post();
					get_template_part( 'template-parts/content/content', 'mini' );
				}
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
</aside>
