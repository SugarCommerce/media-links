<?php
/**
 * Finding what the library has by the address kept with it.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Services;

defined( 'ABSPATH' ) || exit;

/**
 * A link is kept by where it goes, and a copied file by where it came from.
 *
 * @since 1.0.0
 */
final class Kept {

	/**
	 * The attachment with each of several addresses, in one query.
	 *
	 * @param string   $meta      The meta an address is kept in.
	 * @param string[] $addresses The addresses.
	 *
	 * @return array<string, int> Each address that has one, and its
	 *                            attachment: the first made, if two.
	 * @since 1.0.0
	 */
	public static function by( string $meta, array $addresses ): array {
		global $wpdb;

		if ( [] === $addresses ) {
			return [];
		}

		$places = implode( ', ', array_fill( 0, count( $addresses ), '%s' ) );

		// By the meta's name, which is indexed, so only these are read.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $places is one %s an address.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_value AS address, post_id AS id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value IN ( {$places} ) ORDER BY post_id DESC",
				$meta,
				...array_values( $addresses )
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders

		// Keyed by the address as it is written: a database that ignores case
		// also finds the one that differs only in that. The first made comes
		// last, and is the one kept.
		$there = array_map( 'intval', array_column( (array) $rows, 'id', 'address' ) );

		return array_intersect_key( $there, array_flip( $addresses ) );
	}
}
