<?php
/**
 * Header button: Login (opens the modal) or Logout.
 *
 * @package fmovie
 */

if ( ! fmovie_login_enabled() ) {
	return;
}
?>
<div id="user">
	<?php if ( is_user_logged_in() ) : ?>
		<a class="signin" href="<?php echo esc_url( fmovie_logout_url() ); ?>">
			<span><?php esc_html_e( 'Logout', 'fmovie' ); ?></span>
			<i class="bi bi-arrow-left"></i>
		</a>
	<?php else : ?>
		<a class="signin" data-toggle="modal" data-target="#login_modal">
			<span><?php esc_html_e( 'Login', 'fmovie' ); ?></span>
			<i class="bi bi-arrow-right"></i>
		</a>
	<?php endif; ?>
</div>
