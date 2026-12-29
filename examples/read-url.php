<?php
/**
 * Read the price of a product page, starting from its web address.
 *
 * Usage: php examples/read-url.php https://shop.example/product
 *
 * The library itself never downloads anything. This example shows the step
 * before it: download the page with curl, then hand the HTML to the library.
 *
 * Before you download a page, follow the site's terms and its robots.txt,
 * and don't send many requests.
 */

use Kiajahan\PriceReader\PriceReader;

if ( file_exists( __DIR__ . '/../vendor/autoload.php' ) ) {
	require __DIR__ . '/../vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( $class ) {
			$prefix = 'Kiajahan\\PriceReader\\';
			if ( 0 === strpos( $class, $prefix ) ) {
				require __DIR__ . '/../src/' . substr( $class, strlen( $prefix ) ) . '.php';
			}
		}
	);
}

$url = $argv[1] ?? '';
$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
if ( '' === $url || ! in_array( $scheme, array( 'http', 'https' ), true ) || ! parse_url( $url, PHP_URL_HOST ) ) {
	fwrite( STDERR, "Usage: php examples/read-url.php https://shop.example/product\n" );
	exit( 2 );
}

if ( ! function_exists( 'curl_init' ) ) {
	fwrite( STDERR, "The page could not be downloaded: the curl extension is not available.\n" );
	exit( 1 );
}

$max_bytes = 5 * 1024 * 1024;
$html      = '';
$too_large = false;

$ch = curl_init( $url );
curl_setopt_array(
	$ch,
	array(
		CURLOPT_RETURNTRANSFER => false,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_MAXREDIRS      => 5,
		// Only http and https, also after a redirect.
		CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
		CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
		CURLOPT_CONNECTTIMEOUT => 10,
		CURLOPT_TIMEOUT        => 30,
		CURLOPT_USERAGENT      => 'product-price-reader example',
		CURLOPT_WRITEFUNCTION  => static function ( $ch, $chunk ) use ( &$html, &$too_large, $max_bytes ) {
			if ( strlen( $html ) + strlen( $chunk ) > $max_bytes ) {
				$too_large = true;
				return 0;
			}
			$html .= $chunk;
			return strlen( $chunk );
		},
	)
);

$ok           = curl_exec( $ch );
$status       = (int) curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
$content_type = (string) curl_getinfo( $ch, CURLINFO_CONTENT_TYPE );
$error        = curl_error( $ch );
curl_close( $ch );

if ( $too_large ) {
	fwrite( STDERR, "The page could not be downloaded: it is larger than {$max_bytes} bytes.\n" );
	exit( 1 );
}
if ( false === $ok || $status < 200 || $status >= 300 ) {
	$reason = '' !== $error ? $error : "HTTP {$status}";
	fwrite( STDERR, "The page could not be downloaded: {$reason}\n" );
	exit( 1 );
}

$result = PriceReader::read( $html, array( 'content_type' => $content_type ) );

if ( null === $result->price ) {
	echo "No price found on that page.\n";
	exit( 1 );
}

$stock = null === $result->inStock ? 'unknown' : ( $result->inStock ? 'in stock' : 'out of stock' );
echo 'Price: ' . $result->price . ' ' . ( $result->currency ?? $result->currencyText ?? '' ) . "\n";
echo "Stock: {$stock}\n";
