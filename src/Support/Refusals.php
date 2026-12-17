<?php
/**
 * Why a link was refused.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Support;

use SugarCommerce\Embeds\Models\Platform;
use SugarCommerce\MediaLinks\Files;
use SugarCommerce\MediaLinks\Links;

defined( 'ABSPATH' ) || exit;

/**
 * Said so that somebody knows what to paste instead: a channel where a video
 * was wanted, the short link a phone shares, audio where only a video will
 * do, a site there is no player for.
 *
 * @since 1.0.0
 */
final class Refusals {

	/**
	 * Say why.
	 *
	 * @param Platform|null $platform The site the link is to, when it is one known.
	 * @param bool          $plays    Whether it can be played at all.
	 * @param string        $kind     `video` or `audio`, where only one will do.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function why( ?Platform $platform, bool $plays, string $kind ): string {
		if ( null === $platform || ! $platform->embeddable() || ! in_array( $platform, Links::platforms(), true ) ) {
			return self::taken( $kind );
		}

		if ( $plays ) {
			return Links::VIDEO === $kind
				/* translators: %s: the sites that will do, such as "YouTube or Vimeo". */
				? sprintf( __( 'That link is to audio. For a video, use %s.', 'sugarcommerce' ), self::named( $kind ) )
				/* translators: %s: the sites that will do, such as "SoundCloud or Spotify". */
				: sprintf( __( 'That link is to a video. For audio, use %s.', 'sugarcommerce' ), self::named( $kind ) );
		}

		// Its pages don't say which player they have; its embed code does.
		if ( Platform::Bandcamp === $platform ) {
			return __( 'Bandcamp’s page links can’t be played. On Bandcamp, choose Share, then Embed, and paste the code it gives you.', 'sugarcommerce' );
		}

		return sprintf(
			Links::VIDEO === Links::kind( $platform )
				/* translators: %s: a site, such as YouTube. */
				? __( 'That %s link can’t be played. Open the video in your browser and copy the address from there.', 'sugarcommerce' )
				/* translators: %s: a site, such as SoundCloud. */
				: __( 'That %s link can’t be played. Open the track, show or playlist in your browser and copy the address from there.', 'sugarcommerce' ),
			$platform->label()
		);
	}

	/**
	 * The sites that will do, as a sentence.
	 *
	 * @param string $kind `video` or `audio`; empty for both.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function sites( string $kind = '' ): string {
		/* translators: %s: sites, such as "YouTube, Vimeo or Spotify". */
		return sprintf( __( 'Links work from %s.', 'sugarcommerce' ), self::named( $kind ) );
	}

	/**
	 * Everything that will do, the sites and files: also what is said beside
	 * an empty box.
	 *
	 * @param string $kind `video` or `audio`; empty for both.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function taken( string $kind = '' ): string {
		$files = match ( $kind ) {
			Links::VIDEO => __( 'Or paste the address of a file, such as an MP4, to copy it to your library.', 'sugarcommerce' ),
			Links::AUDIO => __( 'Or paste the address of a file, such as an MP3, to copy it to your library.', 'sugarcommerce' ),
			default      => __( 'Or paste the address of a file, such as an MP3 or MP4, to copy it to your library.', 'sugarcommerce' ),
		};

		return self::sites( $kind ) . ( Files::allowed() ? ' ' . $files : '' );
	}

	/**
	 * The sites, as a list in words.
	 *
	 * @param string $kind `video` or `audio`; empty for both.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function named( string $kind ): string {
		$names = array_map( static fn( Platform $platform ): string => $platform->label(), Links::platforms( $kind ) );
		$last  = (string) array_pop( $names );

		return [] === $names
			? $last
			/* translators: 1: sites, separated by commas. 2: the last one. */
			: sprintf( __( '%1$s or %2$s', 'sugarcommerce' ), implode( _x( ', ', 'between sites in a list', 'sugarcommerce' ), $names ), $last );
	}
}
