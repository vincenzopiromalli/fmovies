<?php
/**
 * Search form with the Filter button, shared by the header and the front page.
 *
 * @package fmovie
 */

$fmovie_labels = ! empty( $args['labels'] );
?>
<form role="form" id="search" class="d-flex align-items-center" action="<?php echo esc_url( home_url( '/' ) ); ?>" autocomplete="off">
	<a class="filter-btn btn btn-sm" href="<?php echo esc_url( home_url( '/filters' ) ); ?>" role="button" aria-label="<?php esc_attr_e( 'Filter', 'fmovie' ); ?>">
		<i class="bi bi-funnel"></i>
		<?php esc_html_e( 'Filter', 'fmovie' ); ?>
	</a>
	<input type="text"<?php echo $fmovie_labels ? ' aria-label="' . esc_attr( __( 'Search...', 'fmovie' ) ) . '"' : ''; ?> placeholder="<?php esc_attr_e( 'Search...', 'fmovie' ); ?>" name="s" required>
	<button type="submit" aria-label="<?php esc_attr_e( 'Submit', 'fmovie' ); ?>">
		<?php if ( $fmovie_labels ) : ?>
			<span class="sr-only"><?php esc_html_e( 'Submit', 'fmovie' ); ?></span>
		<?php endif; ?>
		<i class="bi bi-search"></i>
	</button>
</form>
