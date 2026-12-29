<?php
/**
 * Tests of currency detection and conversion. Run: php tests/test-currency.php
 */

use Kiajahan\PriceReader\Currency;

require __DIR__ . '/bootstrap.php';

// Detection.
$detect = array(
	'usd'    => 'USD',
	'€'      => 'EUR',
	'£'      => 'GBP',
	'₴'      => 'UAH',
	'₼'      => 'AZN',
	'₾'      => 'GEL',
	'֏'      => 'AMD',
	'₱'      => 'PHP',
	'฿'      => 'THB',
	'zł'     => 'PLN',
	'Zł'     => 'PLN',
	'ZŁ'     => 'PLN',
	'Kč'     => 'CZK',
	'KČ'     => 'CZK',
	'Ft'     => 'HUF',
	'FT'     => 'HUF',
	'kr'     => null,
	'R'      => null,
	'تومان'  => 'IRT',
	'ریال'   => 'IRR',
	'Toman'  => 'IRT',
	'IRR'    => 'IRR',
	' aed '  => 'AED',
	'TL'     => 'TRY',
	''       => null,
	'dollar' => null,
	'EUR'    => 'EUR',
	'Eur'    => 'EUR',
	// Three letters, but not a code: "KSh" is one currency, "lei" could be RON or MDL.
	'KSh'    => 'KES',
	'ksh'    => 'KES',
	'KSH'    => 'KES',
	'KES'    => 'KES',
	'lei'    => null,
	'Lei'    => null,
	'LEI'    => null,
	' lei '  => null,
	'RON'    => 'RON',
	'mdl'    => 'MDL',
	// Not a currency we can name.
	'12'     => null,
	'euros'  => null,
);
foreach ( $detect as $in => $want ) {
	check_eq( $want, Currency::normalize( $in ), 'detect "' . $in . '"' );
}
check_eq( null, Currency::normalize( null ), 'detect null' );

// Conversion. Rates: units of the shop currency per 1 unit of the source.
$toman_rates = array(
	'USD' => 105000.0,
	'EUR' => 118000.0,
	'AED' => 28600.0,
);
check_eq( 4590000.0, Currency::convert( 45900000, 'IRR', 'IRT', array() ), 'rial to toman, no rate needed' );
check_eq( 450.0, Currency::convert( 45, 'IRT', 'IRR', array() ), 'toman to rial, no rate needed' );
check_eq( 105000000.0, Currency::convert( 1000, 'USD', 'IRT', $toman_rates ), 'USD to toman' );
check_eq( 286000.0, Currency::convert( 10, 'AED', 'IRT', $toman_rates ), 'AED to toman' );
check_eq( null, Currency::convert( 10, 'GBP', 'IRT', $toman_rates ), 'GBP without rate gives null' );
check_eq( 99.0, Currency::convert( 99, null, 'EUR', array() ), 'unknown currency assumed to be the target' );
check_eq( 99.0, Currency::convert( 99, 'eur', 'EUR', array() ), 'same currency, lower case' );
check_eq( 1.0, round( Currency::convert( 1050000, 'IRR', 'USD', array( 'IRT' => 1 / 105000 ) ), 6 ), 'rial to USD via a toman rate' );
check_eq( 92.0, Currency::convert( 100, 'USD', 'EUR', array( 'USD' => 0.92 ) ), 'USD to EUR' );

check_eq( 48, count( Currency::codes() ), '48 currencies listed' );
foreach ( array_keys( Currency::codes() ) as $code ) {
	check_eq( $code, Currency::normalize( strtolower( $code ) ), "{$code} is read as itself" );
}

// A bare "$" or "¥" does not say which currency it is.
check_eq( null, Currency::normalize( '$' ), 'bare $ is unknown' );
check_eq( null, Currency::normalize( '¥' ), 'bare yen/yuan sign is unknown' );
check_eq( 'USD', Currency::normalize( 'US$' ), 'US$ is USD' );
check_eq( 'CAD', Currency::normalize( 'CA$' ), 'CA$ is CAD' );
check_eq( 'AUD', Currency::normalize( 'A$' ), 'A$ is AUD' );
check_eq( 'USD', Currency::normalize( 'usd' ), 'currency code still read' );

echo "\n{$count} checks, {$failures} failed\n";
exit( $failures ? 1 : 0 );
