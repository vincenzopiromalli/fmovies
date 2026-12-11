<?php
/**
 * Login modal: sign in, sign up and lost password forms.
 *
 * Opened by the header button (template-parts/header/site-login.php). The
 * sign in form is the one shown first; assets/js/login.js switches between
 * them. The sign up form exists only while registration is open.
 *
 * @package fmovie
 */

$fmovie_signup = fmovie_signup_enabled();
?>
<div class="modal fade" id="login_modal" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered cts-wrapper">
		<div class="modal-content">
			<div class="modal-body">
				<div class="loginajax">
					<form id="lostpasswordform" method="post" hidden>
						<button type="button" class="close" data-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'fmovie' ); ?>"><span>&times;</span></button>
						<h4><?php esc_html_e( 'Forgot password', 'fmovie' ); ?></h4>
						<p class="text-gray2"><?php esc_html_e( 'We will send an email to your box, just follow that link to set your new password.', 'fmovie' ); ?></p>
						<div class="form-group">
							<div id="passstatus"></div>
							<div>
								<label><?php esc_html_e( 'Account', 'fmovie' ); ?></label>
								<input type="text" name="email" placeholder="<?php esc_attr_e( 'Your email', 'fmovie' ); ?>" class="form-control required email" autocomplete="username" />
							</div>
						</div>
						<div class="form-group">
							<div>
								<input type="submit" name="submit" class="btn btn-primary btn-lg w-100 submit mt-2" value="<?php esc_attr_e( 'Reset Password', 'fmovie' ); ?>"/>
							</div>
						</div>
						<a class="text-primary float-left mb-2 ajaxback" href="#"><?php esc_html_e( 'Back to sign in', 'fmovie' ); ?> <i class="bi bi-arrow-right"></i></a>
					</form>
					<?php if ( $fmovie_signup ) : ?>
					<form id="signupform" method="post" hidden>
						<button type="button" class="close" data-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'fmovie' ); ?>"><span>&times;</span></button>
						<h4><?php esc_html_e( 'Account Sign Up', 'fmovie' ); ?></h4>
						<div class="form-group">
							<div id="signupstatus"></div>
							<div>
								<label><?php esc_html_e( 'Username*', 'fmovie' ); ?></label>
								<input type="text" name="username" placeholder="<?php esc_attr_e( 'Username', 'fmovie' ); ?>" class="username form-control required alphanumeric" autocomplete="username" required>
							</div>
						</div>
						<div class="form-group">
							<div>
								<label><?php esc_html_e( 'Email*', 'fmovie' ); ?></label>
								<input type="text" name="email" placeholder="<?php esc_attr_e( 'Email', 'fmovie' ); ?>" class="form-control required email" autocomplete="email" required>
							</div>
						</div>
						<div class="form-group">
							<div>
								<label><?php esc_html_e( 'Password*', 'fmovie' ); ?></label>
								<input type="password" name="password" placeholder="<?php esc_attr_e( 'Password', 'fmovie' ); ?>" id="password" class="password form-control required" autocomplete="new-password" required>
							</div>
						</div>
						<div class="form-group">
							<div>
								<label><?php esc_html_e( 'Repeat password*', 'fmovie' ); ?></label>
								<input type="password" name="password2" placeholder="<?php esc_attr_e( 'Repeat password', 'fmovie' ); ?>" id="password2" class="form-control required" autocomplete="new-password" required>
							</div>
						</div>
						<div class="form-group">
							<div>
								<input type="submit" name="submit" class="btn btn-primary btn-lg w-100 submit mt-2" value="<?php esc_attr_e( 'Sign up', 'fmovie' ); ?>"/>
							</div>
						</div>
						<span><?php esc_html_e( 'Already have account?', 'fmovie' ); ?> <a class="text-primary cts-switcher ajaxsignin" href="#"><?php esc_html_e( 'Sign In', 'fmovie' ); ?></a></span>
					</form>
					<?php endif; ?>
					<form id="loginform" method="post">
						<button type="button" class="close" data-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'fmovie' ); ?>"><span>&times;</span></button>
						<h4><?php esc_html_e( 'Welcome back!', 'fmovie' ); ?></h4>
						<div class="form-group">
							<div class="loginstatus"></div>
							<div>
								<label><?php esc_html_e( 'Account', 'fmovie' ); ?></label>
								<input type="text" name="username" id="username" placeholder="<?php esc_attr_e( 'Username or email', 'fmovie' ); ?>" class="form-control" autocomplete="username" required>
							</div>
						</div>
						<div class="form-group">
							<div>
								<label><?php esc_html_e( 'Password', 'fmovie' ); ?></label>
								<input type="password" name="password" id="password3" placeholder="<?php esc_attr_e( 'Your password', 'fmovie' ); ?>" class="form-control" autocomplete="current-password" required>
							</div>
						</div>
						<div class="form-group">
							<div>
								<input class="btn btn-primary btn-lg w-100 submit mt-2" type="submit" value="<?php esc_attr_e( 'Sign in', 'fmovie' ); ?>" name="submit">
							</div>
						</div>
						<div>
							<a class="text-primary float-left mb-2 pb-1 ajaxlostpassword" href="#"><?php esc_html_e( 'Forgot your password', 'fmovie' ); ?> <i class="bi bi-arrow-right"></i></a>
							<?php if ( $fmovie_signup ) : ?>
							<a class="text-primary float-left mb-2 ajaxsignup" href="#"><?php esc_html_e( 'Sign up for a new account', 'fmovie' ); ?> <i class="bi bi-arrow-right"></i></a>
							<?php endif; ?>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
