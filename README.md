# Product Price Reader

A small PHP library that reads the **price, currency and stock status** from the HTML of a product page.

```php
use Kiajahan\PriceReader\PriceReader;

$result = PriceReader::read( $html );

$result->price;    // 129.99
$result->currency; // "USD"
$result->inStock;  // true, false, or null when the page doesn't say
```

- **You bring the HTML.** The library never downloads anything, so it works with any HTTP client, a queue or saved files.
- **No dependencies.** PHP 7.4 or newer with the standard `dom` and `json` extensions.
- **It would rather say "I don't know" than guess.** A bare `$` could be US, Canadian or Australian dollars, so the currency is `null` and you get the `$` to decide yourself.

## Install

```
composer require kiajahan/product-price-reader
```

## What it reads

In this order, using the first that has a price:

1. schema.org product data in **JSON-LD**, including `@graph`, `AggregateOffer`, `ProductGroup` variants and price specifications
2. **Meta tags**: `product:price:amount` and `og:price:amount`, or `product:sale_price:amount` while the sale runs
3. **Microdata**: `itemprop="price"`

When an offer lists several prices, such as a list price and a sale price, you get the one customers pay now. Small mistakes in JSON-LD, such as a comma too many or a line break inside a text, are repaired; anything worse is skipped.

It does not run JavaScript and does not search the visible text for something that looks like a price. A page with none of the three gives no price.

## Pages with several variants

```php
// By words: every word must be in the offer.
PriceReader::read( $html, array( 'variant' => '256GB black' ) );

// By exact SKU, GTIN or MPN: "ABC" never picks "ABC-XL".
PriceReader::read( $html, array( 'variant' => 'BAG-NAVY', 'match' => PriceReader::MATCH_CODE ) );
```

When the variant isn't on the page, `price` is `null` and `variantFound` is `false`. You never get another variant's price instead.

Without a variant, you get the lowest price that is in stock for the first product on the page.

## Persian shops: toman and rial

Many Iranian shops show prices in toman but label them `IRR` (rial) in their data. One toman is ten rials, so trusting the label gives a price ten times too low. The library looks for the same number in the visible text and reads the unit next to it:

```php
$result->currency;          // "IRT" (toman)
$result->currencyText;      // "IRR", what the data said
$result->currencyCorrected; // true
```

This needs the price to be visible. A sold-out page that hides its price keeps the label from the data, so treat `IRR` with care when `currencyCorrected` is `false`.

Persian and Arabic digits and separators are read too: `PriceReader::number( '۱۲٬۵۰۰٬۰۰۰ تومان' )` is `12500000.0`.

## All results

| Property | Type | |
|---|---|---|
| `price` | float or null | |
| `currency` | string or null | Code such as `EUR`. `IRT` is the Iranian toman. |
| `currencyText` | string or null | What the page's data says, such as `$` |
| `currencyCorrected` | bool | The unit came from the visible text |
| `inStock` | bool or null | Pre-orders and back-orders are `false` |
| `name`, `sku` | string | Empty when unknown |
| `variantFound` | bool or null | Null when it could not be checked |
| `offers` | int | Offers with a price on the page |
| `source` | string | `json-ld`, `meta`, `microdata` or `none` |

`$result->found()` tells you whether there is a price. `toArray()` and `json_encode()` work as well.

## All options

| Option | |
|---|---|
| `variant` | Words or a code, see above |
| `match` | `MATCH_WORDS` (default) or `MATCH_CODE` |
| `currency` | Prefer offers in this currency. The result can still be in another one, so check it. |
| `content_type` | The `Content-Type` response header, for old pages that name their charset only there |

`Currency::convert()` converts with rates you supply. Rial to toman needs no rate.

## Command

```
vendor/bin/product-price-reader page.html
curl -s https://shop.example/product | vendor/bin/product-price-reader --variant="256GB black" -
```

It prints JSON. The exit code is 0 when a price was found, 1 when not, and 2 for wrong use.

If you download pages, follow each site's terms and its robots.txt, and don't send many requests.

## Other libraries

- [givetwice/product-info-fetcher](https://packagist.org/packages/givetwice/product-info-fetcher) downloads the page for you and also reads the description and images. It needs PHP 8.4.
- [brick/structured-data](https://packagist.org/packages/brick/structured-data) reads any schema.org data, not only products.

## Contributing

A page that is read wrongly is the most useful thing you can report. See [CONTRIBUTING.md](CONTRIBUTING.md). You can write in English or Persian.

## Credits

The code comes from the WordPress plugin [Rival Price Watch](https://github.com/kiajahan/rival-price-watch). [Bernardo Carvajal](https://github.com/BernardoCarvajal) added nine of the currency symbols there.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
