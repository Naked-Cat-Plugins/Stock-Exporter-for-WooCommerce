<?php
/**
 * PHPUnit bootstrap: the shared Naked Cat Plugins test library does the work.
 *
 * @package StockExporterForWooCommerce
 */

$wse_tests_lib = getenv( 'NAKEDCAT_TESTS_LIB' ) ? getenv( 'NAKEDCAT_TESTS_LIB' ) : getenv( 'HOME' ) . '/.claude/skills/nakedcat-plugin-tests';
if ( ! file_exists( $wse_tests_lib . '/php/bootstrap.php' ) ) {
	fwrite( STDERR, "The nakedcat-plugin-tests library was not found at {$wse_tests_lib}. Set NAKEDCAT_TESTS_LIB.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	exit( 1 );
}
require $wse_tests_lib . '/php/bootstrap.php';
