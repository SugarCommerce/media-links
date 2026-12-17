<?php
/**
 * A link's picture, kept in the library.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Copies a site's picture into the media library, as WordPress keeps an
 * audio file's cover art. A page showing it then asks nothing of the site,
 * so a visitor is not seen there before they press play.
 *
 * Fetched with WordPress's own safe request, which refuses an address inside
 * the network, and kept only if it is a picture.
 *
 * @since 1.0.0
 */
final class Picture {

	/**
	 * The most that is fetched.
	 *
	 * @since 1.0.0
	 */
	private const int LIMIT = 10 * MB_IN_BYTES;

	/**
	 * The kinds of picture kept, and how a file of each ends.
	 *
	 * @since 1.0.0
	 */
	private const array TYPES = [
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
		'image/avif' => 'avif',
		'image/gif'  => 'gif',
	];

	/**
	 * Copy the first of them that can be.
	 *
	 * @param string[] $addresses Where it may be, the best first.
	 * @param string   $title     What it is of.
	 *
	 * @return int Its attachment, or 0.
	 * @since 1.0.0
	 */
	public static function copy( array $addresses, string $title ): int {
		/**
		 * Filter whether a link's picture is copied into the library.
		 *
		 * @param bool     $copy      Whether it is. Default true.
		 * @param string[] $addresses Where it may be.
		 *
		 * @since 1.0.0
		 */
		if ( ! apply_filters( 'sugarcommerce_media_links_copy_picture', true, $addresses ) ) {
			return 0;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		foreach ( $addresses as $address ) {
			$file = self::fetch( $address );

			if ( '' !== $file ) {
				return self::keep( $file, $title );
			}
		}

		return 0;
	}

	/**
	 * Fetch one.
	 *
	 * @param string $address Where it is.
	 *
	 * @return string The temporary file, or '' for what is no picture.
	 * @since 1.0.0
	 */
	private static function fetch( string $address ): string {
		$file   = wp_tempnam( 'media-link' );
		$answer = wp_safe_remote_get(
			$address,
			[
				'timeout'             => 10,
				'stream'              => true,
				'filename'            => $file,
				'limit_response_size' => self::LIMIT,
			]
		);

		if ( 200 === wp_remote_retrieve_response_code( $answer ) && isset( self::TYPES[ (string) wp_get_image_mime( $file ) ] ) ) {
			return $file;
		}

		wp_delete_file( $file );

		return '';
	}

	/**
	 * Keep what was fetched.
	 *
	 * @param string $file  The temporary file.
	 * @param string $title What it is of.
	 *
	 * @return int Its attachment, or 0.
	 * @since 1.0.0
	 */
	private static function keep( string $file, string $title ): int {
		$name = sanitize_title( $title );
		$id   = media_handle_sideload(
			[
				'name'     => ( '' === $name ? 'media-link' : substr( $name, 0, 80 ) ) . '.' . self::TYPES[ (string) wp_get_image_mime( $file ) ],
				'tmp_name' => $file,
			],
			0,
			null,
			[ 'post_title' => wp_slash( $title ) ]
		);

		if ( is_wp_error( $id ) ) {
			wp_delete_file( $file );

			return 0;
		}

		return $id;
	}
}
