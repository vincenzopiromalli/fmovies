<?php
/**
 * Movie / TVSeries piece of the Yoast SEO schema graph. Loaded only when
 * Yoast SEO is active (see fmovie_yoast_schema_pieces()).
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

use Yoast\WP\SEO\Generators\Schema\Abstract_Schema_Piece;

/**
 * The title shown on the page, linked to the Yoast SEO web page.
 */
class FMovie_Schema_Title extends Abstract_Schema_Piece {

	/**
	 * @param mixed $context Yoast SEO page context; Yoast sets it again later.
	 */
	public function __construct( $context = null ) {
		if ( $context ) {
			$this->context = $context;
		}
	}

	/**
	 * Only on a title page.
	 */
	public function is_needed(): bool {
		return is_singular( 'post' );
	}

	/**
	 * @return array
	 */
	public function generate() {
		$data = fmovie_title_schema( (int) $this->context->id, (string) $this->context->canonical );

		$data['mainEntityOfPage'] = array( '@id' => $this->context->main_schema_id );

		return $data;
	}
}
