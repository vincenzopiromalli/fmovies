<?php
/**
 * WordPress comments: one comment's markup and the form fields.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

/**
 * First letter of the comment author's name, drawn in place of a Gravatar
 * picture: no request leaves the site and no e-mail hash is sent out.
 *
 * @param WP_Comment $comment Comment.
 * @return string
 */
function fmovie_comment_initial( WP_Comment $comment ): string {
	$name = trim( wp_strip_all_tags( (string) get_comment_author( $comment ) ) );

	return '' === $name ? '?' : mb_strtoupper( mb_substr( $name, 0, 1 ) );
}

/**
 * Prints one comment; WordPress closes the list item.
 *
 * @param WP_Comment $comment Comment.
 * @param array      $args    wp_list_comments() arguments.
 * @param int        $depth   Depth of the comment.
 */
function fmovie_comment( WP_Comment $comment, array $args, int $depth ): void {
	?>
	<li <?php comment_class(); ?> id="comment-<?php comment_ID(); ?>">
		<div class="comment-wrap">
			<div class="comment-img">
				<span class="comment-avatar" aria-hidden="true"><?php echo esc_html( fmovie_comment_initial( $comment ) ); ?></span>
			</div>
			<div class="comment-body">
				<h3 class="comment-author"><?php comment_author_link(); ?></h3>
				<span class="comment-date">
					<?php
					/* translators: 1: comment date, 2: comment time. */
					echo esc_html( sprintf( __( '%1$s at %2$s', 'fmovie' ), get_comment_date(), get_comment_time() ) );
					?>
				</span>
				<?php if ( '0' === $comment->comment_approved ) : ?>
					<em class="awaiting"><?php esc_html_e( 'Comment awaiting approval', 'fmovie' ); ?></em><br><br>
				<?php endif; ?>
				<?php comment_text(); ?>
				<span class="comment-reply">
					<?php
					comment_reply_link(
						array_merge(
							$args,
							array(
								'reply_text' => esc_html__( 'Reply', 'fmovie' ) . ' <i class="bi bi-reply"></i>',
								'depth'      => $depth,
							)
						)
					);
					?>
				</span>
			</div>
		</div>
	<?php
}

/**
 * Name and e-mail with placeholders; no website field.
 *
 * @param string[] $fields Default fields.
 * @return string[]
 */
function fmovie_comment_fields( array $fields ): array {
	unset( $fields['url'] );

	return str_replace(
		array( 'id="author"', 'id="email"' ),
		array( 'id="author" placeholder="Name"', 'id="email" placeholder="E-mail"' ),
		$fields
	);
}
add_filter( 'comment_form_default_fields', 'fmovie_comment_fields' );

/**
 * @param array $defaults comment_form() defaults.
 */
function fmovie_comment_form( array $defaults ): array {
	$defaults['title_reply_before']   = '<h2 id="reply-title" class="comment-reply-title h3">';
	$defaults['title_reply_after']    = "</h2>\n";
	$defaults['comment_notes_before'] = "\n" . '<div class="linea"></div>' . "\n";
	$defaults['submit_field']         = '<p class="form-submit">%1$s %2$s</p>' . "\n";
	$defaults['comment_field']        = '<p class="comment-form-comment"><label for="comment">Comment <span class="required">*</span></label><textarea placeholder="Comment" id="comment" name="comment" cols="45" rows="5" aria-required="true"></textarea></p>' . "\n";

	return $defaults;
}
add_filter( 'comment_form_defaults', 'fmovie_comment_form' );
