<?php
/**
 * Loads the library without Composer and defines the one assertion the tests use.
 */

spl_autoload_register(
	static function ( $class ) {
		$prefix = 'Kiajahan\\PriceReader\\';
		if ( 0 === strpos( $class, $prefix ) ) {
			require __DIR__ . '/../src/' . substr( $class, strlen( $prefix ) ) . '.php';
		}
	}
);

$failures = 0;
$count    = 0;

/**
 * Assert equal.
 *
 * @param mixed  $expected Expected.
 * @param mixed  $actual   Actual.
 * @param string $name     Test name.
 */
function check_eq( $expected, $actual, $name ) {
	global $failures, $count;
	++$count;
	if ( $expected === $actual || ( is_float( $expected ) && is_float( $actual ) && abs( $expected - $actual ) < 0.0001 ) ) {
		echo "ok   {$name}\n";
		return;
	}
	++$failures;
	echo "FAIL {$name}: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n";
}
