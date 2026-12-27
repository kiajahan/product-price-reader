<?php
/**
 * What was read from a page.
 */

namespace Kiajahan\PriceReader;

use JsonSerializable;

/**
 * Result of PriceReader::read(). Every property is always set.
 */
final class Result implements JsonSerializable {

	/** @var float|null The price, or null when none was found. */
	public $price;

	/** @var string|null Currency code such as "EUR". "IRT" is the Iranian toman. Null when the page does not make it clear, for example a bare "$". */
	public $currency;

	/** @var string|null What the page's data says the currency is, in capitals, such as "$" or "USD". */
	public $currencyText;

	/** @var bool True when the currency was taken from the visible text, because the page's data said rial (or nothing) while customers see toman, or the other way round. */
	public $currencyCorrected;

	/** @var bool|null True in stock, false not in stock, null when the page does not say. */
	public $inStock;

	/** @var string Product name, or "". */
	public $name;

	/** @var string SKU, or the GTIN or MPN when there is no SKU, or "". */
	public $sku;

	/** @var bool|null Was the requested variant found? Null when none was asked for, or the page has nothing to check it against. */
	public $variantFound;

	/** @var int How many offers with a price the page lists. */
	public $offers;

	/** @var string Where the price was read: "json-ld", "meta", "microdata" or "none". */
	public $source;

	/**
	 * @internal Made by PriceReader.
	 *
	 * @param array $r Result of Extractor::extract().
	 */
	public function __construct( array $r ) {
		$source                  = explode( '+', $r['source'] );
		$this->price             = $r['price'];
		$this->currency          = Currency::normalize( $r['currency'] );
		$this->currencyText      = $r['currency_text'];
		$this->currencyCorrected = in_array( 'unit-from-page', $source, true );
		$this->inStock           = $r['in_stock'];
		$this->name              = $r['name'];
		$this->sku               = $r['sku'];
		$this->variantFound      = $r['matched'];
		$this->offers            = $r['candidates'];
		$this->source            = $source[0];
	}

	/**
	 * Was a price found?
	 */
	public function found(): bool {
		return null !== $this->price;
	}

	/**
	 * All values as an array.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return get_object_vars( $this );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function jsonSerialize(): array {
		return $this->toArray();
	}
}
