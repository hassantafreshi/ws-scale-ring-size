<?php
/**
 * Ring size systems and conversions.
 *
 * Every conversion is driven by the inner circumference in millimetres, which is
 * also the ISO 8653 / EU size number and the number used across Iran.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Size-system catalogue and converters.
 */
class SRSZ_Sizes {

	/**
	 * Supported systems, keyed by slug.
	 *
	 * @return array<string,string>
	 */
	public static function systems() {
		return array(
			'iso' => __( 'ISO / EU / Iran (circumference in mm)', 'ws-scale-ring-size' ),
			'us'  => __( 'US / Canada', 'ws-scale-ring-size' ),
			'uk'  => __( 'UK / Australia', 'ws-scale-ring-size' ),
			'jp'  => __( 'Japan / China', 'ws-scale-ring-size' ),
			'ch'  => __( 'Switzerland', 'ws-scale-ring-size' ),
		);
	}

	/**
	 * Short column labels used in the conversion table.
	 *
	 * @return array<string,string>
	 */
	public static function short_labels() {
		return array(
			'iso' => __( 'Size (ISO)', 'ws-scale-ring-size' ),
			'us'  => __( 'US', 'ws-scale-ring-size' ),
			'uk'  => __( 'UK', 'ws-scale-ring-size' ),
			'jp'  => __( 'JP', 'ws-scale-ring-size' ),
			'ch'  => __( 'CH', 'ws-scale-ring-size' ),
		);
	}

	/**
	 * UK / Australia letter sizes mapped to inner circumference in millimetres.
	 *
	 * @return array<string,float>
	 */
	public static function uk_table() {
		return array(
			'A'  => 37.8,
			'B'  => 39.1,
			'C'  => 40.4,
			'D'  => 41.7,
			'E'  => 42.9,
			'F'  => 44.2,
			'G'  => 45.5,
			'H'  => 46.8,
			'I'  => 48.0,
			'J'  => 48.7,
			'K'  => 50.0,
			'L'  => 51.2,
			'M'  => 52.5,
			'N'  => 53.8,
			'O'  => 55.1,
			'P'  => 56.3,
			'Q'  => 57.6,
			'R'  => 58.9,
			'S'  => 60.2,
			'T'  => 61.4,
			'U'  => 62.7,
			'V'  => 64.0,
			'W'  => 65.3,
			'X'  => 66.6,
			'Y'  => 67.8,
			'Z'  => 69.1,
			'Z+' => 70.4,
		);
	}

	/**
	 * Converts a circumference to every supported system.
	 *
	 * Values are returned as display strings; the caller localises the digits.
	 *
	 * @param float $mm Inner circumference in millimetres.
	 * @return array<string,string>
	 */
	public static function convert( $mm ) {
		$mm       = (float) $mm;
		$diameter = $mm / M_PI;

		return array(
			'iso' => (string) (int) round( $mm ),
			'us'  => self::format_half( ( $diameter - 11.63 ) / 0.8128 ),
			'uk'  => self::uk_letter( $mm ),
			'jp'  => (string) (int) max( 1, round( ( $diameter - 13.0 ) * 3.0 + 1.0 ) ),
			'ch'  => (string) (int) max( 0, round( ( $mm - 39.8 ) * 4.0 ) ),
		);
	}

	/**
	 * Rounds to the nearest quarter and trims trailing zeros, as US sizes are sold.
	 *
	 * @param float $value Raw US size.
	 * @return string
	 */
	protected static function format_half( $value ) {
		$value = round( $value * 4 ) / 4;

		if ( $value < 0.25 ) {
			$value = 0.25;
		}

		$text = number_format( $value, 2, '.', '' );
		$text = rtrim( rtrim( $text, '0' ), '.' );

		return '' === $text ? '0' : $text;
	}

	/**
	 * Finds the closest UK letter for a circumference.
	 *
	 * @param float $mm Inner circumference in millimetres.
	 * @return string
	 */
	protected static function uk_letter( $mm ) {
		$best     = '';
		$distance = PHP_INT_MAX;

		foreach ( self::uk_table() as $letter => $value ) {
			$delta = abs( $value - $mm );

			if ( $delta < $distance ) {
				$distance = $delta;
				$best     = $letter;
			}
		}

		return $best;
	}

	/**
	 * Builds the rows of the conversion table.
	 *
	 * @param float $min  Lowest circumference.
	 * @param float $max  Highest circumference.
	 * @param float $step Increment.
	 * @return array<int,array<string,mixed>>
	 */
	public static function table_rows( $min, $max, $step ) {
		$min  = (float) $min;
		$max  = (float) $max;
		$step = max( 0.5, (float) $step );
		$rows = array();

		for ( $mm = $min; $mm <= $max + 0.0001; $mm += $step ) {
			$value = round( $mm, 2 );

			$rows[] = array(
				'mm'       => $value,
				'diameter' => round( $value / M_PI, 1 ),
				'systems'  => self::convert( $value ),
			);

			if ( count( $rows ) > 200 ) {
				break;
			}
		}

		return $rows;
	}
}
