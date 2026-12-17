<?php
/**
 * Files on other sites, copied into the media library.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks;

use SugarCommerce\MediaLinks\Services\Kept;
use SugarCommerce\Network\Remote\Download;
use SugarCommerce\Network\Remote\SafeUrl;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * The address of a file, such as `https://example.com/track.mp3`, is not
 * kept as a link: it would stop playing when the other site moved it. The
 * file is copied here as it is added, and is an upload like any other.
 *
 *     $id = Files::add( 'https://example.com/track.mp3' ); // An attachment, or a WP_Error that says why.
 *
 * Any audio or video type the site lets people upload is taken, up to the
 * size it lets them upload. Only a public address is asked, or the site's own
 * (sugarcommerce/network's SafeUrl), and what comes back is held to
 * WordPress's check of what its bytes are.
 *
 * @since 1.0.0
 */
final class Files {

	/**
	 * The meta that says where a copied file came from.
	 *
	 * @since 1.0.0
	 */
	public const string SOURCE = '_media_link_copied_from';

	/**
	 * How long a file may take to arrive, in seconds: WordPress's own for a
	 * download.
	 *
	 * @since 1.0.0
	 */
	private const int TIMEOUT = 300;

	/**
	 * Whether files are copied at all.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function allowed(): bool {
		/**
		 * Filter whether the address of a file is taken, and the file copied
		 * into the library.
		 *
		 * @param bool $copy Default true.
		 *
		 * @since 1.0.0
		 */
		return (bool) apply_filters( 'sugarcommerce_media_links_copy_files', true );
	}

	/**
	 * The address, when what was pasted is one of an audio or video file.
	 *
	 * Asks nobody: how the address ends says.
	 *
	 * @param string $pasted What was pasted.
	 *
	 * @return string Empty for anything else, such as a page or a link.
	 * @since 1.0.0
	 */
	public static function address( string $pasted ): string {
		$address = str_replace( ' ', '%20', trim( $pasted ) );

		if ( '' === $address || ! self::allowed() ) {
			return '';
		}

		if ( 1 !== preg_match( '~^[a-z][a-z0-9+.-]*:~i', $address ) ) {
			$address = 'https://' . ltrim( $address, '/' );
		}

		return 1 === preg_match( '~^https?://[^/]~i', $address ) && '' !== self::kind( self::named( $address ) )
			? strtok( $address, '#' )
			: '';
	}

	/**
	 * Copy a file into the library, or find the copy already there.
	 *
	 * @param string               $pasted Its address.
	 * @param array<string, mixed> $args   {
	 *     @type string $kind    `video` or `audio`, where only one will do.
	 *     @type string $title   Its title. Default what the file says, or its name.
	 *     @type string $caption Its caption.
	 * }
	 *
	 * @return int|WP_Error Its attachment.
	 * @since 1.0.0
	 */
	public static function add( string $pasted, array $args = [] ): int|WP_Error {
		$address = self::address( $pasted );
		$wanted  = (string) ( $args['kind'] ?? '' );

		if ( '' === $address ) {
			return self::refused( __( 'That isn’t the address of an audio or video file this site takes.', 'sugarcommerce' ) );
		}

		if ( '' !== $wanted && self::kind( self::named( $address ) ) !== $wanted ) {
			return self::refused(
				Links::VIDEO === $wanted
					? __( 'That is an audio file. Use a video file, such as an MP4.', 'sugarcommerce' )
					: __( 'That is a video file. Use an audio file, such as an MP3.', 'sugarcommerce' )
			);
		}

		$there = self::find( $address );

		if ( $there > 0 ) {
			return $there;
		}

		$limit   = self::limit();
		$fetched = ( new Download( new SafeUrl( own_host: true ), $limit, self::TIMEOUT ) )->fetch( $address );

		if ( is_wp_error( $fetched ) ) {
			return self::refused(
				match ( $fetched->get_error_code() ) {
					'download_status', 'download_empty' => __( 'There is no file at that address. Open it in your browser to check.', 'sugarcommerce' ),
					/* translators: %s: a size, such as 64 MB. */
					'download_too_large' => sprintf( __( 'That file is larger than %s, the most your site takes.', 'sugarcommerce' ), size_format( $limit ) ),
					default => $fetched->get_error_message(),
				}
			);
		}

		$id = self::keep( $fetched, $address, $args );

		// Gone already where it was kept.
		if ( is_file( $fetched['path'] ) ) {
			wp_delete_file( $fetched['path'] );
		}

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		/**
		 * Fires once a file is copied into the library.
		 *
		 * @param int    $id      Its attachment.
		 * @param string $address Where it came from.
		 *
		 * @since 1.0.0
		 */
		do_action( 'sugarcommerce_media_links_copied', $id, $address );

		return $id;
	}

	/**
	 * The file in the library from an address: one copied from there, or the
	 * site's own.
	 *
	 * @param string $pasted Its address.
	 *
	 * @return int Its attachment, or 0.
	 * @since 1.0.0
	 */
	public static function find( string $pasted ): int {
		$address = self::address( $pasted );

		if ( '' === $address ) {
			return 0;
		}

		$there = Kept::by( self::SOURCE, [ $address ] )[ $address ] ?? 0;

		return 0 === $there && wp_parse_url( $address, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST )
			? attachment_url_to_postid( $address )
			: $there;
	}

	/**
	 * Keep what was fetched, as WordPress keeps an upload.
	 *
	 * @param array{path: string, name: string, type: string, size: int} $fetched The file.
	 * @param string                                                     $address Where it came from.
	 * @param array<string, mixed>                                       $args    As add() has them.
	 *
	 * @return int|WP_Error Its attachment.
	 * @since 1.0.0
	 */
	private static function keep( array $fetched, string $address, array $args ): int|WP_Error {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$name = '' === self::kind( $fetched['name'] ) ? self::named( $address ) : $fetched['name'];
		$type = (string) wp_check_filetype_and_ext( $fetched['path'], $name )['type'];
		$kind = strtok( $type, '/' );

		// A page that says the file is gone often says it as if all is well.
		if ( ! in_array( $kind, [ Links::VIDEO, Links::AUDIO ], true ) ) {
			return self::refused(
				str_starts_with( $fetched['type'], 'text/' )
					? __( 'That address gives a web page, not a file. Check that it downloads the file when you open it.', 'sugarcommerce' )
					: __( 'What is at that address isn’t the audio or video its name says.', 'sugarcommerce' )
			);
		}

		$title = sanitize_text_field( (string) ( $args['title'] ?? '' ) );

		// As WordPress names an upload: what its tags say, or its name.
		if ( '' === $title && Links::AUDIO === $kind ) {
			$title = sanitize_text_field( (string) ( ( (array) wp_read_audio_metadata( $fetched['path'] ) )['title'] ?? '' ) );
		}

		if ( '' === $title ) {
			$title = sanitize_text_field( pathinfo( $name, PATHINFO_FILENAME ) );
		}

		$id = media_handle_sideload(
			[
				'name'     => $name,
				'tmp_name' => $fetched['path'],
			],
			0,
			null,
			wp_slash(
				array_filter(
					[
						'post_title'   => $title,
						'post_excerpt' => sanitize_textarea_field( (string) ( $args['caption'] ?? '' ) ),
						'meta_input'   => [ self::SOURCE => $address ],
					]
				)
			)
		);

		return is_wp_error( $id ) ? self::refused( $id->get_error_message() ) : $id;
	}

	/**
	 * What a file is, by its name.
	 *
	 * @param string $name Its name.
	 *
	 * @return string `video` or `audio`; empty for what is neither, or is of
	 *                a type nobody may upload here.
	 * @since 1.0.0
	 */
	private static function kind( string $name ): string {
		$kind = strtok( (string) wp_check_filetype( $name )['type'], '/' );

		return in_array( $kind, [ Links::VIDEO, Links::AUDIO ], true ) ? $kind : '';
	}

	/**
	 * A file's name, from its address.
	 *
	 * @param string $address Its address.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function named( string $address ): string {
		return Download::name( $address );
	}

	/**
	 * The most a file may be, in bytes: what may be uploaded.
	 *
	 * @return int
	 * @since 1.0.0
	 */
	private static function limit(): int {
		/**
		 * Filter the most a copied file may be.
		 *
		 * @param int $bytes Default the site's upload limit.
		 *
		 * @since 1.0.0
		 */
		return max( 1, (int) apply_filters( 'sugarcommerce_media_links_max_bytes', wp_max_upload_size() ) );
	}

	/**
	 * Why a file is not copied.
	 *
	 * @param string $message In words.
	 *
	 * @return WP_Error
	 * @since 1.0.0
	 */
	private static function refused( string $message ): WP_Error {
		return new WP_Error( 'sugarcommerce_media_links_refused', $message, [ 'status' => 422 ] );
	}
}
