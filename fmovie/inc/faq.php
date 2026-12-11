<?php
/**
 * FAQ page: its questions are ordinary "Details" blocks, edited in the page
 * editor. On the FAQ page those blocks are given the theme's accordion look, so
 * the page reads the same whether the questions come from the editor or from
 * the built-in fallback list.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * The questions and answers the FAQ page starts with, as the editor's block
 * markup, so a fresh page is already filled in and editable.
 *
 * @return string
 */
function fmovie_faq_default_content(): string {
	$name = get_bloginfo( 'name' );
	$faq  = array(
		/* translators: %s: site name. */
		sprintf( __( 'Is it legal to watch movies on %s ?', 'fmovie' ), $name ) => __( 'Absolutely, Watching is totally legal. We also do not host the movies, we link to them.', 'fmovie' ),
		__( 'I can\'t find my favorite movies, what can I do?', 'fmovie' )       => __( 'Please use the Request form and we will upload these movies for you.', 'fmovie' ),
		__( 'How to change quality of the movie i am watching ?', 'fmovie' )     => __( 'Most of movies have some quality options (1080p, 720p, 480p, 360p). You can choose which you want. Some of them just have 720p and 360p and it will display HD/SD badge.', 'fmovie' ),
	);

	$blocks = '';
	foreach ( $faq as $question => $answer ) {
		$blocks .= sprintf(
			"<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>%s</summary><!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n",
			esc_html( $question ),
			esc_html( $answer )
		);
	}

	return trim( $blocks );
}

/**
 * Gives the Details blocks of the FAQ page the theme's accordion look.
 *
 * @param string $content Rendered block.
 * @param array  $block   Parsed block.
 * @return string
 */
function fmovie_faq_details_markup( string $content, array $block ): string {
	if ( 'core/details' !== ( $block['blockName'] ?? '' ) || ! is_page_template( 'pages/faq.php' ) ) {
		return $content;
	}

	// Pull the summary (the question) and the rest (the answer) apart.
	if ( ! preg_match( '#<summary[^>]*>(.*?)</summary>(.*)</details>#is', $content, $match ) ) {
		return $content;
	}

	static $first = true;
	$open         = $first ? ' open' : '';
	$first        = false;

	$question = trim( $match[1] );
	$answer   = trim( $match[2] );

	return sprintf(
		'<details class="card" name="faq"%s><summary class="card-header p-2"><h2 class="h5 mb-0"><span class="btn btn-link">%s</span></h2></summary><div class="card-body">%s</div></details>',
		$open,
		$question,
		$answer
	);
}
add_filter( 'render_block', 'fmovie_faq_details_markup', 10, 2 );

/**
 * Wraps the FAQ page content in the accordion container, so the cards stack the
 * way the built-in list does.
 *
 * @param string $content Post content.
 * @return string
 */
function fmovie_faq_wrap( string $content ): string {
	if ( ! is_singular() || ! is_page_template( 'pages/faq.php' ) || '' === trim( $content ) ) {
		return $content;
	}

	return '<div class="accordion">' . $content . '</div>';
}
add_filter( 'the_content', 'fmovie_faq_wrap', 20 );
