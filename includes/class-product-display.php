<?php
/**
 * Product Display Helpers
 *
 * Formats prices and builds responsive image attributes for the templates.
 *
 * @package ProductsShowcase
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PRODSHOW_Product_Display class
 */
class PRODSHOW_Product_Display {

	/**
	 * Image widths offered to the browser, in pixels.
	 */
	const IMAGE_WIDTHS = array( 300, 450, 600, 900, 1200 );

	/**
	 * Symbols used when PHP's intl extension is missing.
	 */
	const CURRENCY_SYMBOLS = array(
		'USD' => '$',
		'EUR' => '€',
		'GBP' => '£',
		'CAD' => 'CA$',
		'AUD' => 'A$',
		'JPY' => '¥',
		'CNY' => 'CN¥',
		'INR' => '₹',
		'BRL' => 'R$',
		'MXN' => 'MX$',
		'NZD' => 'NZ$',
		'HKD' => 'HK$',
		'KRW' => '₩',
	);

	/**
	 * Currencies without two decimals, used when intl is missing.
	 */
	const CURRENCY_DECIMALS = array(
		'BIF' => 0,
		'CLP' => 0,
		'DJF' => 0,
		'GNF' => 0,
		'ISK' => 0,
		'JPY' => 0,
		'KMF' => 0,
		'KRW' => 0,
		'PYG' => 0,
		'RWF' => 0,
		'UGX' => 0,
		'VND' => 0,
		'VUV' => 0,
		'XAF' => 0,
		'XOF' => 0,
		'XPF' => 0,
		'BHD' => 3,
		'IQD' => 3,
		'JOD' => 3,
		'KWD' => 3,
		'LYD' => 3,
		'OMR' => 3,
		'TND' => 3,
	);

	/**
	 * Format a price in its currency, following the site's language
	 *
	 * @param float|string $amount   Price.
	 * @param string       $currency ISO 4217 currency code.
	 * @return string Formatted price, not escaped.
	 */
	public static function format_price( $amount, $currency ) {
		$amount    = (float) $amount;
		$formatted = false;

		if ( class_exists( 'NumberFormatter' ) ) {
			try {
				$formatter = new NumberFormatter( get_locale(), NumberFormatter::CURRENCY );
				$formatted = $formatter->formatCurrency( $amount, $currency );
			} catch ( Throwable $e ) {
				// PHP 8.4+ throws for a site language it does not know.
				$formatted = false;
			}
		}

		if ( ! is_string( $formatted ) ) {
			$number    = number_format_i18n( $amount, self::CURRENCY_DECIMALS[ $currency ] ?? 2 );
			$symbol    = self::CURRENCY_SYMBOLS[ $currency ] ?? $currency . "\u{00A0}";
			$formatted = $symbol . $number;
		}

		/**
		 * Filter a formatted product price.
		 *
		 * @param string $formatted Formatted price. Escaped by the template.
		 * @param float  $amount    Price.
		 * @param string $currency  ISO 4217 currency code.
		 */
		return apply_filters( 'prodshow_formatted_price', $formatted, $amount, $currency );
	}

	/**
	 * Get the URL of a smaller version of a product image
	 *
	 * @param string $url   Image URL.
	 * @param int    $width Width in pixels. Smaller originals are not enlarged.
	 * @return string Resized URL, or the same URL when Shopify does not serve it.
	 */
	public static function resize_image( $url, $width ) {
		return self::is_resizable( $url ) ? add_query_arg( 'width', (int) $width, $url ) : $url;
	}

	/**
	 * Build a srcset for a product image
	 *
	 * @param string $url Image URL.
	 * @return string The srcset value, empty when Shopify does not serve the image.
	 */
	public static function image_srcset( $url ) {
		if ( ! self::is_resizable( $url ) ) {
			return '';
		}

		$sources = array();
		foreach ( self::IMAGE_WIDTHS as $width ) {
			$sources[] = esc_url_raw( self::resize_image( $url, $width ) ) . " {$width}w";
		}

		return implode( ', ', $sources );
	}

	/**
	 * Build the sizes attribute that matches the card's width in the stylesheet
	 *
	 * @param string $layout       Layout: 'single', 'grid' or 'carousel'.
	 * @param int    $grid_columns Desktop column count of the grid.
	 * @param int    $card_width   Fixed card width in the carousel, 0 for the default.
	 * @param array  $image        Image node, with width and height when known.
	 * @return string
	 */
	public static function image_sizes( $layout, $grid_columns, $card_width, $image ) {
		// Images fill a square, so a landscape image is shown wider than the
		// card and cropped at the sides.
		$ratio = empty( $image['width'] ) || empty( $image['height'] ) ? 1 : max( 1, $image['width'] / $image['height'] );
		$vw    = function ( $width ) use ( $ratio ) {
			return ceil( $width * $ratio ) . 'vw';
		};

		if ( 'single' === $layout ) {
			return '(min-width: 768px) ' . $vw( 30 ) . ', ' . $vw( 90 );
		}

		if ( 'grid' === $layout ) {
			$columns = max( 2, (int) $grid_columns );

			return '(min-width: 1024px) ' . $vw( 100 / $columns ) . ', (min-width: 768px) ' . $vw( 100 / min( 3, $columns ) ) . ', ' . $vw( 50 );
		}

		// The default carousel card is at most 304px wide.
		return ceil( ( $card_width ? (int) $card_width : 304 ) * $ratio ) . 'px';
	}

	/**
	 * Whether Shopify can resize an image through its URL
	 *
	 * @param string $url Image URL.
	 * @return bool
	 */
	private static function is_resizable( $url ) {
		return 'cdn.shopify.com' === wp_parse_url( $url, PHP_URL_HOST )
			|| 0 === strpos( (string) wp_parse_url( $url, PHP_URL_PATH ), '/cdn/shop/' );
	}
}
