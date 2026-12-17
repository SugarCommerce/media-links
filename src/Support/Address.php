<?php
/**
 * The address in what somebody pasted.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Support;

defined( 'ABSPATH' ) || exit;

/**
 * A person copies what the site gives them: an address, one without its
 * `https://`, or the whole embed code, which is all Bandcamp offers. This
 * finds the address in any of them. It decides nothing: whether the address
 * can be played is for Links::check(), which the embeds package answers.
 *
 * @since 1.0.0
 */
final class Address {

	/**
	 * Read it.
	 *
	 * @param string $pasted What was pasted.
	 *
	 * @return string The address over https, empty for nothing.
	 * @since 1.0.0
	 */
	public static function from( string $pasted ): string {
		$address = trim( self::in_embed_code( $pasted ) ?? $pasted );

		if ( '' === $address ) {
			return '';
		}

		// Every site here answers over https, and only that is framed.
		$address = (string) preg_replace( '~^http://~i', 'https://', $address );

		return 1 === preg_match( '~^[a-z][a-z0-9+.-]*:~i', $address ) ? $address : 'https://' . ltrim( $address, '/' );
	}

	/**
	 * The address an embed code frames.
	 *
	 * @param string $code What was pasted.
	 *
	 * @return string|null Null for what is no embed code.
	 * @since 1.0.0
	 */
	private static function in_embed_code( string $code ): ?string {
		if ( 1 !== preg_match( '~<iframe\b[^>]*?\ssrc\s*=\s*(["\'])(.*?)\1~is', $code, $match ) ) {
			return null;
		}

		return html_entity_decode( $match[2], ENT_QUOTES | ENT_HTML5 );
	}
}
