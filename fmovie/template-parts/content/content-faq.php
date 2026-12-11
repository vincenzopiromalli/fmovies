<?php
/**
 * Questions and answers of the FAQ page.
 *
 * @package fmovie
 */

$fmovie_faq = array(
	/* translators: %s: site name. */
	sprintf( __( 'Is it legal to watch movies on %s ?', 'fmovie' ), get_bloginfo( 'name' ) ) => __( 'Absolutely, Watching is totally legal. We also do not host the movies, we link to them.', 'fmovie' ),
	__( 'I can\'t find my favorite movies, what can I do?', 'fmovie' )   => __( 'Please use the Request form and we will upload these movies for you.', 'fmovie' ),
	__( 'How to change quality of the movie i am watching ?', 'fmovie' ) => __( 'Most of movies have some quality options (1080p, 720p, 480p, 360p). You can choose which you want. Some of them just have 720p and 360p and it will display HD/SD badge.', 'fmovie' ),
);

$fmovie_first = true;
?>
<div class="accordion">
	<?php foreach ( $fmovie_faq as $fmovie_question => $fmovie_answer ) : ?>
		<details class="card" name="faq"<?php echo $fmovie_first ? ' open' : ''; ?>>
			<summary class="card-header p-2">
				<h2 class="h5 mb-0"><span class="btn btn-link"><?php echo esc_html( $fmovie_question ); ?></span></h2>
			</summary>
			<div class="card-body"><?php echo esc_html( $fmovie_answer ); ?></div>
		</details>
		<?php
		$fmovie_first = false;
	endforeach;
	?>
</div>
