# Product Price Reader

[![Latest release](https://img.shields.io/github/v/release/kiajahan/product-price-reader)](https://github.com/kiajahan/product-price-reader/releases/latest)
[![Tests](https://github.com/kiajahan/product-price-reader/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/kiajahan/product-price-reader/actions/workflows/tests.yml)
[![Packagist](https://img.shields.io/packagist/v/kiajahan/product-price-reader)](https://packagist.org/packages/kiajahan/product-price-reader)
[![License GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)

Read the **price, currency and availability** from product HTML. Supply a saved page or the response from your own HTTP client. The library makes no network requests and handles Persian digits, rial and toman.

[Install](#install) · [Variants](#pages-with-several-variants) · [Result fields](#all-results) · [Command line](#command)

![Two HTML price tags produce a price of 129.99 USD. Availability is unknown because the page provides no stock information.](.github/media/demo.gif)

## Install

Use PHP 7.4+ with the `dom`, `json` and `libxml` extensions. No third-party PHP packages are required.

```sh
composer require kiajahan/product-price-reader
```

## Read a price

Save this as `example.php` beside your `vendor` directory and run `php example.php`.

```php
<?php
use Kiajahan\PriceReader\PriceReader;

require __DIR__ . '/vendor/autoload.php';

$html = '<meta property="product:price:amount" content="129.99">
         <meta property="product:price:currency" content="USD">';

$result = PriceReader::read( $html );
var_dump( $result->price, $result->currency, $result->inStock );
```

The result is `129.99`, `"USD"` and `null`. A missing stock status means availability is unknown.

### Known and unknown currencies

`currency` is a code only when the page is clear. `currencyText` always keeps what the page's data says, in capital letters.

| In the data | `currency` | Why |
|---|---|---|
| `usd`, `€`, `KSh` | `USD`, `EUR`, `KES` | A code, or a sign that means one currency |
| `$`, `¥`, `lei` | `null` | Several currencies use it. `lei` is Romanian (`RON`) or Moldovan (`MDL`). |
| nothing | `null`, and `currencyText` is `null` too | The page does not say. If toman or rial is printed next to the price, you get that. |

Any other three letters are passed on as a code, so check `currency` against `Currency::codes()` if you need one from the list. When it is `null`, ask the user or use what you know about the shop.

## What it reads

In this order, using the first that has a price:

| | Format | Price from | Also reads | Several variants |
|---|---|---|---|---|
| 1 | **JSON-LD** (schema.org) | `Offer`, `AggregateOffer` and price specifications, also inside `@graph` | Currency, stock, name, SKU | Yes, also in a `ProductGroup` |
| 2 | **Meta tags** | `product:price:amount` and `og:price:amount`, or `product:sale_price:amount` while the sale runs | Currency, stock | No |
| 3 | **Microdata** (schema.org) | `itemprop="price"` | Currency, stock, name, SKU | Yes |

When an offer lists several prices, such as a list price and a sale price, you get the one customers pay now. Small mistakes in JSON-LD, such as a comma too many or a line break inside a text, are repaired; anything worse is skipped.

It does not search the visible text for something that looks like a price. A page with none of the three gives no price.

### Pages built with JavaScript

The library reads the HTML you give it and does not run JavaScript. Some shops send an almost empty page and fill in the price in the browser. For those you get `price` `null` and `source` `none`.

To see which kind a page is, open **View page source** in your browser (not the inspector, which shows the finished page) and search for `application/ld+json` or `price:amount`. If the data is missing there, pass in HTML that a headless browser saved after the page had loaded, or use the shop's own product feed or API if it offers one.

## Unclear and unavailable products

**Discontinued or sold out.** Pages often keep the last price, so check `inStock` before you use it.

```php
$html = '<script type="application/ld+json">{"@type":"Product","name":"Old lamp","offers":{"@type":"Offer",
  "price":"64.00","priceCurrency":"EUR","availability":"https://schema.org/Discontinued"}}</script>';
$result = PriceReader::read( $html );
$result->price;   // 64.0, the price on the page
$result->inStock; // false: nobody can buy it for that now
```

**No price on the page.** You get `null`, never 0.

```php
$html = '<script type="application/ld+json">{"@type":"Product","name":"Desk lamp","offers":{"@type":"Offer",
  "availability":"https://schema.org/OutOfStock"}}</script>';
$result = PriceReader::read( $html );
$result->found(); // false
$result->price;   // null
```

**A currency that could be two.** The price is read, but the currency is left to you.

```php
$html = '<script type="application/ld+json">{"@type":"Product","name":"Desk lamp","offers":{"@type":"Offer",
  "price":"250","priceCurrency":"lei"}}</script>';
$result = PriceReader::read( $html );
$result->price;        // 250.0
$result->currency;     // null: Romania (RON) or Moldova (MDL)?
$result->currencyText; // "LEI"
```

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

To start from a web address instead of a saved page, see [examples/read-url.php](examples/read-url.php): it downloads the page with curl (http and https only, with a time and size limit) and prints the price, currency and stock status.

## Speed

`php tools/benchmark.php` times invented pages, so you can repeat it. On a laptop (Intel Core Ultra 7 155H, Windows 11, PHP 8.5):

| Page | Middle time |
|---|---|
| JSON-LD, 100 KB | 0.2 ms |
| JSON-LD, 1 MB | 2.2 ms |
| JSON-LD with 100 variants, 100 KB | 0.9 ms |
| Meta tags, 100 KB | 4.0 ms |
| Microdata, 100 KB | 4.7 ms |

Downloading the page takes far longer than reading it.

## Other libraries

- [givetwice/product-info-fetcher](https://packagist.org/packages/givetwice/product-info-fetcher) downloads the page for you and also reads the description and images. It needs PHP 8.4.
- [brick/structured-data](https://packagist.org/packages/brick/structured-data) reads any schema.org data, not only products.

## Run the tests

From a checkout of this repository, run `composer test` to check price extraction, currency handling and the public API. The [contributing guide](CONTRIBUTING.md#tests) also lists the individual PHP commands.

## Contributing

A page that is read wrongly is the most useful thing you can report. See [CONTRIBUTING.md](CONTRIBUTING.md). You can write in English or Persian.

## Related projects

- [Rival Price Watch](https://github.com/kiajahan/rival-price-watch): a WordPress plugin that tracks competitor prices for WooCommerce products.
- [Catalog Checkup](https://github.com/kiajahan/catalog-checkup): a WordPress plugin that finds WooCommerce products customers cannot buy.

What changed in each version: [CHANGELOG.md](CHANGELOG.md).

## Credits

The code comes from the WordPress plugin [Rival Price Watch](https://github.com/kiajahan/rival-price-watch). [Bernardo Carvajal](https://github.com/BernardoCarvajal) added nine of the currency symbols there.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
