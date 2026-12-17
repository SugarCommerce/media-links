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

defined( 'ABSPATH' ) || exit;

/**
 * WordPress turns an address in a post into a player for every site a link
 * may be to but Bandcamp. This adds that one, in both editors and on the
 * site.
 *
 * @since 1.0.0
 */
final class Players {

	/**
	 * Hook in. On `init`, which is when the package starts.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		Embeds::register_handlers( 'sugarcommerce-media-links' );
	}
}
