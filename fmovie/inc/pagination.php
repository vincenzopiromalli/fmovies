<?php
/**
 * Numbered pagination of the lists.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'next_posts_link_attributes', fn(): string => 'class="next" rel="next" aria-label="Next"' );
add_filter( 'previous_posts_link_attributes', fn(): string => 'class="prev" rel="prev" aria-label="Previous"' );

/**
 * One link of the pagination.
 *
 * @param int    $page  Page it leads to.
 * @param string $label Markup shown inside the link.
 * @param string $rel   Relation: first, prev, next, last or none.
 */
function fmovie_page_link( int $page, string $label, string $rel = '' ): string {
	$names = array(
		'first' => __( 'First page', 'fmovie' ),
		'prev'  => __( 'Previous', 'fmovie' ),
		'next'  => __( 'Next', 'fmovie' ),
		'last'  => __( 'Last page', 'fmovie' ),
	);

	return sprintf(
		'<li class="page-item"><a class="page-link%s" href="%s"%s%s>%s</a></li>' . "\n",
		in_array( $rel, array( 'prev', 'next' ), true ) ? ' ' . $rel : '',
		esc_url( get_pagenum_link( $page ) ),
		$rel ? ' rel="' . esc_attr( $rel ) . '"' : '',
		isset( $names[ $rel ] ) ? ' aria-label="' . esc_attr( $names[ $rel ] ) . '"' : '',
		$rel ? '<span aria-hidden="true">' . $label . '</span>' : $label
	);
}

/**
 * Prints the pagination: the current page, $range pages on each side and the
 * arrows; every page when there are few.
 *
 * @param int $pages Total pages; 0 reads the main query.
 * @param int $range Pages shown on each side of the current one.
 */
function fmovie_pagination( int $pages = 0, int $range = 2 ): void {
	$current = max( 1, (int) get_query_var( 'paged' ) );
	$pages   = max( 1, $pages ?: (int) $GLOBALS['wp_query']->max_num_pages );
	$many    = $pages > $range * 2 + 1;
	$first   = $many ? max( 1, $current - $range ) : 1;
	$last    = $many ? min( $pages, $current + $range ) : $pages;

	if ( 1 === $pages ) {
		return;
	}

	$html = '';

	if ( $many && $current > 3 ) {
		$html .= fmovie_page_link( 1, '&laquo;', 'first' );
	}
	if ( $many && $current > 1 ) {
		$html .= fmovie_page_link( $current - 1, '&lsaquo;', 'prev' );
	}
	for ( $page = $first; $page <= $last; $page++ ) {
		$html .= $page === $current
			? '<li class="page-item active" aria-current="page"><span class="page-link">' . $page . "</span></li>\n"
			: fmovie_page_link( $page, (string) $page );
	}
	if ( $many && $current < $pages ) {
		$html .= fmovie_page_link( $current + 1, '&rsaquo;', 'next' );
	}
	if ( $current !== $pages ) {
		$html .= fmovie_page_link( $pages, '&raquo;', 'last' );
	}

	echo "<ul class=\"pagination\">\n" . $html . "</ul>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
