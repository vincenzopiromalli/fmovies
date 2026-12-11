<?php
/**
 * A page of text with the section heading.
 *
 * @package fmovie
 */

?>
<div class="container<?php echo empty( $args['narrow'] ) ? '' : ' sm'; ?>">
	<div class="aside-wrapper">
		<aside class="main">
			<section>
				<div class="head">
					<div class="start">
						<h2 class="title"><i class="bi bi-file-play-fill"></i> <?php the_title(); ?></h2>
					</div>
				</div>
				<div class="clearfix"></div>
				<div class="content">
					<?php
					if ( isset( $args['part'] ) ) {
						get_template_part( 'template-parts/content/content', $args['part'] );
					} else {
						the_content();
						wp_link_pages();
					}
					?>
					<div class="clearfix"></div>
				</div>
			</section>
		</aside>
	</div>
</div>
