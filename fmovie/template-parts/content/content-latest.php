<?php
/**
 * Home listing: "Latest Movies" and "Latest TV Series".
 *
 * @package fmovie
 */

$fmovie_sections = array(
	'movies'    => array( 'admin_latest_movies', __( 'Latest Movies', 'fmovie' ) ),
	'tv-series' => array( 'admin_latest_series', __( 'Latest TV Series', 'fmovie' ) ),
);

foreach ( $fmovie_sections as $fmovie_slug => [ $fmovie_option, $fmovie_label ] ) :
	if ( 1 !== (int) get_option( $fmovie_option ) ) {
		continue;
	}
	?>
	<section class="mt-5">
		<div class="head">
			<div class="start">
				<h2 class="title"><i class="bi bi-file-play-fill"></i> <?php echo esc_html( $fmovie_label ); ?></h2>
			</div>
			<div class="end">
				<a class="btn btn-sm btn-outline-body-color" href="<?php echo esc_url( fmovie_section_url( $fmovie_slug ) ); ?>"><?php esc_html_e( 'View more', 'fmovie' ); ?> <i class="bi bi-arrow-up-right"></i></a>
			</div>
		</div>
		<div class="movies items">
			<?php fmovie_render_items( fmovie_section_query( $fmovie_slug ) ); ?>
		</div>
	</section>
	<?php
endforeach;
