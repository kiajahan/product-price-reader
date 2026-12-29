# Changelog

## 0.1.3 (29 December 2026)

- Fixed: `KSh` is read as `KES` (Kenyan shilling). It was returned as `KSH`, which does not exist.
- Fixed: `lei` gives `null` as the currency, because Romania (`RON`) and Moldova (`MDL`) both use it. It was returned as `LEI`. `currencyText` still holds the text.
- Added: `KES`, `RON` and `MDL` in `Currency::codes()`.
- `lei` is no longer accepted as the `currency` option. Use `RON` or `MDL`.
- Documentation: supported formats, unclear and unavailable products, JavaScript pages and speed.

## 0.1.2 (29 December 2026)

- Fixed: when a page gave its price only in meta tags and listed a lower `product:sale_price:amount` too, `price` was the old one. Now you get the sale price while the sale runs. If it is not clear that customers pay it now, you still get the normal price.

## 0.1.1 (28 December 2026)

- Fixed: when an offer listed the old price (`ListPrice`, `RegularPrice`, `MSRP`, `SRP`) before the sale price, `price` was the old one.
- Improved: JSON-LD with a comma too many, a line break inside a text, or comment marks around it is repaired.

## 0.1.0 (27 December 2026)

- First release.
