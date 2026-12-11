<?php
/**
 * Tidy page source: re-indents the finished page and drops HTML comments.
 * It only changes the form of whitespace that is already there, so the page
 * draws the same.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

const FMOVIE_MARKUP_INDENT = '  ';

const FMOVIE_MARKUP_WIDTH = 120;

const FMOVIE_MARKUP_SPACE = '[ \t\n\r\f]';

const FMOVIE_MARKUP_NOT_SPACE = '[^ \t\n\r\f';

const FMOVIE_MARKUP_VOID_TAGS = array(
	'area',
	'base',
	'br',
	'col',
	'embed',
	'hr',
	'img',
	'input',
	'link',
	'meta',
	'param',
	'source',
	'track',
	'wbr',
);

const FMOVIE_MARKUP_INLINE_TAGS = array(
	'a',
	'abbr',
	'b',
	'bdi',
	'bdo',
	'br',
	'cite',
	'code',
	'data',
	'del',
	'dfn',
	'em',
	'i',
	'img',
	'ins',
	'kbd',
	'mark',
	'q',
	's',
	'samp',
	'small',
	'span',
	'strong',
	'sub',
	'sup',
	'time',
	'u',
	'var',
	'wbr',
);

const FMOVIE_MARKUP_UNSEEN_TAGS = array( 'template', 'script', 'style', 'link', 'meta', 'base', 'title' );

const FMOVIE_MARKUP_QUOTED = '(?:[^>"\']|"[^"]*"|\'[^\']*\')*';

const FMOVIE_MARKUP_MARKUP_TOKEN = '~<!--.*?-->'
	. '|<(script|style|pre|textarea)\b' . FMOVIE_MARKUP_QUOTED . '>.*?</\1' . FMOVIE_MARKUP_SPACE . '*>'
	. '|<!' . FMOVIE_MARKUP_QUOTED . '>'
	. '|</?[a-zA-Z]' . FMOVIE_MARKUP_NOT_SPACE . '/>]*' . FMOVIE_MARKUP_QUOTED . '>~is';

const FMOVIE_MARKUP_ATTRIBUTE = FMOVIE_MARKUP_NOT_SPACE . '"\'=/>]+(?:' . FMOVIE_MARKUP_SPACE . '*=' . FMOVIE_MARKUP_SPACE . '*(?:"[^"]*"|\'[^\']*\'|' . FMOVIE_MARKUP_NOT_SPACE . '"\'>]+))?';

add_action(
	'template_redirect',
	function (): void {
		if ( ! is_admin() && ! wp_doing_ajax() && ! is_feed() && ! is_robots() && ! is_trackback() ) {
			ob_start( 'fmovie_tidy_markup' );
		}
	},
	0
);

function fmovie_tidy_markup( string $html ): string {
	if ( ! preg_match( '~^' . FMOVIE_MARKUP_SPACE . '*<!doctype html~i', $html ) ) {
		return $html;
	}
	if ( ! preg_match_all( FMOVIE_MARKUP_MARKUP_TOKEN, $html, $found, PREG_OFFSET_CAPTURE ) ) {
		return $html;
	}
	$out          = '';
	$depth        = 0;
	$gap          = '';
	$at           = 0;
	$in_head      = false;
	$after_inline = false;
	$after_name   = '';
	$boxes        = fmovie_tidy_boxes( array_column( $found[0], 0 ) );
	foreach ( $found[0] as $index => [$token, $offset] ) {
		$text = $gap . substr( $html, $at, $offset - $at );
		$at   = $offset + strlen( $token );
		$gap  = '';
		if ( str_starts_with( $token, '<!--' ) ) {
			$gap = $text;
			continue;
		}
		$closing = str_starts_with( $token, '</' );
		$raw     = str_starts_with( $token, '<!' ) || preg_match( '~^<(script|style|pre|textarea)\b~i', $token );
		preg_match( '~^</?([a-zA-Z]' . FMOVIE_MARKUP_NOT_SPACE . '/>]*)~', $token, $name );
		$name   = strtolower( $name[1] ?? '' );
		$inline = in_array( $name, FMOVIE_MARKUP_INLINE_TAGS, true ) && ! isset( $boxes[ $index ] );
		$shown  = $raw ? strtok( $token, "\n" ) : fmovie_tidy_tag( $token );
		if ( '' !== $out ) {
			$flow   = array( $after_inline, $inline, strlen( $shown ) );
			$unseen = in_array( $name, FMOVIE_MARKUP_UNSEEN_TAGS, true ) || in_array( $after_name, FMOVIE_MARKUP_UNSEEN_TAGS, true );
			if ( '' === $text && $unseen && ! $inline && ! $after_inline ) {
				$text = "\n";
			}
			if ( $in_head ) {
				$text = trim( $text ) === '' ? "\n" : $text;
				$flow = array( false, false, 0 );
			}
			$out .= fmovie_tidy_text( $text, $depth, $closing, fmovie_column( $out ), $flow, ! $in_head );
		}
		$after_inline = $inline;
		$after_name   = $name;
		if ( $closing ) {
			$depth   = max( 0, $depth - 1 );
			$in_head = $in_head && 'head' !== $name;
			$out    .= $shown;
			continue;
		}
		if ( $raw ) {
			$out .= fmovie_tidy_block( $token, $depth );
			continue;
		}
		$out    .= $shown;
		$in_head = $in_head || 'head' === $name;
		if ( ! in_array( $name, FMOVIE_MARKUP_VOID_TAGS, true ) && ! str_ends_with( $token, '/>' ) ) {
			++$depth;
		}
	}
	return rtrim( $out . fmovie_tidy_text( $gap . substr( $html, $at ), 0, false, 0, array( false, false, 0 ) ) ) . "\n";
}

/**
 * Inline tags that hold a block, such as a link around a whole card: their
 * opening and closing tags get a line of their own, like a block.
 *
 * @param string[] $tokens Every tag and comment of the page, in order.
 * @return array<int, true> Keyed by the position of those tags.
 */
function fmovie_tidy_boxes( array $tokens ): array {
	$boxes = array();
	$open  = array();
	foreach ( $tokens as $index => $token ) {
		if ( str_starts_with( $token, '<!' ) || ! preg_match( '~^<(/?)([a-zA-Z]' . FMOVIE_MARKUP_NOT_SPACE . '/>]*)~', $token, $parts ) ) {
			continue;
		}
		$name   = strtolower( $parts[2] );
		$inline = in_array( $name, FMOVIE_MARKUP_INLINE_TAGS, true );
		if ( '/' === $parts[1] ) {
			$at = count( $open ) - 1;
			while ( $at >= 0 && $open[ $at ]['name'] !== $name ) {
				--$at;
			}
			if ( $at < 0 ) {
				continue;
			}
			$tag  = $open[ $at ];
			$open = array_slice( $open, 0, $at );
			if ( $tag['box'] ) {
				$boxes[ $tag['index'] ] = true;
				$boxes[ $index ]        = true;
			}
			continue;
		}
		if ( ! $inline ) {
			for ( $i = count( $open ) - 1; $i >= 0 && $open[ $i ]['inline']; $i-- ) {
				$open[ $i ]['box'] = true;
			}
		}
		$single = in_array( $name, FMOVIE_MARKUP_VOID_TAGS, true ) || str_ends_with( $token, '/>' ) || preg_match( '~^<(script|style|pre|textarea)\b~i', $token );
		if ( ! $single ) {
			$open[] = array(
				'name'   => $name,
				'index'  => $index,
				'inline' => $inline,
				'box'    => false,
			);
		}
	}
	return $boxes;
}

function fmovie_column( string $out ): int {
	$line = strrpos( $out, "\n" );
	return strlen( $out ) - ( false === $line ? 0 : $line + 1 );
}

function fmovie_tidy_text( string $text, int $depth, bool $closing, int $column, array $flow, bool $wrap = true ): string {
	if ( '' === $text ) {
		return '';
	}
	[$after_inline, $before_inline, $next_length] = $flow;
	$break                                        = "\n" . str_repeat( FMOVIE_MARKUP_INDENT, $depth );
	$last = "\n" . str_repeat( FMOVIE_MARKUP_INDENT, $closing ? max( 0, $depth - 1 ) : $depth );
	$fits = fn( int $at, int $length ) => ! $wrap || $at + 1 + $length <= FMOVIE_MARKUP_WIDTH || $at <= strlen( $break );
	if ( trim( $text ) === '' ) {
		return $after_inline && $before_inline && $fits( $column, $next_length ) ? ' ' : $last;
	}
	$pieces = preg_split( '~(' . FMOVIE_MARKUP_SPACE . '+)~', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	$count  = count( $pieces );
	$out    = '';
	foreach ( $pieces as $i => $piece ) {
		if ( 0 === $i % 2 ) {
			$out    .= $piece;
			$column += strlen( $piece );
			continue;
		}
		$first = 1 === $i && '' === $pieces[0];
		$end   = $i === $count - 2 && '' === $pieces[ $i + 1 ];
		if ( $first && ! $after_inline ) {
			$space = $break;
		} elseif ( $end ) {
			$space = $before_inline && $fits( $column, $next_length ) ? ' ' : $last;
		} else {
			$space = $fits( $column, strlen( $pieces[ $i + 1 ] ) ) ? ' ' : $break;
		}
		$out   .= $space;
		$column = ' ' === $space ? $column + 1 : strlen( $space ) - 1;
	}
	return $out;
}

function fmovie_tidy_tag( string $tag ): string {
	if ( ! preg_match( '~^(</?' . FMOVIE_MARKUP_NOT_SPACE . '/>]+)(.*?)(/?>)$~s', $tag, $parts ) ) {
		return $tag;
	}
	preg_match_all( '~' . FMOVIE_MARKUP_ATTRIBUTE . '~', $parts[2], $attributes );
	$strip = fn( $text ) => preg_replace( '~' . FMOVIE_MARKUP_SPACE . '+~', '', $text );
	if ( $strip( implode( '', $attributes[0] ) ) !== $strip( $parts[2] ) ) {
		return $tag;
	}
	$items = array_map( fn( $item ) => preg_replace( '~' . FMOVIE_MARKUP_SPACE . '*=' . FMOVIE_MARKUP_SPACE . '*~', '=', $item, 1 ), $attributes[0] );
	return $parts[1] . ( $items ? ' ' . implode( ' ', $items ) : '' ) . $parts[3];
}

function fmovie_tidy_block( string $block, int $depth ): string {
	if ( ! preg_match( '~^(<(script|style|pre|textarea)\b' . FMOVIE_MARKUP_QUOTED . '>)(.*)</\2' . FMOVIE_MARKUP_SPACE . '*>$~is', $block, $parts ) ) {
		return $block;
	}
	$open  = fmovie_tidy_tag( $parts[1] );
	$close = '</' . $parts[2] . '>';
	$body  = $parts[3];
	$edge  = "\n" . str_repeat( FMOVIE_MARKUP_INDENT, $depth );
	$inner = $edge . FMOVIE_MARKUP_INDENT;
	if ( preg_match( '~^<script\b[^>]*\btype=["\'](?:application/(?:ld\+)?json|importmap|speculationrules)["\']~i', $open ) ) {
		$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
		$data  = preg_match( '~\d{16,}~', $body ) ? null : json_decode( $body );
		$text  = null === $data ? false : wp_json_encode( $data, $flags );
		if ( false !== $text ) {
			$text = preg_replace_callback(
				'~^( +)~m',
				fn( $lead ) => str_repeat( FMOVIE_MARKUP_INDENT, intdiv( strlen( $lead[1] ), 4 ) ),
				$text
			);
			return $open . $inner . str_replace( "\n", $inner, $text ) . $edge . $close;
		}
		return $open . $body . $close;
	}
	$code   = in_array( strtolower( $parts[2] ), array( 'script', 'style' ), true );
	$unsafe = str_contains( $body, '`' ) || preg_match( '~\\\\\r?\n~', $body );
	if ( ! $code || trim( $body ) === '' || $unsafe ) {
		return $open . $body . $close;
	}
	$body    = preg_replace( '~^[ \t]*(?:/\*# sourceURL=\S+ \*/|//# sourceURL=\S+)[ \t]*\r?\n?~m', '', $body );
	$lines   = array_map( 'rtrim', explode( "\n", preg_replace( '~^(?:[ \t]*\r?\n)+~', '', rtrim( $body ) ) ) );
	$lines   = array_map(
		fn( $line ) => preg_replace_callback( '~^[ \t]+~', fn( $lead ) => str_replace( "\t", FMOVIE_MARKUP_INDENT, $lead[0] ), $line ),
		$lines
	);
	$indents = array_map(
		fn( $line ) => strlen( $line ) - strlen( ltrim( $line, ' ' ) ),
		array_filter( $lines, fn( $line ) => '' !== $line )
	);
	$cut     = $indents ? min( $indents ) : 0;
	$lines   = array_map( fn( $line ) => '' === $line ? "\n" : $inner . substr( $line, $cut ), $lines );
	return $open . implode( '', $lines ) . $edge . $close;
}
