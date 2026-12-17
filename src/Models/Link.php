<?php
/**
 * One link in the media library.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Models;

use SugarCommerce\Embeds\Models\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * What is known of a link once it is in the library: its id there, where it
 * goes, whether it is a video or audio, and the player it makes.
 *
 * Its title, caption and picture are the attachment's own, as a file's are:
 * get_the_title(), wp_get_attachment_caption(), get_post_thumbnail_id().
 *
 * @since 1.0.0
 */
final readonly class Link {

	/**
	 * Hold a link's parts. Made by Links::get().
	 *
	 * @param int    $id    Its attachment.
	 * @param string $url   The address, as this library wrote it.
	 * @param string $kind  `video` or `audio`.
	 * @param Embed  $embed The player it makes.
	 *
	 * @since 1.0.0
	 */
	public function __construct(
		public int $id,
		public string $url,
		public string $kind,
		public Embed $embed,
	) {}

	/**
	 * The site it is on, as people know it: YouTube.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function site(): string {
		return $this->embed->platform->label();
	}

	/**
	 * Its player, named for screen readers.
	 *
	 * @param array<string, mixed> $args As the embeds package's html() takes.
	 *
	 * @return string The iframe, escaped.
	 * @since 1.0.0
	 */
	public function player( array $args = [] ): string {
		return $this->embed->html( get_the_title( $this->id ), $args );
	}
}
