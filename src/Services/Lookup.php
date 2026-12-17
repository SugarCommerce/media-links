<?php
/**
 * Asking a site about a link.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Services;

use SugarCommerce\Embeds\Models\Embed;
use SugarCommerce\Embeds\Models\Platform;
use SugarCommerce\MediaLinks\Models\Details;

defined( 'ABSPATH' ) || exit;

/**
 * A link's title and picture, from its site's oEmbed answer.
 *
 * A site is asked at the address WordPress has for it, or the one here for a
 * site WordPress doesn't know, and about an address the embeds package wrote.
 * Nothing is asked of anywhere somebody typed.
 *
 * @since 1.0.0
 */
final class Lookup {

	/**
	 * The picture asked for, in pixels: some sites give one to fit.
	 *
	 * @since 1.0.0
	 */
	private const int WIDTH  = 1280;
	private const int HEIGHT = 720;

	/**
	 * Where to ask the sites WordPress doesn't know.
	 *
	 * Not Bandcamp, which has nowhere, nor Deezer, which turns WordPress away.
	 *
	 * @since 1.0.0
	 */
	private const array ADDRESSES = [
		'loom'           => 'https://www.loom.com/v1/oembed',
		'apple-music'    => 'https://music.apple.com/api/oembed',
		'apple-podcasts' => 'https://podcasts.apple.com/api/oembed',
	];

	/**
	 * Ask.
	 *
	 * @param Embed $embed The player the link makes.
	 *
	 * @return Details Empty where the site has no answer, or can't be asked.
	 * @since 1.0.0
	 */
	public static function details( Embed $embed ): Details {
		$answer  = '' === $embed->url ? false : self::ask( $embed );
		$details = is_object( $answer )
			? new Details( self::title( $answer ), self::pictures( $answer, $embed->platform ) )
			: new Details();

		/**
		 * Filter what is known of a link before it is named and pictured.
		 *
		 * @param Details $details Its title and pictures.
		 * @param Embed   $embed   The player it makes.
		 *
		 * @since 1.0.0
		 */
		$filtered = apply_filters( 'sugarcommerce_media_links_details', $details, $embed );

		return $filtered instanceof Details ? $filtered : $details;
	}

	/**
	 * The site's answer.
	 *
	 * @param Embed $embed The player.
	 *
	 * @return object|false
	 * @since 1.0.0
	 */
	private static function ask( Embed $embed ): object|false {
		$oembed  = _wp_oembed_get_object();
		$args    = [
			'discover' => false,
			'width'    => self::WIDTH,
			'height'   => self::HEIGHT,
		];
		$address = self::ADDRESSES[ $embed->platform->value ] ?? '';

		return '' === $address ? $oembed->get_data( $embed->url, $args ) : $oembed->fetch( $address, $embed->url, $args );
	}

	/**
	 * The title, as plain text.
	 *
	 * @param object $answer The site's answer.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function title( object $answer ): string {
		return is_string( $answer->title ?? null )
			? sanitize_text_field( html_entity_decode( $answer->title, ENT_QUOTES | ENT_HTML5 ) )
			: '';
	}

	/**
	 * The addresses of its picture, the best first.
	 *
	 * YouTube answers with a 4:3 picture that has black bars on it. The one
	 * in the video's own shape is beside it, for most videos.
	 *
	 * @param object   $answer   The site's answer.
	 * @param Platform $platform The site.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private static function pictures( object $answer, Platform $platform ): array {
		$picture = is_string( $answer->thumbnail_url ?? null ) ? $answer->thumbnail_url : '';

		if ( ! str_starts_with( $picture, 'https://' ) ) {
			return [];
		}

		return Platform::YouTube === $platform && str_contains( $picture, '/hqdefault.' )
			? [ str_replace( '/hqdefault.', '/maxresdefault.', $picture ), $picture ]
			: [ $picture ];
	}
}
