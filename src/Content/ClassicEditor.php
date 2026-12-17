<?php
/**
 * A link inserted in the classic editor.
 *
 * @package     SugarCommerce\MediaLinks\Content
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Content;

use SugarCommerce\MediaLinks\Links;

defined( 'ABSPATH' ) || exit;

/**
 * Goes in as its address on a line of its own, which WordPress turns into a
 * player, as it does one that is typed.
 *
 * @since 1.0.0
 */
final class ClassicEditor {

	/**
	 * Hook in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_filter( 'media_send_to_editor', [ self::class, 'insert' ], 10, 2 );
	}

	/**
	 * What is put in the post.
	 *
	 * @param mixed $html What WordPress would put: a link to a file.
	 * @param mixed $id   The attachment.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public static function insert( $html, $id ) {
		$link = Links::get( (int) $id );

		return null === $link ? $html : "\n\n" . esc_url( $link->url ) . "\n\n";
	}
}
