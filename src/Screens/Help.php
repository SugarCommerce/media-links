<?php
/**
 * The Help tabs about links.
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
use SugarCommerce\MediaLinks\Support\Refusals;
use WP_Screen;

defined( 'ABSPATH' ) || exit;

/**
 * What the Help button at the top of a screen says about links: all of it on
 * Add Media Links, and on WordPress's Upload Media a tab after its own.
 *
 * @since 1.0.0
 */
final class Help {

	/**
	 * After the tabs WordPress adds, which are at 10.
	 *
	 * @since 1.0.0
	 */
	private const int AFTER = 20;

	/**
	 * Hook in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_action( 'load-media_page_' . AddLinks::SLUG, [ self::class, 'add_to_links' ] );
		add_action( 'load-media-new.php', [ self::class, 'add_to_uploads' ] );
	}

	/**
	 * The tabs of Add Media Links.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function add_to_links(): void {
		$screen = get_current_screen();

		self::add(
			$screen,
			'overview',
			__( 'Overview', 'sugarcommerce' ),
			[
				__( 'This screen adds videos and audio that are on other sites to your media library, many at a time. Paste a link on each line and choose Add links.', 'sugarcommerce' ),
				__( 'Each link is given its title and picture by its site. The list shows what became of every one: choose a title to change its details. Links that can’t be added stay in the box, with the reason beside each in the list.', 'sugarcommerce' ),
				__( 'A link you already have is found, not added twice.', 'sugarcommerce' ),
			]
		);
		self::add( $screen, 'links', __( 'What to paste', 'sugarcommerce' ), self::what_to_paste() );
		self::add(
			$screen,
			'using',
			__( 'Using a link', 'sugarcommerce' ),
			[
				__( 'A link is in your media library like any file. Choose it in a Video or Audio block, search for it, or give it a caption. To see only your links, choose Links in the library’s list of media types.', 'sugarcommerce' ),
				__( 'What you link to stays on its own site. If it is taken down there, it stops playing here. A file you copied is yours to keep, like any upload.', 'sugarcommerce' ),
			]
		);

		$screen->set_help_sidebar(
			sprintf(
				'<p><strong>%s</strong></p><p><a href="https://wordpress.org/documentation/article/embeds/">%s</a></p>',
				esc_html__( 'For more information:', 'sugarcommerce' ),
				esc_html__( 'Documentation on Embeds', 'sugarcommerce' )
			)
		);
	}

	/**
	 * A tab on Upload Media, for the box under "Select Files".
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function add_to_uploads(): void {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		self::add(
			get_current_screen(),
			'media-links',
			__( 'Adding a link', 'sugarcommerce' ),
			[
				__( 'You can also add a video or audio that is on another site. Paste its link in the box under Select Files and choose Add link. Its title and picture are filled in from its site.', 'sugarcommerce' ),
				...self::what_to_paste(),
			],
			sprintf(
				'<p><a href="%s">%s</a></p>',
				esc_url( AddLinks::url() ),
				esc_html__( 'Add many links at once', 'sugarcommerce' )
			)
		);
	}

	/**
	 * Which links will do, and where to find them.
	 *
	 * @return string[] Paragraphs.
	 * @since 1.0.0
	 */
	private static function what_to_paste(): array {
		$said = [
			Refusals::sites() . ' ' . __( 'Paste the address from your browser, or what the site’s Share button gives you.', 'sugarcommerce' ),
			__( 'Phone apps share a short link that can’t be added, such as one to vm.tiktok.com. Open it in your browser, then copy the address from there.', 'sugarcommerce' ),
		];

		if ( in_array( Platform::Bandcamp, Links::platforms(), true ) ) {
			$said[] = __( 'For Bandcamp, choose Share, then Embed, and paste the code it gives you. Bandcamp’s page links can’t be played.', 'sugarcommerce' );
		}

		if ( Files::allowed() ) {
			$said[] = __( 'You can also paste the address of a file, such as one ending in .mp3, .wav, .ogg or .mp4. The file is copied to your library, so it stays if the other site takes it down. Only copy files you have the right to use.', 'sugarcommerce' );
		}

		return $said;
	}

	/**
	 * Add a tab.
	 *
	 * @param WP_Screen $screen     The screen.
	 * @param string    $id         The tab's id.
	 * @param string    $title      Its title.
	 * @param string[]  $paragraphs What it says, a paragraph each.
	 * @param string    $after      Markup to end it with, escaped.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private static function add( WP_Screen $screen, string $id, string $title, array $paragraphs, string $after = '' ): void {
		$screen->add_help_tab(
			[
				'id'       => $id,
				'title'    => $title,
				'content'  => '<p>' . implode( '</p><p>', array_map( 'esc_html', $paragraphs ) ) . '</p>' . $after,
				'priority' => self::AFTER,
			]
		);
	}
}
