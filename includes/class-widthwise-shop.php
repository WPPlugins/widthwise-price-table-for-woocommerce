<?php
/**
 * Product page, cart and order.
 *
 * @package Widthwise
 */

defined( 'ABSPATH' ) || exit;

/**
 * Asks for the size and charges the price of the table.
 */
class Widthwise_Shop {

	const KEY = 'widthwise';

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'show_fields' ) );
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 10, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'supports' ), 10, 3 );
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'add_to_cart_url' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'add_to_cart_text' ), 10, 2 );
		add_filter( 'woocommerce_product_has_options', array( $this, 'has_options' ), 10, 2 );

		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 10, 6 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_prices' ) );
		add_action( 'woocommerce_check_cart_items', array( $this, 'check_cart' ) );
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_order_item_meta' ), 10, 3 );
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'order_again' ), 10, 2 );
		add_filter( 'woocommerce_hidden_order_itemmeta', static fn( $keys ) => array_merge( $keys, array( '_widthwise_width', '_widthwise_height' ) ) );
	}

	/**
	 * Shows the two fields above the button.
	 */
	public function show_fields(): void {
		global $product;

		$table = Widthwise_Table::of( $product );

		if ( ! $table ) {
			return;
		}

		wp_enqueue_style( 'widthwise', plugins_url( 'assets/widthwise.css', WIDTHWISE_FILE ), array(), WIDTHWISE_VERSION );
		wp_enqueue_script( 'widthwise', plugins_url( 'assets/widthwise.js', WIDTHWISE_FILE ), array(), WIDTHWISE_VERSION, true );

		$prices = array_map(
			static fn( $row ) => array_map(
				static fn( $price ) => null === $price ? null : self::plain_price( wc_get_price_to_display( $product, array( 'price' => $price ) ) ),
				$row
			),
			$table->prices
		);
		$config = array(
			'widths'  => $table->widths,
			'heights' => $table->heights,
			'prices'  => $prices,
			'step'    => $table->step,
			'text'    => array(
				'enter'   => __( 'Enter a width and a height to see the price.', 'widthwise-price-table-for-woocommerce' ),
				'invalid' => __( 'Please check the marked sizes.', 'widthwise-price-table-for-woocommerce' ),
				'none'    => __( 'We do not make this size. Please try a smaller one.', 'widthwise-price-table-for-woocommerce' ),
			),
		);
		$fields = array(
			'width'  => array( __( 'Width', 'widthwise-price-table-for-woocommerce' ), $table->min_width, max( $table->widths ) ),
			'height' => array( __( 'Height', 'widthwise-price-table-for-woocommerce' ), $table->min_height, max( $table->heights ) ),
		);

		echo '<div class="widthwise" data-widthwise="' . esc_attr( wp_json_encode( $config ) ) . '"><div class="widthwise-fields">';

		foreach ( $fields as $name => list( $label, $min, $max ) ) {
			$id    = 'widthwise-' . $name . '-' . $product->get_id();
			$value = self::requested( $name );
			$hint  = $min > 0
				/* translators: 1: smallest size, 2: largest size, 3: unit */
				? sprintf( __( '%1$s to %2$s %3$s', 'widthwise-price-table-for-woocommerce' ), wc_format_localized_decimal( $min ), wc_format_localized_decimal( $max ), $table->unit )
				/* translators: 1: largest size, 2: unit */
				: sprintf( __( 'Up to %1$s %2$s', 'widthwise-price-table-for-woocommerce' ), wc_format_localized_decimal( $max ), $table->unit );

			printf(
				'<p class="widthwise-field"><label for="%1$s">%2$s (%3$s)</label><input type="number" inputmode="decimal" id="%1$s" name="widthwise_%4$s" value="%5$s" min="%6$s" max="%7$s" step="any" required data-share-param aria-describedby="%1$s-hint"><small id="%1$s-hint">%8$s</small></p>',
				esc_attr( $id ),
				esc_html( $label ),
				esc_html( $table->unit ),
				esc_attr( $name ),
				esc_attr( null === $value ? '' : (string) $value ),
				esc_attr( (string) $min ),
				esc_attr( (string) $max ),
				esc_html( $hint )
			);
		}

		echo '</div><p class="widthwise-result" role="status"></p></div>';
	}

	/**
	 * "From" price in lists and on the product page.
	 *
	 * @param string     $html    Price.
	 * @param WC_Product $product Product.
	 */
	public function price_html( $html, $product ) {
		$table = Widthwise_Table::of( $product );

		if ( ! $table ) {
			return $html;
		}

		$price = wc_price( wc_get_price_to_display( $product, array( 'price' => $table->lowest() ) ) ) . $product->get_price_suffix();

		/* translators: %s: lowest price */
		return sprintf( __( 'From %s', 'widthwise-price-table-for-woocommerce' ), $price );
	}

	/**
	 * Lists cannot add the product to the cart, since the size is missing there.
	 *
	 * @param bool       $supports Supported.
	 * @param string     $feature  Feature.
	 * @param WC_Product $product  Product.
	 */
	public function supports( $supports, $feature, $product ) {
		return 'ajax_add_to_cart' === $feature && Widthwise_Table::of( $product ) ? false : $supports;
	}

	/**
	 * Links lists to the product page.
	 *
	 * @param string     $url     Address.
	 * @param WC_Product $product Product.
	 */
	public function add_to_cart_url( $url, $product ) {
		return Widthwise_Table::of( $product ) ? $product->get_permalink() : $url;
	}

	/**
	 * Button text in lists.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 */
	public function add_to_cart_text( $text, $product ) {
		return Widthwise_Table::of( $product ) ? __( 'Choose size', 'widthwise-price-table-for-woocommerce' ) : $text;
	}

	/**
	 * Tells block lists that the product has to be opened first.
	 *
	 * @param bool       $has_options Has options.
	 * @param WC_Product $product     Product.
	 */
	public function has_options( $has_options, $product ) {
		return Widthwise_Table::of( $product ) ? true : $has_options;
	}

	/**
	 * Refuses sizes the table does not offer.
	 *
	 * @param bool  $passed         Valid so far.
	 * @param int   $product_id     Product.
	 * @param int   $quantity       Quantity.
	 * @param int   $variation_id   Variation.
	 * @param array $variations     Attributes.
	 * @param array $cart_item_data Data of an order that is placed again.
	 */
	public function validate( $passed, $product_id, $quantity = 1, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
		$table = Widthwise_Table::of( wc_get_product( $product_id ) );

		if ( ! $table || ! $passed ) {
			return $passed;
		}

		$width  = $cart_item_data[ self::KEY ]['width'] ?? self::requested( 'width' );
		$height = $cart_item_data[ self::KEY ]['height'] ?? self::requested( 'height' );

		if ( null === $width || null === $height ) {
			wc_add_notice( __( 'Please enter a width and a height.', 'widthwise-price-table-for-woocommerce' ), 'error' );
			return false;
		}

		if ( null === $table->price( $width, $height ) ) {
			wc_add_notice( __( 'We do not make this size. Please choose another one.', 'widthwise-price-table-for-woocommerce' ), 'error' );
			return false;
		}

		return $passed;
	}

	/**
	 * Keeps the size with the cart item. Two sizes of a product become two items.
	 *
	 * @param array $data       Data.
	 * @param int   $product_id Product.
	 */
	public function add_cart_item_data( $data, $product_id ) {
		$table = Widthwise_Table::of( wc_get_product( $product_id ) );

		if ( ! $table || isset( $data[ self::KEY ] ) ) {
			return $data;
		}

		$width  = self::requested( 'width' );
		$height = self::requested( 'height' );

		if ( null !== $width && null !== $height ) {
			$data[ self::KEY ] = array(
				'width'  => $width,
				'height' => $height,
				'unit'   => $table->unit,
			);
		}

		return $data;
	}

	/**
	 * Sets the price of each size from the table as it is now.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function set_prices( $cart ): void {
		foreach ( $cart->get_cart() as $item ) {
			$price = $this->item_price( $item );

			if ( null !== $price ) {
				$item['data']->set_price( $price );
			}
		}
	}

	/**
	 * Stops the checkout if a size in the cart is no longer offered.
	 */
	public function check_cart(): void {
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( Widthwise_Table::of( wc_get_product( $item['product_id'] ) ) && null === $this->item_price( $item ) ) {
				/* translators: %s: product name */
				wc_add_notice( sprintf( __( 'The size you chose for “%s” is no longer available. Please remove it and choose another one.', 'widthwise-price-table-for-woocommerce' ), $item['data']->get_name() ), 'error' );
			}
		}
	}

	/**
	 * Price of a cart item, or null if it has no valid size.
	 *
	 * @param array $item Cart item.
	 */
	protected function item_price( array $item ): ?float {
		$table = isset( $item[ self::KEY ] ) ? Widthwise_Table::of( wc_get_product( $item['product_id'] ) ) : null;

		return $table ? $table->price( (float) $item[ self::KEY ]['width'], (float) $item[ self::KEY ]['height'] ) : null;
	}

	/**
	 * Shows the size in the cart and at checkout.
	 *
	 * @param array $data Data.
	 * @param array $item Cart item.
	 */
	public function item_data( $data, $item ) {
		if ( isset( $item[ self::KEY ] ) ) {
			$data[] = array(
				'key'   => __( 'Size', 'widthwise-price-table-for-woocommerce' ),
				'value' => self::format( $item[ self::KEY ] ),
			);
		}

		return $data;
	}

	/**
	 * Writes the size to the order.
	 *
	 * @param WC_Order_Item_Product $order_item Order item.
	 * @param string                $key        Key.
	 * @param array                 $values     Cart item.
	 */
	public function add_order_item_meta( $order_item, $key, $values ): void {
		if ( isset( $values[ self::KEY ] ) ) {
			$order_item->add_meta_data( __( 'Size', 'widthwise-price-table-for-woocommerce' ), self::format( $values[ self::KEY ] ) );
			$order_item->add_meta_data( '_widthwise_width', $values[ self::KEY ]['width'] );
			$order_item->add_meta_data( '_widthwise_height', $values[ self::KEY ]['height'] );
		}
	}

	/**
	 * Brings the size along when an order is placed again.
	 *
	 * @param array                 $data Data.
	 * @param WC_Order_Item_Product $item Order item.
	 */
	public function order_again( $data, $item ) {
		$table = Widthwise_Table::of( $item->get_product() );

		if ( $table && $item->get_meta( '_widthwise_width' ) ) {
			$data[ self::KEY ] = array(
				'width'  => (float) $item->get_meta( '_widthwise_width' ),
				'height' => (float) $item->get_meta( '_widthwise_height' ),
				'unit'   => $table->unit,
			);
		}

		return $data;
	}

	/**
	 * A size as text.
	 *
	 * @param array $size Size.
	 */
	protected static function format( array $size ): string {
		return sprintf( '%s × %s %s', wc_format_localized_decimal( $size['width'] ), wc_format_localized_decimal( $size['height'] ), $size['unit'] );
	}

	/**
	 * A price without markup, for the script.
	 *
	 * @param float $price Price.
	 */
	protected static function plain_price( float $price ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( $price ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * A size from the request: the form, or a link that fills it in.
	 *
	 * @param string $name "width" or "height".
	 */
	protected static function requested( string $name ): ?float {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Adding to the cart needs no nonce, as in WooCommerce itself.
		$value = isset( $_REQUEST[ 'widthwise_' . $name ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ 'widthwise_' . $name ] ) ) : '';

		return is_numeric( $value ) && $value > 0 ? (float) $value : null;
	}
}
