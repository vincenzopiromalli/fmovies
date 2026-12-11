<?php
/**
 * Front page: logo, search and the site description.
 *
 * @package fmovie
 */

$fmovie_name    = get_bloginfo( 'name' );
$fmovie_tagline = get_bloginfo( 'description', 'display' );
?>
<div class="container sm">
	<div class="i-wrapper">
		<div class="i-head">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
				<h1 class="sr-only"><?php echo esc_html( $fmovie_name ); ?></h1>
			<?php elseif ( '' !== $fmovie_name ) : ?>
				<h1 class="logo text-center d-block"><a href="<?php echo esc_url( home_url( '/home' ) ); ?>" rel="home"><?php echo esc_html( $fmovie_name ); ?></a></h1>
			<?php endif; ?>
			<h2 class="slogan text-center font-weight-medium"><?php echo esc_html( $fmovie_tagline ); ?></h2>
			<div class="search-box d-flex justify-content-center mt-4">
				<div class="search-wrap">
					<?php get_template_part( 'template-parts/header/search-form' ); ?>
					<div class="suggestions"></div>
				</div>
			</div>
			<div class="topsearch mt-3 text-center">
				<span><?php esc_html_e( 'Top search:', 'fmovie' ); ?></span>
				<?php foreach ( fmovie_top_search_ids() as $fmovie_id ) : ?>
					<a href="<?php echo esc_url( get_permalink( $fmovie_id ) ); ?>" title="<?php echo esc_attr( get_the_title( $fmovie_id ) ); ?>"><?php echo esc_html( get_the_title( $fmovie_id ) ); ?></a>
				<?php endforeach; ?>
			</div>
			<div class="text-center mt-4 mb-2">
				<a role="button" class="btn btn-primary px-5" href="<?php echo esc_url( home_url( '/home' ) ); ?>" rel="home"><?php esc_html_e( 'Go to Homepage', 'fmovie' ); ?> <i class="bi bi-caret-right-square"></i></a>
			</div>
		</div>
		<?php if ( 1 === (int) get_option( 'admin_sharebuttons' ) ) : ?>
			<div class="i-bookmark p-4">
				<div class="text-center">
					<?php
					/* translators: %s: site name. */
					echo esc_html( sprintf( __( 'Share %s to your friends!', 'fmovie' ), ucfirst( $fmovie_name ) ) );
					?>
				</div>
				<div class="mt-2 text-center">
					<?php get_template_part( 'template-parts/content/content', 'sharing' ); ?>
				</div>
			</div>
		<?php endif; ?>
		<div class="i-article" id="deschome">
			<h2 class="heading"><?php echo esc_html( ucfirst( $fmovie_name ) . ' - ' . $fmovie_tagline ); ?></h2>
			<?php echo wp_kses_post( wpautop( DESCHOME ) ); ?>
		</div>
	</div>
</div>
