<?php
/**
 * A link among the media library's files.
 *
 * @package     SugarCommerce\MediaLinks\Screens
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Screens;

use SugarCommerce\MediaLinks\Links;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Links in the library's lists: what the media window knows of one -- its
 * player, and the site it is on -- and "Links" among the kinds of media the
 * library can be narrowed to. Audio and Video find them too, by their type.
 *
 * Any script with a media window has it as `attachment.mediaLink`:
 * `{ site, platform, url, player }`.
 *
 * @since 1.0.0
 */
final class Library {

	/**
	 * Hook in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_filter( 'wp_prepare_attachment_for_js', [ self::class, 'prepare' ], 10, 2 );
		add_filter( 'post_mime_types', [ self::class, 'add_filter_choice' ] );
	}

	/**
	 * Add "Links" to the kinds of media.
	 *
	 * Last, as WordPress's list marks every kind that has some of what is
	 * asked for, Audio and Video here too, and a browser shows the last.
	 *
	 * @param mixed $kinds The kinds, by their types.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public static function add_filter_choice( $kinds ) {
		if ( ! is_array( $kinds ) ) {
			return $kinds;
		}

		return $kinds + [
			implode( ',', Links::types() ) => [
				__( 'Links', 'sugarcommerce' ),
				__( 'Manage links', 'sugarcommerce' ),
				/* translators: %s: Number of links. */
				_n_noop( 'Link <span class="count">(%s)</span>', 'Links <span class="count">(%s)</span>', 'sugarcommerce' ),
			],
		];
	}

	/**
	 * Add what is known of a link, once, however many copies of this package
	 * are asked.
	 *
	 * @param mixed $response   The attachment, as the window has it.
	 * @param mixed $attachment The attachment.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public static function prepare( $response, $attachment ) {
		$link = $attachment instanceof WP_Post && is_array( $response ) && ! isset( $response['mediaLink'] ) ? Links::get( (int) $attachment->ID ) : null;

		if ( null === $link ) {
			return $response;
		}

		// A tile is captioned with its file's name, which a link has none of.
		$response['filename']  = $attachment->post_title;
		$response['mediaLink'] = [
			'site'     => $link->site(),
			'platform' => $link->embed->platform->value,
			'url'      => $link->url,
			'player'   => $link->player(),
		];

		return self::pictures( $link->id ) + $response;
	}

	/**
	 * A link's picture, under the names a video's or an audio file's has:
	 * WordPress gives one only to an attachment with a file's details.
	 *
	 * @param int $id The attachment.
	 *
	 * @return array<string, array{src: string, width: int, height: int}>
	 * @since 1.0.0
	 */
	private static function pictures( int $id ): array {
		$picture = (int) get_post_thumbnail_id( $id );
		$sizes   = [];

		foreach ( $picture > 0 ? [
			'image' => 'full',
			'thumb' => 'thumbnail',
		] : [] as $name => $size ) {
			$copy = wp_get_attachment_image_src( $picture, $size );

			if ( is_array( $copy ) ) {
				$sizes[ $name ] = [
					'src'    => esc_url_raw( $copy[0] ),
					'width'  => (int) $copy[1],
					'height' => (int) $copy[2],
				];
			}
		}

		return $sizes;
	}
}
