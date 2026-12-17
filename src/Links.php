<?php
/**
 * Links in the media library.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks;

use SugarCommerce\Embeds\Embeds;
use SugarCommerce\Embeds\Models\Embed;
use SugarCommerce\Embeds\Models\Platform;
use SugarCommerce\MediaLinks\Models\Link;
use SugarCommerce\MediaLinks\Services\Lookup;
use SugarCommerce\MediaLinks\Services\Picture;
use SugarCommerce\MediaLinks\Support\Address;
use SugarCommerce\MediaLinks\Support\Refusals;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * A link is an attachment like any other, with an address where a file would
 * be: `video/youtube`, `audio/spotify`. So the library lists it, searches it
 * and filters it with the rest, and its title, caption, description and
 * picture are kept and changed where a file's are.
 *
 * WordPress answers wp_get_attachment_url() with an attachment's guid when it
 * has no file, so that is the link's address with nothing hooked, and still
 * is if this package goes.
 *
 * These are plain functions of the database: they work whether or not
 * anything here is hooked, and whichever copy of the package is (MediaLinks).
 *
 * @since 1.0.0
 */
final class Links {

	/**
	 * The attachment's meta that holds the address. Its being there is what
	 * makes an attachment a link. Shared by every copy of this package.
	 *
	 * @since 1.0.0
	 */
	public const string META = '_media_link';

	/**
	 * The two kinds, as WordPress names them.
	 *
	 * @since 1.0.0
	 */
	public const string VIDEO = 'video';
	public const string AUDIO = 'audio';

	/**
	 * The event that asks a link's site about it, when add() was told to
	 * leave that for later.
	 *
	 * @since 1.0.0
	 */
	public const string EVENT = 'sugarcommerce_media_links_describe';

	/**
	 * The sites, by what each has.
	 *
	 * @since 1.0.0
	 */
	private const array SITES = [
		self::VIDEO => [ Platform::YouTube, Platform::Vimeo, Platform::TikTok, Platform::Loom, Platform::TED ],
		self::AUDIO => [ Platform::SoundCloud, Platform::Spotify, Platform::Bandcamp, Platform::Mixcloud, Platform::AppleMusic, Platform::ApplePodcasts, Platform::Deezer ],
	];

	/**
	 * The sites a link may be added from.
	 *
	 * @param string $kind `video` or `audio`; empty for both.
	 *
	 * @return array<int, Platform>
	 * @since 1.0.0
	 */
	public static function platforms( string $kind = '' ): array {
		$platforms = self::SITES[ $kind ] ?? array_merge( ...array_values( self::SITES ) );

		/**
		 * Filter the sites a link may be added from.
		 *
		 * Take one out to stop links to it being added. Those in the
		 * library already stay, and play.
		 *
		 * @param array<int, Platform> $platforms The sites.
		 * @param string               $kind      `video` or `audio`; empty for both.
		 *
		 * @since 1.0.0
		 */
		return array_values( (array) apply_filters( 'sugarcommerce_media_links_platforms', $platforms, $kind ) );
	}

	/**
	 * What a site has: video or audio.
	 *
	 * @param Platform $platform The site.
	 *
	 * @return string `video` or `audio`.
	 * @since 1.0.0
	 */
	public static function kind( Platform $platform ): string {
		return in_array( $platform, self::SITES[ self::VIDEO ], true ) ? self::VIDEO : self::AUDIO;
	}

	/**
	 * The types a link's attachment may have: `video/youtube` and the rest.
	 *
	 * Every site's, whatever platforms() is filtered to, as a link there
	 * already stays.
	 *
	 * @param string $kind `video` or `audio`; empty for both.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	public static function types( string $kind = '' ): array {
		$types = [];

		foreach ( '' === $kind ? self::SITES : [ $kind => self::SITES[ $kind ] ?? [] ] as $of => $platforms ) {
			foreach ( $platforms as $platform ) {
				$types[] = $of . '/' . $platform->value;
			}
		}

		return $types;
	}

	/**
	 * The player a link makes, or why it makes none.
	 *
	 * Asks nobody: the address alone says.
	 *
	 * @param string $pasted A link, or a site's embed code.
	 * @param string $kind   `video` or `audio`, where only one will do.
	 *
	 * @return Embed|WP_Error
	 * @since 1.0.0
	 */
	public static function check( string $pasted, string $kind = '' ): Embed|WP_Error {
		$address = Address::from( $pasted );
		$embed   = self::embed( $address );

		if ( null !== $embed && in_array( $embed->platform, self::platforms( $kind ), true ) ) {
			return $embed;
		}

		return new WP_Error(
			'sugarcommerce_media_links_refused',
			Refusals::why( Embeds::platform( $address ), null !== $embed, $kind ),
			[ 'status' => 422 ]
		);
	}

	/**
	 * Put a link in the library, or find the one already there.
	 *
	 * Its title and picture are asked of its site, unless it is given a
	 * title; a site that does not answer leaves it named for the site.
	 *
	 * @param string               $pasted A link, or a site's embed code.
	 * @param array<string, mixed> $args   {
	 *     @type string $kind    `video` or `audio`, where only one will do.
	 *     @type string $title   Its title, when known already.
	 *     @type string $caption Its caption.
	 *     @type bool   $now     Whether to ask its site before returning.
	 *                           Default true; false has it asked soon, by
	 *                           WP-Cron, for many at once.
	 * }
	 *
	 * @return int|WP_Error Its attachment.
	 * @since 1.0.0
	 */
	public static function add( string $pasted, array $args = [] ): int|WP_Error {
		$embed = self::check( $pasted, (string) ( $args['kind'] ?? '' ) );

		if ( is_wp_error( $embed ) ) {
			return $embed;
		}

		$address = self::address( $embed );
		$there   = self::find( $address );

		if ( $there > 0 ) {
			return $there;
		}

		$title = sanitize_text_field( (string) ( $args['title'] ?? '' ) );

		/**
		 * Filter a link's attachment as it is made.
		 *
		 * Its address and type are set after this: they are what makes it
		 * a link.
		 *
		 * @param array<string, mixed> $attachment As wp_insert_attachment() takes it.
		 * @param Embed                $embed      The player the link makes.
		 * @param array<string, mixed> $args       What add() was given.
		 *
		 * @since 1.0.0
		 */
		$attachment = (array) apply_filters(
			'sugarcommerce_media_links_attachment',
			[
				'post_title'   => '' === $title ? self::unnamed( $embed->platform ) : $title,
				'post_excerpt' => sanitize_textarea_field( (string) ( $args['caption'] ?? '' ) ),
			],
			$embed,
			$args
		);

		$attachment['post_mime_type'] = self::kind( $embed->platform ) . '/' . $embed->platform->value;
		$attachment['guid']           = $address;
		$attachment['meta_input']     = [ self::META => $address ] + (array) ( $attachment['meta_input'] ?? [] );

		$id = wp_insert_attachment( wp_slash( $attachment ), false, 0, true );

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		if ( $args['now'] ?? true ) {
			self::describe( $id );
		} else {
			wp_schedule_single_event( time(), self::EVENT, [ $id ] );
		}

		/**
		 * Fires once a link is in the library.
		 *
		 * @param int    $id      Its attachment.
		 * @param string $address Where it goes.
		 *
		 * @since 1.0.0
		 */
		do_action( 'sugarcommerce_media_links_added', $id, $address );

		return $id;
	}

	/**
	 * Name a link as its site does, and give it the site's picture.
	 *
	 * Only where it has none of its own: a title somebody typed, or a
	 * picture they chose, stays.
	 *
	 * @param int $id Its attachment.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function describe( int $id ): void {
		$link = self::get( $id );

		if ( null === $link ) {
			return;
		}

		$named    = get_post( $id )->post_title !== self::unnamed( $link->embed->platform );
		$pictured = get_post_thumbnail_id( $id ) > 0;

		if ( $named && $pictured ) {
			return;
		}

		$details = Lookup::details( $link->embed );

		if ( ! $named && '' !== $details->title ) {
			wp_update_post(
				wp_slash(
					[
						'ID'         => $id,
						'post_title' => $details->title,
						// Made again, from the title.
						'post_name'  => '',
					]
				)
			);
		}

		if ( ! $pictured && [] !== $details->pictures ) {
			$picture = Picture::copy( $details->pictures, get_post( $id )->post_title );

			if ( $picture > 0 ) {
				set_post_thumbnail( $id, $picture );
			}
		}
	}

	/**
	 * The link in the library to an address.
	 *
	 * @param string $address A link, or a site's embed code.
	 *
	 * @return int Its attachment, or 0.
	 * @since 1.0.0
	 */
	public static function find( string $address ): int {
		return self::find_many( [ $address ] )[ $address ] ?? 0;
	}

	/**
	 * The links in the library to each of several addresses, in one query.
	 *
	 * @param array<int, string> $addresses Links.
	 *
	 * @return array<string, int> Each address that has one, and its
	 *                            attachment: the first made, if two.
	 * @since 1.0.0
	 */
	public static function find_many( array $addresses ): array {
		global $wpdb;

		$wanted = [];

		foreach ( $addresses as $address ) {
			$embed = self::embed( Address::from( $address ) );

			if ( null !== $embed ) {
				$wanted[ $address ] = self::address( $embed );
			}
		}

		if ( [] === $wanted ) {
			return [];
		}

		$places = implode( ', ', array_fill( 0, count( $wanted ), '%s' ) );

		// By the meta's name, which is indexed, so only links are read.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $places is one %s an address.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_value AS address, post_id AS id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value IN ( {$places} ) ORDER BY post_id DESC",
				self::META,
				...array_values( $wanted )
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders

		// Keyed by the address as it is written: a database that ignores case
		// also finds the video whose id differs only in that. The first made
		// comes last, and is the one kept.
		$there = array_map( 'intval', array_column( (array) $rows, 'id', 'address' ) );

		return array_filter( array_map( static fn( string $address ): int => $there[ $address ] ?? 0, $wanted ) );
	}

	/**
	 * Whether an attachment is a link.
	 *
	 * @param int $id The attachment.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function is( int $id ): bool {
		return null !== self::get( $id );
	}

	/**
	 * A link, from its attachment.
	 *
	 * Prime the attachments of a list first
	 * (`_prime_post_caches( $ids, false, true )`): this reads the caches.
	 *
	 * @param int $id The attachment.
	 *
	 * @return Link|null Null for a file, and for what is no attachment.
	 * @since 1.0.0
	 */
	public static function get( int $id ): ?Link {
		if ( $id < 1 || 'attachment' !== get_post_type( $id ) ) {
			return null;
		}

		$address = (string) get_post_meta( $id, self::META, true );
		$embed   = '' === $address ? null : self::embed( $address );

		return null === $embed ? null : new Link( $id, $address, self::kind( $embed->platform ), $embed );
	}

	/**
	 * The player an address makes, on any site there is a kind for.
	 *
	 * @param string $address The address.
	 *
	 * @return Embed|null
	 * @since 1.0.0
	 */
	private static function embed( string $address ): ?Embed {
		return Embeds::embed( $address, array_merge( ...array_values( self::SITES ) ) );
	}

	/**
	 * The address a link is kept by: its page on the site, or, for a site
	 * whose players don't say what page they are from, the player.
	 *
	 * @param Embed $embed The player.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function address( Embed $embed ): string {
		return '' !== $embed->url ? $embed->url : $embed->src;
	}

	/**
	 * What a link is called until it has a name: YouTube video.
	 *
	 * @param Platform $platform The site.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function unnamed( Platform $platform ): string {
		return sprintf(
			self::VIDEO === self::kind( $platform )
				/* translators: %s: a site, such as YouTube. */
				? __( '%s video', 'sugarcommerce' )
				/* translators: %s: a site, such as Spotify. */
				: __( '%s audio', 'sugarcommerce' ),
			$platform->label()
		);
	}
}
