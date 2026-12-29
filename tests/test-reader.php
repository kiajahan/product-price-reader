<?php
/**
 * Tests of the public interface and the command. Run: php tests/test-reader.php
 */

use Kiajahan\PriceReader\PriceReader;

require __DIR__ . '/bootstrap.php';

$page = static function ( $name ) {
	return file_get_contents( __DIR__ . '/fixtures/' . $name );
};
$offer = static function ( array $offer ) {
	return '<script type="application/ld+json">' . json_encode( array( '@type' => 'Product', 'name' => 'Mug', 'offers' => $offer ) ) . '</script>';
};

// Every result has the same shape, whatever the page has.
$keys = array( 'price', 'currency', 'currencyText', 'currencyCorrected', 'inStock', 'name', 'sku', 'variantFound', 'offers', 'source' );
foreach ( glob( __DIR__ . '/fixtures/*.html' ) as $file ) {
	check_eq( $keys, array_keys( PriceReader::read( file_get_contents( $file ) )->toArray() ), basename( $file ) . ' result shape' );
}
check_eq( $keys, array_keys( PriceReader::read( '' )->toArray() ), 'empty page result shape' );
check_eq( false, PriceReader::read( '' )->found(), 'empty page: not found' );

$r = PriceReader::read( $page( 'jsonld-basic.html' ) );
check_eq( array( 129.99, 'USD', true, 'Wireless Earbuds', 'json-ld', null, 1 ), array( $r->price, $r->currency, $r->inStock, $r->name, $r->source, $r->variantFound, $r->offers ), 'simple page' );
check_eq( true, $r->found(), 'simple page: found' );

// Toman shown to customers, rial in the data.
$r = PriceReader::read( $page( 'iran-toman-labelled-irr.html' ) );
check_eq( array( 'IRT', 'IRR', true, 'json-ld' ), array( $r->currency, $r->currencyText, $r->currencyCorrected, $r->source ), 'toman labelled as rial' );
$r = PriceReader::read( $page( 'iran-real-rial.html' ) );
check_eq( array( 'IRR', 'IRR', false ), array( $r->currency, $r->currencyText, $r->currencyCorrected ), 'real rial stays rial' );
$r = PriceReader::read( $page( 'iran-no-currency.html' ) );
check_eq( array( 'IRT', null, true ), array( $r->currency, $r->currencyText, $r->currencyCorrected ), 'no currency in the data' );

// Currency text becomes a code; an unclear sign does not become a guess.
foreach ( array( '€' => 'EUR', 'تومان' => 'IRT', 'usd' => 'USD', '$' => null ) as $text => $code ) {
	$r = PriceReader::read( $offer( array( 'price' => '5', 'priceCurrency' => $text ) ) );
	check_eq( array( 5.0, $code ), array( $r->price, $r->currency ), "currency written as {$text}" );
}
check_eq( '$', PriceReader::read( $offer( array( 'price' => '5', 'priceCurrency' => '$' ) ) )->currencyText, 'the unclear sign is still given' );
$r = PriceReader::read( $offer( array( 'price' => '5', 'priceCurrency' => 'lei' ) ) );
check_eq( array( 5.0, null, 'LEI' ), array( $r->price, $r->currency, $r->currencyText ), 'lei: the price and the text, but no guess' );
$r = PriceReader::read( $offer( array( 'price' => '5', 'priceCurrency' => 'KSh' ) ) );
check_eq( array( 5.0, 'KES', 'KSH' ), array( $r->price, $r->currency, $r->currencyText ), 'KSh is the Kenyan shilling' );

// Variants.
$shop = $page( 'shopify-style.html' );
$r    = PriceReader::read( $shop, array( 'variant' => 'BAG-NAVY', 'match' => PriceReader::MATCH_CODE ) );
check_eq( array( 64.5, 'BAG-NAVY', true, 3 ), array( $r->price, $r->sku, $r->variantFound, $r->offers ), 'variant by code' );
$r = PriceReader::read( $shop, array( 'variant' => 'BAG-RED', 'match' => PriceReader::MATCH_CODE ) );
check_eq( array( null, false ), array( $r->price, $r->variantFound ), 'a variant that is not there gives no price' );

// Preferred currency, also when written as a sign.
$two = $offer( array( array( 'price' => '90', 'priceCurrency' => 'GBP' ), array( 'price' => '100', 'priceCurrency' => 'EUR' ) ) );
foreach ( array( 'EUR', 'eur', '€' ) as $c ) {
	check_eq( 100.0, PriceReader::read( $two, array( 'currency' => $c ) )->price, "prefer {$c}" );
}

// An offer whose last day has passed is not read.
$until = static function ( $days ) use ( $offer ) {
	return $offer( array( 'price' => '5', 'priceCurrency' => 'EUR', 'priceValidUntil' => gmdate( 'Y-m-d', time() + 86400 * $days ) ) );
};
check_eq( null, PriceReader::read( $until( -2 ) )->price, 'expired offer' );
check_eq( 5.0, PriceReader::read( $until( 2 ) )->price, 'offer that is still valid' );

// Charset named only in the response header.
$r = PriceReader::read( "<script type=\"application/ld+json\">{\"@type\":\"Product\",\"name\":\"Caf\xE9\",\"offers\":{\"price\":\"3\",\"priceCurrency\":\"EUR\"}}</script>", array( 'content_type' => 'text/html; charset=ISO-8859-1' ) );
check_eq( 'Café', $r->name, 'charset from the header' );

// Numbers.
check_eq( 12500000.0, PriceReader::number( '۱۲٬۵۰۰٬۰۰۰ تومان' ), 'Persian number' );
check_eq( 1299.0, PriceReader::number( '1.299,00 €' ), 'European number' );
check_eq( null, PriceReader::number( 'free' ), 'no number' );

// Wrong options are reported, not ignored.
foreach ( array( array( 'varient' => 'x' ), array( 'match' => 'id' ), array( 'currency' => 'dollars' ), array( 'variant' => 5 ) ) as $bad ) {
	$message = '';
	try {
		PriceReader::read( '', $bad );
	} catch ( InvalidArgumentException $e ) {
		$message = $e->getMessage();
	}
	check_eq( true, '' !== $message, 'wrong option: ' . key( $bad ) );
}

// The command.
$run = static function ( array $args, $stdin = '' ) {
	$p = proc_open(
		array_merge( array( PHP_BINARY, __DIR__ . '/../bin/product-price-reader' ), $args ),
		array( array( 'pipe', 'r' ), array( 'pipe', 'w' ), array( 'pipe', 'w' ) ),
		$pipes
	);
	fwrite( $pipes[0], $stdin );
	fclose( $pipes[0] );
	$out = stream_get_contents( $pipes[1] );
	$err = stream_get_contents( $pipes[2] );
	return array( proc_close( $p ), $out, $err );
};
$f = __DIR__ . '/fixtures/';
list( $code, $out ) = $run( array( '--variant=BAG-NAVY', '--code', $f . 'shopify-style.html' ) );
$json               = json_decode( substr( $out, (int) strpos( $out, '{' ) ), true );
check_eq( array( 0, 64.5, 'CAD' ), array( $code, $json['price'], $json['currency'] ), 'command: file' );
check_eq( '{', substr( $out, 0, 1 ), 'command: prints only JSON' );
list( $code, $out ) = $run( array( '-' ), $page( 'jsonld-basic.html' ) );
check_eq( array( 0, 129.99 ), array( $code, json_decode( $out, true )['price'] ), 'command: standard input' );
check_eq( 1, $run( array( $f . 'none.html' ) )[0], 'command: no price' );
check_eq( 2, $run( array() )[0], 'command: no file given' );
check_eq( 2, $run( array( $f . 'missing.html' ) )[0], 'command: missing file' );
check_eq( 2, $run( array( '--colour=red', $f . 'none.html' ) )[0], 'command: unknown option' );
check_eq( 2, $run( array( '--currency=dollars', $f . 'none.html' ) )[0], 'command: wrong currency' );
check_eq( 0, $run( array( '--help' ) )[0], 'command: help' );

echo "\n{$count} checks, {$failures} failed\n";
exit( $failures ? 1 : 0 );
