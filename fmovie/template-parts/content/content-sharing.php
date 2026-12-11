<?php
/**
 * Share buttons: plain links to each network, no outside script.
 *
 * @package fmovie
 */

$fmovie_url   = rawurlencode( is_singular() ? (string) get_permalink() : home_url( '/' ) );
$fmovie_title = rawurlencode( wp_strip_all_tags( is_singular() ? get_the_title() : get_bloginfo( 'name' ) ) );

$fmovie_networks = array(
	'facebook'  => array( 'Facebook', 'facebook', "https://www.facebook.com/sharer/sharer.php?u={$fmovie_url}" ),
	'whatsapp'  => array( 'WhatsApp', 'whatsapp', "https://wa.me/?text={$fmovie_title}%20{$fmovie_url}" ),
	'x'         => array( 'X', 'twitter-x', "https://x.com/intent/post?url={$fmovie_url}&text={$fmovie_title}" ),
	'reddit'    => array( 'Reddit', 'reddit', "https://www.reddit.com/submit?url={$fmovie_url}&title={$fmovie_title}" ),
	'telegram'  => array( 'Telegram', 'telegram', "https://t.me/share/url?url={$fmovie_url}&text={$fmovie_title}" ),
	'pinterest' => array( 'Pinterest', 'pinterest', "https://www.pinterest.com/pin/create/button/?url={$fmovie_url}&description={$fmovie_title}" ),
	'email'     => array( __( 'Email', 'fmovie' ), 'envelope-fill', "mailto:?subject={$fmovie_title}&body={$fmovie_url}" ),
);
?>
<div class="share-buttons">
	<?php foreach ( $fmovie_networks as $fmovie_key => $fmovie_network ) : ?>
		<?php /* translators: %s: name of a social network. */ ?>
		<a class="share-<?php echo esc_attr( $fmovie_key ); ?>" href="<?php echo esc_url( $fmovie_network[2], array( 'https', 'mailto' ) ); ?>"<?php echo 'email' === $fmovie_key ? '' : ' target="_blank" rel="noopener nofollow"'; ?> aria-label="<?php echo esc_attr( sprintf( __( 'Share on %s', 'fmovie' ), $fmovie_network[0] ) ); ?>" title="<?php echo esc_attr( $fmovie_network[0] ); ?>"><i class="bi bi-<?php echo esc_attr( $fmovie_network[1] ); ?>"></i></a>
	<?php endforeach; ?>
</div>
