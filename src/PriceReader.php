<?php
/**
 * The public entry point.
 */

namespace Kiajahan\PriceReader;

use InvalidArgumentException;

/**
 * Reads the price, currency and stock status from the HTML of a product page.
 *
 * It never downloads anything: you pass in the HTML.
 */
final class PriceReader {

	/** Match a variant by words: every word must be in the offer. */
	const MATCH_WORDS = 'words';

	/** Match a variant by its exact SKU, GTIN or MPN. */
	const MATCH_CODE = 'code';

	/**
	 * Read a product page.
	 *
	 * Options:
	 * - variant (string): which variant to read when a page lists several, such as "256GB black" or a SKU.
	 * - match (string): MATCH_WORDS (default) or MATCH_CODE.
	 * - currency (string): prefer offers in this currency when a page lists several. The result
	 *   can still be in another currency, so check it.
	 * - content_type (string): the Content-Type response header, for old pages that name their
	 *   charset only there.
	 *
	 * @param string $html    Page HTML.
	 * @param array  $options Options.
	 * @return Result
	 * @throws InvalidArgumentException For an unknown option or a wrong value.
	 */
	public static function read( string $html, array $options = array() ): Result {
		$known   = array(
			'variant'      => '',
			'match'        => self::MATCH_WORDS,
			'currency'     => '',
			'content_type' => '',
		);
		$unknown = array_diff_key( $options, $known );
		if ( $unknown ) {
			throw new InvalidArgumentException( 'Unknown option: ' . implode( ', ', array_keys( $unknown ) ) );
		}
		$options = array_merge( $known, $options );
		foreach ( $options as $name => $value ) {
			if ( ! is_string( $value ) ) {
				throw new InvalidArgumentException( "Option {$name} must be a string." );
			}
		}
		if ( ! in_array( $options['match'], array( self::MATCH_WORDS, self::MATCH_CODE ), true ) ) {
			throw new InvalidArgumentException( 'Option match must be "words" or "code".' );
		}
		$currency = '';
		if ( '' !== trim( $options['currency'] ) ) {
			$currency = Currency::normalize( $options['currency'] );
			if ( null === $currency ) {
				throw new InvalidArgumentException( 'Option currency is not a currency: ' . $options['currency'] );
			}
		}

		return new Result(
			Extractor::extract(
				Extractor::declare_charset( $html, $options['content_type'] ),
				$options['variant'],
				$currency,
				self::MATCH_CODE === $options['match'] ? 'id' : 'words'
			)
		);
	}

	/**
	 * Read the number in a price written for people, such as "1.299,00 €" or "۱۲٬۵۰۰٬۰۰۰ تومان".
	 *
	 * @param string $text Text.
	 * @return float|null Null when there is no clear number.
	 */
	public static function number( string $text ): ?float {
		return Extractor::normalize_number( $text );
	}
}
