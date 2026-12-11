<?php
/**
 * A title in the small lists (sidebar, related, top).
 *
 * @package fmovie
 */

$fmovie_number = (int) ( $args['number'] ?? 0 );
?>
<a class="item" href="<?php the_permalink(); ?>" rel="bookmark">
	<?php if ( $fmovie_number ) : ?>
		<span class="num"><?php echo esc_html( $fmovie_number ); ?></span>
	<?php endif; ?>
	<?php if ( $args['poster'] ?? true ) : ?>
		<div class="poster">
			<div><?php fmovie_poster( 'thumb' ); ?></div>
		</div>
	<?php endif; ?>
	<div class="info">
		<div><?php fmovie_card_facts(); ?></div>
		<div class="name"><?php the_title(); ?></div>
	</div>
</a>
