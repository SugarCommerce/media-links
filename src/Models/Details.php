<?php
/**
 * What a site says of one of its own.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Models;

defined( 'ABSPATH' ) || exit;

/**
 * A title and a picture, either of them empty when the site gave none.
 *
 * @since 1.0.0
 */
final readonly class Details {

	/**
	 * Hold them. Made by Lookup::details().
	 *
	 * @param string   $title    Plain text.
	 * @param string[] $pictures Addresses to try, the best first.
	 *
	 * @since 1.0.0
	 */
	public function __construct(
		public string $title = '',
		public array $pictures = [],
	) {}
}
