<?php
/**
 * How long does reading a page take? Uses invented pages made here, so anyone can repeat it.
 *
 *   php tools/benchmark.php
 */

use Kiajahan\PriceReader\PriceReader;

require __DIR__ . '/../tests/bootstrap.php';

/**
 * A page of about the given size with this text in its head and one price in its body.
 *
 * @param string $head Product data.
 * @param string $body Extra HTML in the body.
 * @param int    $kb   Size to fill up to.
 * @return string
 */
function bench_page( $head, $body, $kb ) {
	$row  = "<div class=\"card\"><a href=\"https://shop.example/item\"><span>Another invented product</span></a><p>Some text about it.</p></div>\n";
	$html = "<!doctype html><html><head><title>Desk lamp</title>{$head}</head><body>{$body}";
	return $html . str_repeat( $row, max( 0, (int) ceil( ( $kb * 1024 - strlen( $html ) ) / strlen( $row ) ) ) ) . '</body></html>';
}

$offer    = array( '@type' => 'Offer', 'price' => '64.00', 'priceCurrency' => 'EUR', 'availability' => 'https://schema.org/InStock' );
$json     = static function ( array $data ) {
	return '<script type="application/ld+json">' . json_encode( array( '@context' => 'https://schema.org' ) + $data ) . '</script>';
};
$variants = array();
for ( $i = 1; $i <= 100; $i++ ) {
	$variants[] = array( '@type' => 'Product', 'name' => "Desk lamp, version {$i}", 'sku' => "LAMP-{$i}", 'offers' => array( 'price' => (string) ( 50 + $i ) ) + $offer );
}
$micro = '<div itemscope itemtype="https://schema.org/Product"><span itemprop="name">Desk lamp</span><div itemprop="offers" itemscope itemtype="https://schema.org/Offer"><meta itemprop="priceCurrency" content="EUR"><span itemprop="price" content="64.00">64</span></div></div>';
$one   = $json( array( '@type' => 'Product', 'name' => 'Desk lamp', 'offers' => $offer ) );
$group = $json( array( '@type' => 'ProductGroup', 'name' => 'Desk lamp', 'hasVariant' => $variants ) );
$meta  = '<meta property="product:price:amount" content="64.00"><meta property="product:price:currency" content="EUR">';

$pages = array(
	array( 'JSON-LD, 100 KB', bench_page( $one, '', 100 ), array(), 64.0 ),
	array( 'JSON-LD, 1 MB', bench_page( $one, '', 1024 ), array(), 64.0 ),
	array( 'JSON-LD, 100 variants, 100 KB', bench_page( $group, '', 100 ), array( 'variant' => 'LAMP-70', 'match' => PriceReader::MATCH_CODE ), 120.0 ),
	array( 'Meta tags, 100 KB', bench_page( $meta, '', 100 ), array(), 64.0 ),
	array( 'Microdata, 100 KB', bench_page( '', $micro, 100 ), array(), 64.0 ),
	array( 'No price, 100 KB', bench_page( '', '', 100 ), array(), null ),
);

echo 'PHP ' . PHP_VERSION . ' on ' . PHP_OS_FAMILY . "\n\n| Page | Middle time | Pages a second |\n|---|---|---|\n";
foreach ( $pages as list( $label, $html, $options, $want ) ) {
	$times = array();
	$until = microtime( true ) + 2;
	do {
		$start   = hrtime( true );
		$result  = PriceReader::read( $html, $options );
		$times[] = ( hrtime( true ) - $start ) / 1e6;
	} while ( microtime( true ) < $until || count( $times ) < 5 );
	if ( $want !== $result->price ) {
		fwrite( STDERR, "Wrong price for {$label}\n" );
		exit( 1 );
	}
	sort( $times );
	$middle = $times[ (int) ( count( $times ) / 2 ) ];
	printf( "| %s | %.1f ms | %s |\n", $label, $middle, number_format( 1000 / $middle ) );
}
