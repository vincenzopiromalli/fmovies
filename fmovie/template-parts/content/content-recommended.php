<?php
/**
 * Title page: related titles.
 *
 * @package fmovie
 */

if ( 1 !== (int) get_option( 'admin_related_post' ) ) {
	return;
}

$fmovie_query = fmovie_related_query( get_the_ID(), 10 );

if ( ! $fmovie_query->have_posts() ) {
	return;
}
?>
<section>
	<div class="head">
		<div class="start">
			<h2 class="title"><i class="bi bi-file-play-fill"></i> <?php esc_html_e( 'You may also like', 'fmovie' ); ?></h2>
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
