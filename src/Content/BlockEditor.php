<?php
/**
 * A link chosen in the block editor.
 *
 * @package     SugarCommerce\MediaLinks\Content
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Content;

use SugarCommerce\Embeds\Models\Platform;
use SugarCommerce\MediaLinks\Links;
use SugarCommerce\Plugin\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * The Video and Audio blocks play files. One given a link becomes
 * WordPress's own Embed block, with its caption and alignment, so what is
 * saved plays on the site with or without this package.
 *
 * The Cover and Media & Text blocks have nothing a player can go in, so they
 * refuse a link and say so.
 *
 * @since 1.0.0
 */
final class BlockEditor {

	/**
	 * The script's handle.
	 *
	 * @since 1.0.0
	 */
	private const string HANDLE = 'sugarcommerce-media-links-blocks';

	/**
	 * Hook in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_action( 'enqueue_block_editor_assets', [ self::class, 'enqueue' ] );
	}

	/**
	 * Load the script.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue(): void {
		Assets::enqueue_script(
			self::HANDLE,
			__FILE__,
			'js/block-editor.js',
			[ 'wp-block-editor', 'wp-blocks', 'wp-compose', 'wp-data', 'wp-element', 'wp-hooks', 'wp-notices' ]
		);
		wp_localize_script(
			self::HANDLE,
			'sugarcommerceMediaLinksBlocks',
			[
				'hosts'   => array_merge( ...array_map( static fn( Platform $platform ): array => $platform->hosts(), [ ...Links::platforms( Links::VIDEO ), ...Links::platforms( Links::AUDIO ) ] ) ),
				'refused' => __( 'This block needs a file, not a link. To show the video, add a Video block and choose the link there.', 'sugarcommerce' ),
			]
		);
	}
}
