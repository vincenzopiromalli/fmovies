<?php
/**
 * Home listing: the "Recommended" tabs (movies, series, popular).
 *
 * @package fmovie
 */

if ( 1 !== (int) get_option( 'admin_reccomended' ) ) {
	return;
}

$fmovie_updated = array( 'updated' => true );
$fmovie_tabs    = array(
	'movies'   => array( __( 'Movies', 'fmovie' ), fmovie_section_query( 'recommended', 7, $fmovie_updated + array( 'without' => 'tv-series' ) ) ),
	'tv'       => array( __( 'TV Series', 'fmovie' ), fmovie_section_query( 'recommended', 7, $fmovie_updated + array( 'without' => 'movies' ) ) ),
	'trending' => array( __( 'Popular', 'fmovie' ), fmovie_section_query( 'trending', 7 ) ),
);
?>
<section class="mt-5 recs">
	<div class="head">
		<div class="start">
			<h2 class="title"><i class="bi bi-file-play-fill"></i> <?php esc_html_e( 'Recommended', 'fmovie' ); ?></h2>
			<div class="tabs">
				<?php foreach ( $fmovie_tabs as $fmovie_name => $fmovie_tab ) : ?>
					<span class="tab<?php echo 'movies' === $fmovie_name ? ' active' : ''; ?>" data-panel="recs-<?php echo esc_attr( $fmovie_name ); ?>"><?php echo esc_html( $fmovie_tab[0] ); ?></span>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php foreach ( $fmovie_tabs as $fmovie_name => $fmovie_tab ) : ?>
		<div class="tab-content" id="recs-<?php echo esc_attr( $fmovie_name ); ?>"<?php echo 'movies' === $fmovie_name ? '' : ' hidden'; ?>>
			<div class="movies items">
				<?php fmovie_render_items( $fmovie_tab[1] ); ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
