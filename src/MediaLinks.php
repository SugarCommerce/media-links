<?php
/**
 * Switching the package on.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks;

use SugarCommerce\MediaLinks\Content\BlockEditor;
use SugarCommerce\MediaLinks\Content\ClassicEditor;
use SugarCommerce\MediaLinks\Content\Players;
use SugarCommerce\MediaLinks\Rest\LinksController;
use SugarCommerce\MediaLinks\Screens\AddLinks;
use SugarCommerce\MediaLinks\Screens\EditScreen;
use SugarCommerce\MediaLinks\Screens\Help;
use SugarCommerce\MediaLinks\Screens\Library;
use SugarCommerce\MediaLinks\Screens\MediaWindow;

defined( 'ABSPATH' ) || exit;

/**
 * Puts links in the media library of the whole site, once.
 *
 * Several plugins on a site may each bring a copy of this package, under a
 * namespace of their own. They share the library, so only one copy may draw
 * the tab and answer the route: each says it is here, and the newest is the
 * one that runs.
 *
 *     MediaLinks::register(); // As the plugin loads.
 *
 * A plugin that only shows links, and leaves adding them to one that does
 * this, calls read_only() in its place. Links itself needs neither: any copy
 * reads and adds links.
 *
 * @since 1.0.0
 */
final class MediaLinks {

	/**
	 * This copy's version.
	 *
	 * @since 1.0.0
	 */
	public const string VERSION = '1.0.0';

	/**
	 * Say this copy is here. Before `init`.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_filter( 'sugarcommerce_media_links_copies', [ self::class, 'offer' ] );
		add_action( 'init', [ self::class, 'choose' ], 5 );
	}

	/**
	 * Tell media windows about the links there are, and add no way to add
	 * one. In place of register(), and no matter if another plugin calls
	 * that.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function read_only(): void {
		add_filter( 'wp_prepare_attachment_for_js', [ Library::class, 'prepare' ], 10, 2 );
	}

	/**
	 * Whether links can be added on this site: some plugin's copy is
	 * running. Known from `init` on.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function running(): bool {
		return did_action( 'sugarcommerce_media_links_loaded' ) > 0;
	}

	/**
	 * This copy, among those on the site.
	 *
	 * @param mixed $copies What starts each, by version.
	 *
	 * @return array<string, callable>
	 * @since 1.0.0
	 */
	public static function offer( $copies ): array {
		return (array) $copies + [ self::VERSION => [ self::class, 'hooks' ] ];
	}

	/**
	 * Start the newest copy, if none has been.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function choose(): void {
		if ( self::running() ) {
			return;
		}

		/**
		 * Filter the copies of this package on the site.
		 *
		 * @param array<string, callable> $copies What starts each, by version.
		 *
		 * @since 1.0.0
		 */
		$copies = (array) apply_filters( 'sugarcommerce_media_links_copies', [] );

		if ( [] === $copies ) {
			return;
		}

		uksort( $copies, 'version_compare' );
		call_user_func( end( $copies ) );

		/**
		 * Fires once links are part of the media library.
		 *
		 * @param string $version The version that is running.
		 *
		 * @since 1.0.0
		 */
		do_action( 'sugarcommerce_media_links_loaded', (string) array_key_last( $copies ) );
	}

	/**
	 * Hook everything in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_action( Links::EVENT, [ Links::class, 'describe' ] );

		LinksController::hooks();
		MediaWindow::hooks();
		AddLinks::hooks();
		Help::hooks();
		Library::hooks();
		EditScreen::hooks();
		BlockEditor::hooks();
		ClassicEditor::hooks();
		Players::hooks();
	}
}
