<?php
/**
 * Comments of a title, with the WordPress commenting system.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="comments-area bl">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title"><?php comments_number( esc_html__( 'No Comments', 'fmovie' ), esc_html__( '1 Comment', 'fmovie' ), '% ' . esc_html__( 'Comments', 'fmovie' ) ); ?></h2>
		<span class="title-line"></span>
		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'avatar_size' => 60,
					'style'       => 'ul',
					'callback'    => 'fmovie_comment',
					'type'        => 'all',
				)
			);
			?>
		</ol>
		<?php
		the_comments_pagination(
			array(
				'prev_text' => '<i class="bi bi-chevron-left"></i> <span class="screen-reader-text">' . esc_html__( 'Previous', 'fmovie' ) . '</span>',
				'next_text' => '<span class="screen-reader-text">' . esc_html__( 'Next', 'fmovie' ) . '</span> <i class="bi bi-chevron-right"></i>',
			)
		);
	endif;

	if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) :
		?>
		<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'fmovie' ); ?></p>
		<?php
	endif;

	comment_form();
	?>
</section>
