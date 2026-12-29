<?php
/**
 * Currency names, detection and conversion.
 *
 * Taken from the WordPress plugin Rival Price Watch (GPL-2.0-or-later).
 */

namespace Kiajahan\PriceReader;

/**
 * Currencies. Rial and toman convert without a rate (1 toman = 10 rials).
 */
final class Currency {

	/**
	 * Well-known currencies: code => English name.
	 *
	 * IRT (Iranian toman) is not an ISO code, but Iranian shops price in it.
	 *
	 * @return array<string, string>
	 */
	public static function codes() {
		return array(
			'USD' => 'US dollar',
			'EUR' => 'Euro',
			'GBP' => 'British pound',
			'JPY' => 'Japanese yen',
			'CNY' => 'Chinese yuan',
			'CHF' => 'Swiss franc',
			'CAD' => 'Canadian dollar',
			'AUD' => 'Australian dollar',
			'NZD' => 'New Zealand dollar',
			'HKD' => 'Hong Kong dollar',
			'SGD' => 'Singapore dollar',
			'KRW' => 'South Korean won',
			'INR' => 'Indian rupee',
			'PKR' => 'Pakistani rupee',
			'AFN' => 'Afghan afghani',
			'IRR' => 'Iranian rial',
			'IRT' => 'Iranian toman',
			'IQD' => 'Iraqi dinar',
			'AED' => 'UAE dirham',
			'SAR' => 'Saudi riyal',
			'QAR' => 'Qatari riyal',
			'KWD' => 'Kuwaiti dinar',
			'BHD' => 'Bahraini dinar',
			'OMR' => 'Omani rial',
			'TRY' => 'Turkish lira',
			'AZN' => 'Azerbaijani manat',
			'AMD' => 'Armenian dram',
			'GEL' => 'Georgian lari',
			'RUB' => 'Russian ruble',
			'UAH' => 'Ukrainian hryvnia',
			'ILS' => 'Israeli shekel',
			'EGP' => 'Egyptian pound',
			'SEK' => 'Swedish krona',
			'NOK' => 'Norwegian krone',
			'DKK' => 'Danish krone',
			'PLN' => 'Polish zloty',
			'CZK' => 'Czech koruna',
			'HUF' => 'Hungarian forint',
			'MYR' => 'Malaysian ringgit',
			'THB' => 'Thai baht',
			'IDR' => 'Indonesian rupiah',
			'PHP' => 'Philippine peso',
			'BRL' => 'Brazilian real',
			'MXN' => 'Mexican peso',
			'ZAR' => 'South African rand',
			'KES' => 'Kenyan shilling',
			'RON' => 'Romanian leu',
			'MDL' => 'Moldovan leu',
		);
	}

	/**
	 * Turn whatever a page says ("usd", "€", "تومان", "Rial") into a currency code.
	 *
	 * @param string|null $raw Raw currency text.
	 * @return string|null Upper-case code, or null when unknown.
	 */
	public static function normalize( $raw ) {
		if ( null === $raw ) {
			return null;
		}
		$s = trim( (string) $raw );
		if ( '' === $s ) {
			return null;
		}
		// "$" (USD, CAD, AUD, ...) and "¥" (JPY, CNY) alone do not say which currency it is.
		$map = array(
			'US$'    => 'USD',
			'CA$'    => 'CAD',
			'C$'     => 'CAD',
			'A$'     => 'AUD',
			'AU$'    => 'AUD',
			'NZ$'    => 'NZD',
			'HK$'    => 'HKD',
			'S$'     => 'SGD',
			'R$'     => 'BRL',
			'MX$'    => 'MXN',
			'JP¥'    => 'JPY',
			'CN¥'    => 'CNY',
			'€'      => 'EUR',
			'£'      => 'GBP',
			'₹'      => 'INR',
			'₺'      => 'TRY',
			'₽'      => 'RUB',
			'₩'      => 'KRW',
			'₪'      => 'ILS',
			'₴'      => 'UAH',
			'₼'      => 'AZN',
			'₾'      => 'GEL',
			'֏'      => 'AMD',
			'₱'      => 'PHP',
			'฿'      => 'THB',
			// Without mbstring, strtoupper() only uppercases ASCII letters.
			'Zł'     => 'PLN',
			'ZŁ'     => 'PLN',
			'Kč'     => 'CZK',
			'KČ'     => 'CZK',
			'FT'     => 'HUF',
			'TOMAN'  => 'IRT',
			'TOMANS' => 'IRT',
			'TOM'    => 'IRT',
			'تومان'  => 'IRT',
			'ریال'   => 'IRR',
			'RIAL'   => 'IRR',
			'RIALS'  => 'IRR',
			'درهم'   => 'AED',
			'RMB'    => 'CNY',
			'TL'     => 'TRY',
			'KSH'    => 'KES',
		);
		$upper = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $s, 'UTF-8' ) : strtoupper( $s );
		if ( isset( $map[ $upper ] ) ) {
			return $map[ $upper ];
		}
		if ( isset( $map[ $s ] ) ) {
			return $map[ $s ];
		}
		// "lei" looks like a code, but Romania (RON) and Moldova (MDL) both write it.
		if ( 'LEI' === $upper ) {
			return null;
		}
		if ( preg_match( '/^[A-Z]{3}$/', $upper ) ) {
			return $upper;
		}
		return null;
	}

	/**
	 * Convert an amount between currencies.
	 *
	 * @param float       $amount Amount.
	 * @param string|null $from   Source currency (null = already in $to).
	 * @param string      $to     Target currency.
	 * @param array       $rates  code => units of $to per 1 unit of code.
	 * @return float|null Converted amount, or null when no rate is known.
	 */
	public static function convert( $amount, $from, $to, array $rates ) {
		$amount = (float) $amount;
		$from   = $from ? strtoupper( $from ) : $to;
		$to     = strtoupper( $to );
		if ( $from === $to ) {
			return (float) $amount;
		}
		// Rial ⇄ toman needs no rate.
		if ( 'IRR' === $from && 'IRT' === $to ) {
			return $amount / 10;
		}
		if ( 'IRT' === $from && 'IRR' === $to ) {
			return $amount * 10;
		}
		if ( ! empty( $rates[ $from ] ) && $rates[ $from ] > 0 ) {
			return $amount * (float) $rates[ $from ];
		}
		// A rate entered for the other Iranian unit also works.
		if ( 'IRR' === $from && ! empty( $rates['IRT'] ) ) {
			return $amount / 10 * (float) $rates['IRT'];
		}
		if ( 'IRT' === $from && ! empty( $rates['IRR'] ) ) {
			return $amount * 10 * (float) $rates['IRR'];
		}
		return null;
	}
}
