<?php
/**
 * "Report an issue" modal, opened by the Report control of the watch page.
 *
 * @package fmovie
 */

$fmovie_release = get_post_meta( get_the_ID(), 'release_date', true );
?>
<div class="modal fade" id="report-video" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 450px">
		<div class="modal-content wprc-content">
			<div class="modal-header">
				<div class="wprc-message title"><?php esc_html_e( 'Report an Issue', 'fmovie' ); ?></div>
				<button type="button" class="close" data-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'fmovie' ); ?>"><span aria-hidden="true">&times;</span></button>
			</div>
			<div class="description text-muted"><?php esc_html_e( "Please let us know what's wrong so we can fix it as soon as possible.", 'fmovie' ); ?></div>
			<div class="alert alert-danger error" hidden>
				<button type="button" class="close" data-hide-error><span>×</span></button>
				<div class="error-text"><?php esc_html_e( 'Report data must not be empty.', 'fmovie' ); ?></div>
			</div>
			<div class="thank-you" hidden>
				<button type="button" class="close" data-dismiss="modal"><span>×</span></button>
				<div class="thank-you-text"><?php esc_html_e( 'Thanks for your report!', 'fmovie' ); ?></div>
			</div>
			<div id="report_modal_body">
				<div class="wprc-form">
					<div class="form-group">
						<h2 class="h5 text-primary name"><?php the_title(); ?><?php echo $fmovie_release ? ' (' . esc_html( $fmovie_release ) . ')' : ''; ?></h2>
						<span class="episode text-muted"><?php fmovie_type_label(); ?></span>
					</div>
					<div class="form-group">
						<label for="input-reason-<?php the_ID(); ?>"><?php esc_html_e( 'Issue:', 'fmovie' ); ?></label>
						<select id="input-reason-<?php the_ID(); ?>" class="custom-select input-reason" required>
							<option selected disabled value=""><?php esc_html_e( "-- What's wrong --", 'fmovie' ); ?></option>
							<?php foreach ( fmovie_report_reasons() as $fmovie_key => $fmovie_label ) : ?>
								<option value="<?php echo esc_attr( $fmovie_key ); ?>"><?php echo esc_html( $fmovie_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="form-group text-center">
						<input type="hidden" class="post-id" value="<?php the_ID(); ?>">
						<button type="button" class="btn btn-primary w-100 mt-3 wprc-submit" disabled><?php esc_html_e( 'Send Report', 'fmovie' ); ?></button>
					</div>
					<div class="loader mt-1">
						<div class="loading" hidden><div></div></div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
