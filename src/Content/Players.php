<?php
/**
 * Players WordPress doesn't make.
 *
 * @package     SugarCommerce\MediaLinks\Content
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Content;

use SugarCommerce\Embeds\Embeds;
use SugarCommerce\Embeds\Models\Platform;
use SugarCommerce\MediaLinks\Links;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress turns an address in a post into a player for most sites a link may
 * be to. This adds the rest, in both editors and on the site, and plays a link
 * on its own page where a site gives its media one.
 *
 * @since 1.0.0
 */
final class Players {

	/**
	 * The sites WordPress has no player for.
	 *
	 * @since 1.0.0
	 */
	private const array SITES = [ Platform::Bandcamp, Platform::Loom, Platform::AppleMusic, Platform::ApplePodcasts, Platform::Deezer ];

	/**
	 * Hook in. On `init`, which is when the package starts.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		Embeds::register_handlers( 'sugarcommerce-media-links', self::SITES );

		add_filter( 'prepend_attachment', [ self::class, 'on_its_page' ] );
	}

	/**
	 * Play a link on its attachment page, as WordPress plays a file there.
	 *
	 * @param mixed $html What WordPress shows: for a link, a link.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public static function on_its_page( $html ) {
		$link = Links::get( (int) get_the_ID() );

		return null === $link ? $html : $GLOBALS['wp_embed']->shortcode( [], $link->url );
	}
}
