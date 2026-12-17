<?php
/**
 * Adding many links at once.
 *
 * @package     SugarCommerce\MediaLinks\Screens
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Screens;

use SugarCommerce\Embeds\Models\Platform;
use SugarCommerce\MediaLinks\Files;
use SugarCommerce\MediaLinks\Links;
use SugarCommerce\MediaLinks\Rest\LinksController;
use SugarCommerce\MediaLinks\Support\Refusals;
use SugarCommerce\Plugin\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * Media → Add Media Links, under WordPress's own Add Media File: a box for a
 * list of links, and what became of each.
 *
 * The script (assets/js/add-links.js) sends them one at a time to the route
 * the media window uses. Each has its site asked about it and its picture
 * copied, which for a long list is more than one request has time for.
 *
 * @since 1.0.0
 */
final class AddLinks {

	/**
	 * The page's slug, and its script's handle.
	 *
	 * @since 1.0.0
	 */
	public const string SLUG   = 'add-media-links';
	public const string HANDLE = 'sugarcommerce-add-media-links';

	/**
	 * Where in the Media menu: after Library and Add Media File.
	 *
	 * @since 1.0.0
	 */
	private const int POSITION = 2;

	/**
	 * A link to some of the sites, as each gives it out: what the empty box
	 * shows. One of every site would be a wall of them.
	 *
	 * @since 1.0.0
	 */
	private const array EXAMPLES = [
		'youtube'    => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
		'vimeo'      => 'https://vimeo.com/1084537',
		'tiktok'     => 'https://www.tiktok.com/@scout2015/video/6718335390845095173',
		'soundcloud' => 'https://soundcloud.com/forss/flickermood',
		'spotify'    => 'https://open.spotify.com/album/2noRn2Aes5aoNVsU6iWThc',
		'bandcamp'   => '<iframe src="https://bandcamp.com/EmbeddedPlayer/album=1349219244/"></iframe>',
	];

	/**
	 * The address of a file, for the same.
	 *
	 * @since 1.0.0
	 */
	private const string FILE = 'https://example.com/audio/my-track.mp3';

	/**
	 * Hook in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_action( 'admin_menu', [ self::class, 'add_page' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue' ] );
	}

	/**
	 * Add it to the Media menu, for whoever may upload a file.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function add_page(): void {
		$title = __( 'Add Media Links', 'sugarcommerce' );

		add_media_page( $title, $title, 'upload_files', self::SLUG, [ self::class, 'print_page' ], self::POSITION );
	}

	/**
	 * Where it is.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function url(): string {
		return admin_url( 'upload.php?page=' . self::SLUG );
	}

	/**
	 * The page.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function print_page(): void {
		$sites    = Refusals::taken();
		$examples = self::examples();

		require dirname( __DIR__, 2 ) . '/templates/add-links.php';
	}

	/**
	 * A link to some of the sites that will do, and the address of a file.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private static function examples(): array {
		$examples = array_map( static fn( Platform $platform ): string => self::EXAMPLES[ $platform->value ] ?? '', Links::platforms() );

		return array_filter( [ ...$examples, Files::allowed() ? self::FILE : '' ] );
	}

	/**
	 * Load its script and stylesheet.
	 *
	 * @param mixed $hook The screen.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue( $hook ): void {
		if ( 'media_page_' . self::SLUG !== $hook ) {
			return;
		}

		Assets::enqueue_style( MediaWindow::HANDLE, __FILE__, 'css/media-links.css' );
		Assets::enqueue_script( self::HANDLE, __FILE__, 'js/add-links.js', [ 'wp-api-fetch', 'wp-html-entities' ] );
		wp_localize_script( self::HANDLE, 'sugarcommerceAddMediaLinks', self::script_data() );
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
			'words' => [
				'waiting'     => __( 'Waiting', 'sugarcommerce' ),
				'adding'      => __( 'Adding…', 'sugarcommerce' ),
				/* translators: Keep {site}: where the link is to, such as YouTube. */
				'added'       => __( 'Added · {site}', 'sugarcommerce' ),
				/* translators: Keep {site}: where the link is to, such as YouTube. */
				'existing'    => __( 'Already in your library · {site}', 'sugarcommerce' ),
				/* translators: Keep {size}: a file's size, such as 4 MB. */
				'copied'      => __( 'Copied to your library · {size}', 'sugarcommerce' ),
				'copyThere'   => __( 'Already in your library', 'sugarcommerce' ),
				'failed'      => __( 'That link could not be added. Try again.', 'sugarcommerce' ),
				/* translators: Keep {number} and {total}: which link of how many. */
				'progress'    => __( 'Adding {number} of {total}…', 'sugarcommerce' ),
				/* translators: Keep {number}: how many links were added. */
				'allAdded'    => __( 'Added: {number}.', 'sugarcommerce' ),
				/* translators: Keep {number}: how many links were there already. */
				'allExisting' => __( 'Already in your library: {number}.', 'sugarcommerce' ),
				/* translators: Keep {number}: how many links were refused. */
				'allRefused'  => __( 'Not added: {number}. These are still in the box, to change and try again.', 'sugarcommerce' ),
			],
		];

		/**
		 * Filter what the script of Media → Add Media Links is told.
		 *
		 * @param array<string, mixed> $data `route` and `words`.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'sugarcommerce_media_links_page_data', $data );
	}
}
