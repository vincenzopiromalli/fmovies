<?php
/**
 * Home listing: slider, trending, recommended tabs and latest titles.
 *
 * @package fmovie
 */

?>
<h1 class="sr-only"><?php bloginfo( 'name' ); ?></h1>
<?php
get_template_part( 'template-parts/content/content', 'featured' );
get_template_part( 'template-parts/content/content', 'trending' );
?>
<div class="container">
	<div class="aside-wrapper home-page">
		<div class="main">
			<?php
			get_template_part( 'template-parts/content/content', 'tabs' );
			get_template_part( 'template-parts/content/content', 'feature' );
			get_template_part( 'template-parts/content/content', 'latest' );

			if ( is_page() && '' !== trim( (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) :
				?>
				<section class="mt-5">
					<div class="content">
						<?php
						while ( have_posts() ) {
							the_post();
							the_content();
						}
						?>
						<div class="clearfix"></div>
					</div>
				</section>
				<?php
			endif;
			?>
		</div>
		<?php get_template_part( 'template-parts/content/content', 'sidebar' ); ?>
	</div>
</div>
