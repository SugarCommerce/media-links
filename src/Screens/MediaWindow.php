<?php
/**
 * Adding a link where files are uploaded.
 *
 * @package     SugarCommerce\MediaLinks\Screens
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Screens;

use SugarCommerce\Embeds\Models\Platform;
use SugarCommerce\MediaLinks\Links;
use SugarCommerce\MediaLinks\Rest\LinksController;
use SugarCommerce\MediaLinks\Support\Refusals;
use SugarCommerce\Plugin\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * A box to paste a link in, under "Select Files" wherever WordPress has it:
 * the media window's Upload files tab, whichever plugin or block opened the
 * window, and the Media Library and Add Media screens.
 *
 * A window for video names the video sites, one for audio the audio sites,
 * and one for pictures has no box. In its list a link has its site's logo.
 *
 * @since 1.0.0
 */
final class MediaWindow {

	/**
	 * The script and stylesheet's handle.
	 *
	 * @since 1.0.0
	 */
	public const string HANDLE = 'sugarcommerce-media-links';

	/**
	 * Hook in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_action( 'wp_enqueue_media', [ self::class, 'enqueue_for_window' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue_for_screen' ] );
		add_action( 'post-upload-ui', [ self::class, 'print_box' ] );
	}

	/**
	 * Load the script wherever there is a media window.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue_for_window(): void {
		global $pagenow;

		// After what it adds to: the Media Library screen has more views.
		self::enqueue( 'upload.php' === $pagenow ? [ 'media-views', 'media-grid' ] : [ 'media-views' ] );
	}

	/**
	 * Load it on Add Media, which has an uploader and no window.
	 *
	 * @param mixed $hook The screen.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue_for_screen( $hook ): void {
		if ( 'media-new.php' === $hook ) {
			self::enqueue( [ 'jquery' ] );
		}
	}

	/**
	 * The box a link is pasted in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function print_box(): void {
		if ( ! LinksController::allowed() ) {
			return;
		}

		$sites = Refusals::taken();

		require dirname( __DIR__, 2 ) . '/templates/link-box.php';
	}

	/**
	 * Load the script and its stylesheet.
	 *
	 * @param string[] $after What it adds to.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private static function enqueue( array $after ): void {
		if ( ! LinksController::allowed() ) {
			return;
		}

		Assets::enqueue_style( self::HANDLE, __FILE__, 'css/media-links.css' );
		Assets::enqueue_script( self::HANDLE, __FILE__, 'js/media-window.js', [ ...$after, 'wp-a11y', 'wp-api-fetch' ] );
		wp_localize_script( self::HANDLE, 'sugarcommerceMediaLinks', self::script_data() );
	}

	/**
	 * What the script is told.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private static function script_data(): array {
		$data = [
			'route' => '/' . LinksController::REST_NAMESPACE . LinksController::ROUTE,
			'sites' => [
				''           => Refusals::taken(),
				Links::VIDEO => Refusals::taken( Links::VIDEO ),
				Links::AUDIO => Refusals::taken( Links::AUDIO ),
			],
			'logos' => self::logos(),
			'words' => [
				'site'     => __( 'Site:', 'sugarcommerce' ),
				/* translators: Keep {title}: the video's or audio's. */
				'added'    => __( '“{title}” is in your media library.', 'sugarcommerce' ),
				/* translators: Keep {title}: the video's or audio's. */
				'existing' => __( '“{title}” was in your media library already.', 'sugarcommerce' ),
				'failed'   => __( 'That link could not be added. Try again.', 'sugarcommerce' ),
			],
		];

		/**
		 * Filter what the media window's script is told: its words, the
		 * line about which sites will do, and the logo on each site's links.
		 *
		 * @param array<string, mixed> $data `route`, `sites` (what will do, by kind), `logos`
		 *                                   (an image's address, by platform) and `words`.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'sugarcommerce_media_links_script_data', $data );
	}

	/**
	 * The logo of every site with a player, whether or not links may still be
	 * added from it: one may have been already.
	 *
	 * @return array<string, string> The file's address, by platform.
	 * @since 1.0.0
	 */
	private static function logos(): array {
		$logos = [];

		foreach ( Platform::cases() as $platform ) {
			if ( $platform->embeddable() ) {
				$logos[ $platform->value ] = Assets::path_to_url( $platform->logo() );
			}
		}

		return array_filter( $logos );
	}
}
