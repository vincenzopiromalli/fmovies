<?php
/**
 * Site footer and page end.
 *
 * @package fmovie
 */

if ( ! is_front_page() ) {
	get_template_part( 'template-parts/footer/site-footer' );
}
?>
		</main>
	</div>
	<?php wp_footer(); ?>
</body>
</html>
