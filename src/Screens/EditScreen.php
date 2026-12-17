<?php
/**
 * A link's own edit screen.
 *
 * @package     SugarCommerce\MediaLinks\Screens
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Screens;

use SugarCommerce\MediaLinks\Links;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Edit Media, for a link: its player where a file's preview would be, and the
 * Featured image box WordPress gives an audio or video file, to change its
 * picture in.
 *
 * WordPress asks whether there is a file before it offers either, so both are
 * put back here.
 *
 * @since 1.0.0
 */
final class EditScreen {

	/**
	 * The size of picture the screen asks for where it previews a file.
	 *
	 * @since 1.0.0
	 */
	private const array PREVIEW = [ 900, 450 ];

	/**
	 * Hook in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_filter( 'wp_get_attachment_image_src', [ self::class, 'without_icon' ], 10, 3 );
		add_action( 'wp_edit_form_attachment_display', [ self::class, 'print_player' ] );
		add_action( 'attachment_submitbox_misc_actions', [ self::class, 'print_site' ], 11 );
		add_action( 'add_meta_boxes_attachment', [ self::class, 'add_picture_box' ] );
		add_action( 'edit_attachment', [ self::class, 'save_picture' ] );
	}

	/**
	 * Leave the preview empty, so that the screen asks what to show
	 * (print_player()) and does not draw a file's icon.
	 *
	 * @param mixed $image The picture.
	 * @param mixed $id    The attachment.
	 * @param mixed $size  The size asked for.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public static function without_icon( $image, $id, $size ) {
		return self::PREVIEW === $size && is_admin() && Links::is( (int) $id ) ? false : $image;
	}

	/**
	 * Show the player.
	 *
	 * @param WP_Post $attachment The attachment.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function print_player( WP_Post $attachment ): void {
		$link = Links::get( (int) $attachment->ID );

		if ( null !== $link ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The embeds package's own iframe, escaped as it is made.
			printf( '<div class="media-link-player">%s</div>', $link->player() );
		}
	}

	/**
	 * Name its site in the Save box, after what WordPress says of a file.
	 * The styles hide the lines before it that only a file has: its name,
	 * its type and its download.
	 *
	 * @param WP_Post $attachment The attachment.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function print_site( WP_Post $attachment ): void {
		$link = Links::get( (int) $attachment->ID );

		if ( null !== $link ) {
			printf(
				'<div class="misc-pub-section media-link-site">%s <strong>%s</strong></div>',
				esc_html__( 'Site:', 'sugarcommerce' ),
				esc_html( $link->site() )
			);
		}
	}

	/**
	 * Add the Featured image box.
	 *
	 * @param WP_Post $attachment The attachment.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function add_picture_box( WP_Post $attachment ): void {
		if ( ! current_user_can( 'upload_files' ) || ! Links::is( (int) $attachment->ID ) ) {
			return;
		}

		wp_enqueue_media( [ 'post' => $attachment->ID ] );
		add_meta_box( 'postimagediv', esc_html( get_post_type_object( 'attachment' )->labels->featured_image ), 'post_thumbnail_meta_box', null, 'side', 'low' );
	}

	/**
	 * Keep the picture chosen in it.
	 *
	 * @param mixed $id The attachment.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function save_picture( $id ): void {
		$id = (int) $id;

		if ( ! isset( $_POST['_thumbnail_id'], $_POST['_wpnonce'] )
			|| ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'update-post_' . $id )
			|| ! current_user_can( 'edit_post', $id )
			|| ! Links::is( $id ) ) {
			return;
		}

		// WordPress's own box says -1 for none.
		$picture = (int) $_POST['_thumbnail_id'];

		if ( $picture > 0 ) {
			set_post_thumbnail( $id, $picture );
		} else {
			delete_post_thumbnail( $id );
		}
	}
}
