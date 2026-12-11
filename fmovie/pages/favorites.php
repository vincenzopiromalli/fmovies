<?php
/**
 * Template Name: favorites
 *
 * The titles are loaded by assets/js/favorites.js from the visitor's browser.
 *
 * @package fmovie
 */

get_header();

$fmovie_tabs = array(
	'time' => array(
		'all'   => __( 'All', 'fmovie' ),
		'day'   => __( 'Today', 'fmovie' ),
		'week'  => __( 'Week', 'fmovie' ),
		'month' => __( 'Month', 'fmovie' ),
	),
	'type' => array(
		'all'   => __( 'All', 'fmovie' ),
		'movie' => __( 'Movies', 'fmovie' ),
		'tv'    => __( 'TV Series', 'fmovie' ),
	),
);
$fmovie_labels = array(
	'time' => __( 'Added', 'fmovie' ),
	'type' => __( 'Type', 'fmovie' ),
);
?>
<div class="container">
	<div class="aside-wrapper fav-wrapper">
		<aside class="main">
			<section>
				<div class="head">
					<div class="start">
						<h2 class="title"><i class="bi bi-file-play-fill"></i> <?php the_title(); ?></h2>
					</div>
				</div>
				<div class="clearfix"></div>
				<div class="filmlist movies items active">
					<div id="page-favorites"></div>
					<p class="fav-none alert alert-dark p-5 m-5" hidden><?php esc_html_e( 'No favorites match these filters.', 'fmovie' ); ?></p>
				</div>
			</section>
		</aside>
		<aside class="sidebar">
			<section class="fav-tools">
				<div class="head">
					<div class="start">
						<h2 class="title"><i class="bi bi-funnel-fill"></i> <?php esc_html_e( 'My list', 'fmovie' ); ?></h2>
					</div>
				</div>
				<div class="body">
					<?php foreach ( $fmovie_tabs as $fmovie_filter => $fmovie_values ) : ?>
						<p class="fav-label"><?php echo esc_html( $fmovie_labels[ $fmovie_filter ] ); ?></p>
						<div class="tabs top fav-filter" data-filter="<?php echo esc_attr( $fmovie_filter ); ?>">
							<?php foreach ( $fmovie_values as $fmovie_value => $fmovie_name ) : ?>
								<span class="tab<?php echo 'all' === $fmovie_value ? ' active' : ''; ?>" data-value="<?php echo esc_attr( $fmovie_value ); ?>"><a href="#" class="top_link"><?php echo esc_html( $fmovie_name ); ?></a></span>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
					<p class="fav-count"></p>
					<button type="button" class="btn btn-secondary w-100 fav-clear" disabled><i class="bi bi-trash3"></i> <?php esc_html_e( 'Remove all', 'fmovie' ); ?></button>
				</div>
			</section>
		</aside>
	</div>
</div>
<?php
get_footer();
