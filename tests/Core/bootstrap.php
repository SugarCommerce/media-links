<?php
/**
 * PHPUnit bootstrap: real WordPress, a real database.
 *
 * A link is an attachment, and what matters is what WordPress does with one
 * that has no file, so nothing of WordPress's is stubbed.
 *
 * @package SugarCommerce\MediaLinks
 */

declare( strict_types=1 );

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

$media_links_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: dirname( __DIR__, 2 ) . '/vendor/wp-phpunit/wp-phpunit';

if ( ! is_readable( $media_links_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "Could not find the WordPress test library at {$media_links_tests_dir}. Run 'composer install', or set WP_TESTS_DIR.\n" );
	exit( 1 );
}

require_once $media_links_tests_dir . '/includes/functions.php';

tests_add_filter( 'plugins_loaded', [ SugarCommerce\MediaLinks\MediaLinks::class, 'register' ] );

require_once $media_links_tests_dir . '/includes/bootstrap.php';
