<?php
/**
 * A price table: widths across, heights down.
 *
 * @package Widthwise
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads, checks and looks up a price table.
 */
class Widthwise_Table {

	const META_ENABLED = '_widthwise_enabled';
	const META_TABLE   = '_widthwise_table';
	const META_SOURCE  = '_widthwise_source';
	const META_UNIT    = '_widthwise_unit';
	const META_STEP    = '_widthwise_step';
	const META_MIN_W   = '_widthwise_min_width';
	const META_MIN_H   = '_widthwise_min_height';
	const UNITS        = array( 'mm', 'cm', 'm', 'in', 'ft' );

	/**
	 * Widths in ascending order.
	 *
	 * @var float[]
	 */
	public $widths = array();

	/**
	 * Heights in ascending order.
	 *
	 * @var float[]
	 */
	public $heights = array();

	/**
	 * Prices by height index, then width index. Null where a size is not offered.
	 *
	 * @var array<int, array<int, float|null>>
	 */
	public $prices = array();

	/**
	 * Unit of both dimensions.
	 *
	 * @var string
	 */
	public $unit = 'cm';

	/**
	 * Precision customers may enter. 0 allows anything.
	 *
	 * @var float
	 */
	public $step = 0.0;

	/**
	 * Smallest width.
	 *
	 * @var float
	 */
	public $min_width = 0.0;

	/**
	 * Smallest height.
	 *
	 * @var float
	 */
	public $min_height = 0.0;

	/**
	 * The table of a product, or null if it has none.
	 *
	 * @param WC_Product|false|null $product Product.
	 */
	public static function of( $product ): ?self {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) || 'yes' !== $product->get_meta( self::META_ENABLED ) ) {
			return null;
		}

		$data = $product->get_meta( self::META_TABLE );

		if ( ! is_array( $data ) || empty( $data['widths'] ) || empty( $data['heights'] ) || empty( $data['prices'] ) ) {
			return null;
		}

		$table             = new self();
		$table->widths     = $data['widths'];
		$table->heights    = $data['heights'];
		$table->prices     = $data['prices'];
		$unit              = $product->get_meta( self::META_UNIT );
		$table->unit       = in_array( $unit, self::UNITS, true ) ? $unit : 'cm';
		$table->step       = max( 0.0, (float) $product->get_meta( self::META_STEP ) );
		$table->min_width  = max( 0.0, (float) $product->get_meta( self::META_MIN_W ) );
		$table->min_height = max( 0.0, (float) $product->get_meta( self::META_MIN_H ) );

		return $table;
	}

	/**
	 * Cleans pasted text but keeps its tabs and line breaks.
	 *
	 * @param mixed $source Pasted text.
	 */
	public static function clean( $source ): string {
		if ( ! is_string( $source ) ) {
			return '';
		}

		$lines = array_map(
			static fn( $line ) => implode( "\t", array_map( 'sanitize_text_field', explode( "\t", $line ) ) ),
			preg_split( '/\R/', $source )
		);

		return implode( "\n", $lines );
	}

	/**
	 * Reads a table pasted from a spreadsheet. Columns are split by tabs, semicolons or pipes.
	 *
	 * @param string $source Pasted text.
	 * @return array{widths: float[], heights: float[], prices: array}|WP_Error
	 */
	public static function parse( string $source ) {
		$lines = array_values( array_filter( preg_split( '/\R/', $source ), static fn( $line ) => '' !== trim( $line, " \t;|" ) ) );

		if ( count( $lines ) < 2 ) {
			return new WP_Error( 'widthwise_empty', __( 'The price table needs a row of widths and at least one row of prices.', 'widthwise-price-table-for-woocommerce' ) );
		}

		$separator = false !== strpos( $lines[0], "\t" ) ? "\t" : ( false !== strpos( $lines[0], ';' ) ? ';' : '|' );
		$rows      = array_map( static fn( $line ) => array_map( 'trim', explode( $separator, $line ) ), $lines );
		$widths    = array();
		$columns   = max( array_map( array( self::class, 'filled' ), array_slice( $rows, 1 ) ) );

		// A number in the corner means that the empty first cell got lost, which would shift every price.
		if ( preg_match( '/^[\d.,]+$/', $rows[0][0] ) ) {
			if ( self::filled( $rows[0] ) >= $columns ) {
				return new WP_Error( 'widthwise_corner', __( 'Leave the first cell of the price table empty. The widths start in the second column.', 'widthwise-price-table-for-woocommerce' ) );
			}

			array_unshift( $rows[0], '' );
		}

		if ( $columns > self::filled( $rows[0] ) ) {
			return new WP_Error( 'widthwise_columns', __( 'The price table has a column of prices without a width.', 'widthwise-price-table-for-woocommerce' ) );
		}

		foreach ( array_slice( $rows[0], 1, null, true ) as $column => $cell ) {
			if ( '' === $cell ) {
				continue;
			}

			$number = self::number( $cell );

			if ( null === $number || $number <= 0 ) {
				/* translators: %s: content of a table cell */
				return new WP_Error( 'widthwise_width', sprintf( __( 'The first row must hold widths, but “%s” is not a size.', 'widthwise-price-table-for-woocommerce' ), $cell ) );
			}

			$widths[ $column ] = $number;
		}

		if ( ! $widths ) {
			return new WP_Error( 'widthwise_width', __( 'The first row holds no widths. Leave its first cell empty and separate the columns with tabs or semicolons.', 'widthwise-price-table-for-woocommerce' ) );
		}

		$heights = array();
		$cells   = array();

		foreach ( array_slice( $rows, 1 ) as $index => $row ) {
			$height = self::number( $row[0] );

			if ( null === $height || $height <= 0 ) {
				/* translators: 1: row number, 2: content of a table cell */
				return new WP_Error( 'widthwise_height', sprintf( __( 'Row %1$d must start with a height, but “%2$s” is not a size.', 'widthwise-price-table-for-woocommerce' ), $index + 2, $row[0] ) );
			}

			$heights[ $index ] = $height;

			foreach ( $widths as $column => $width ) {
				$cell  = $row[ $column ] ?? '';
				$price = '' === $cell || '-' === $cell ? null : self::number( $cell );

				if ( null === $price && '' !== $cell && '-' !== $cell || null !== $price && $price < 0 ) {
					/* translators: 1: row number, 2: content of a table cell */
					return new WP_Error( 'widthwise_price', sprintf( __( 'Row %1$d holds “%2$s”, which is not a price.', 'widthwise-price-table-for-woocommerce' ), $index + 2, $cell ) );
				}

				$cells[ $index ][ $column ] = $price;
			}
		}

		if ( count( array_unique( $widths ) ) < count( $widths ) || count( array_unique( $heights ) ) < count( $heights ) ) {
			return new WP_Error( 'widthwise_twice', __( 'A width or a height appears twice in the price table.', 'widthwise-price-table-for-woocommerce' ) );
		}

		asort( $widths );
		asort( $heights );

		$prices = array();

		foreach ( array_keys( $heights ) as $index ) {
			$prices[] = array_map( static fn( $column ) => $cells[ $index ][ $column ], array_keys( $widths ) );
		}

		if ( ! array_filter( array_merge( ...$prices ), static fn( $price ) => null !== $price ) ) {
			return new WP_Error( 'widthwise_prices', __( 'The price table holds no prices.', 'widthwise-price-table-for-woocommerce' ) );
		}

		return array(
			'widths'  => array_values( $widths ),
			'heights' => array_values( $heights ),
			'prices'  => $prices,
		);
	}

	/**
	 * Counts the cells of a row up to the last one that is filled in.
	 *
	 * @param string[] $row Cells.
	 */
	private static function filled( array $row ): int {
		$filled = array_keys( array_filter( $row, static fn( $cell ) => '' !== $cell ) );

		return $filled ? end( $filled ) + 1 : 0;
	}

	/**
	 * Reads a number the way people and spreadsheets write it: 1234.5, 1.234,50 or € 1,234.50.
	 *
	 * @param string $text Text.
	 */
	public static function number( string $text ): ?float {
		$text = preg_replace( '/[^\d.,\-]/u', '', $text );

		if ( false !== strpos( $text, ',' ) && false !== strpos( $text, '.' ) ) {
			$decimal = strrpos( $text, ',' ) > strrpos( $text, '.' ) ? ',' : '.';
			$text    = str_replace( ',' === $decimal ? '.' : ',', '', $text );
		}

		// With one kind of separator, "1,234" is a thousand in shops that write decimals with a point, and the other way round.
		$thousands = ',' === wc_get_price_decimal_separator() ? '\.' : ',';

		if ( preg_match( '/^-?[1-9]\d{0,2}(' . $thousands . '\d{3})+$/', $text ) ) {
			$text = str_replace( array( ',', '.' ), '', $text );
		}

		$text = str_replace( ',', '.', $text );

		return is_numeric( $text ) ? (float) $text : null;
	}

	/**
	 * The price of a size: the next larger width and height of the table. Null if the size is not offered.
	 *
	 * @param float $width  Width.
	 * @param float $height Height.
	 */
	public function price( float $width, float $height ): ?float {
		if ( $width <= 0 || $height <= 0 || $width < $this->min_width || $height < $this->min_height || ! $this->fits_step( $width ) || ! $this->fits_step( $height ) ) {
			return null;
		}

		$column = self::next_index( $this->widths, $width );
		$row    = self::next_index( $this->heights, $height );

		return null === $column || null === $row ? null : $this->prices[ $row ][ $column ];
	}

	/**
	 * The lowest price in the table.
	 */
	public function lowest(): float {
		return (float) min( array_filter( array_merge( ...$this->prices ), static fn( $price ) => null !== $price ) );
	}

	/**
	 * Whether a size has the allowed precision.
	 *
	 * @param float $size Size.
	 */
	protected function fits_step( float $size ): bool {
		return $this->step <= 0 || abs( $size / $this->step - round( $size / $this->step ) ) < 0.0001;
	}

	/**
	 * Index of the first size that is large enough.
	 *
	 * @param float[] $sizes Ascending sizes.
	 * @param float   $size  Wanted size.
	 */
	protected static function next_index( array $sizes, float $size ): ?int {
		foreach ( $sizes as $index => $candidate ) {
			if ( $candidate >= $size - 0.00001 ) {
				return $index;
			}
		}

		return null;
	}
}
