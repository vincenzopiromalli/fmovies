<?php
/**
 * Title page: the servers under the player. For a series the page script
 * swaps them with the links entered by hand for the chosen episode.
 *
 * @package fmovie
 */

?>
<?php $fmovie_servers = fmovie_watch_servers( get_the_ID() ); ?>
<section id="servers">
	<?php if ( $fmovie_servers ) : ?>
		<p class="sv-desc"><?php echo wp_kses_post( __( 'If current server doesn\'t work please try other servers below.', 'fmovie' ) ); ?></p>
	<?php endif; ?>
	<ul class="servers">
		<?php foreach ( $fmovie_servers as $fmovie_index => $fmovie_server ) : ?>
			<li class="server<?php echo 0 === $fmovie_index ? ' active' : ''; ?>" data-url="<?php echo esc_attr( $fmovie_server['url'] ); ?>">
				<span><?php echo esc_html( $fmovie_server['label'] ); ?></span> <i class="bi bi-hdd-stack"></i>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
