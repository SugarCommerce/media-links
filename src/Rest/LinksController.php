<?php
/**
 * Adding a link over the REST API.
 *
 * @package     SugarCommerce\MediaLinks\Rest
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Rest;

use SugarCommerce\MediaLinks\Files;
use SugarCommerce\MediaLinks\Links;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * `POST /sugarcommerce-media-links/v1/links`: what the media window asks when
 * somebody adds a link, and Add Media Links for each of a list.
 *
 * Reading, changing and deleting one is WordPress's own `/wp/v2/media`: it is
 * an attachment.
 *
 * @since 1.0.0
 */
final class LinksController {

	/**
	 * The namespace and route.
	 *
	 * @since 1.0.0
	 */
	public const string REST_NAMESPACE = 'sugarcommerce-media-links/v1';
	public const string ROUTE          = '/links';

	/**
	 * Hook in.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function hooks(): void {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
	}

	/**
	 * Register the route.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::ROUTE,
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ self::class, 'create' ],
				'permission_callback' => [ self::class, 'allowed' ],
				'args'                => [
					'url'  => [
						'description' => __( 'A link to a video or audio, the site’s embed code, or the address of a file to copy.', 'sugarcommerce' ),
						'type'        => 'string',
						'required'    => true,
						'maxLength'   => 8192,
					],
					'kind' => [
						'description' => __( 'What it has to be, where only one will do.', 'sugarcommerce' ),
						'type'        => 'string',
						'enum'        => [ '', Links::VIDEO, Links::AUDIO ],
						'default'     => '',
					],
				],
			]
		);
	}

	/**
	 * Whoever may upload a file may add a link.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function allowed(): bool {
		return current_user_can( 'upload_files' );
	}

	/**
	 * Add it.
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response|WP_Error The attachment as the media window
	 *                                   has one, and whether it was there
	 *                                   already (`existing`).
	 * @since 1.0.0
	 */
	public static function create( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$pasted = (string) $request->get_param( 'url' );
		$of     = '' === Files::address( $pasted ) ? Links::class : Files::class;
		$there  = $of::find( $pasted );
		$id     = $of::add( $pasted, [ 'kind' => (string) $request->get_param( 'kind' ) ] );

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		return new WP_REST_Response(
			[
				'existing'   => $id === $there,
				'attachment' => wp_prepare_attachment_for_js( $id ),
			],
			$id === $there ? 200 : 201
		);
	}
}
