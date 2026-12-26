<?php
/**
 * The "Size prices" tab of a product.
 *
 * @package Widthwise
 */

defined( 'ABSPATH' ) || exit;

/**
 * Edits and stores the price table.
 */
class Widthwise_Admin {

	const URL = 'https://www.cbx-configurator.com';

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'show_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Adds the tab.
	 *
	 * @param array $tabs Tabs.
	 */
	public function add_tab( $tabs ) {
		$tabs['widthwise'] = array(
			'label'    => __( 'Size prices', 'widthwise-price-table-for-woocommerce' ),
			'target'   => 'widthwise_product_data',
			'class'    => array( 'show_if_simple' ),
			'priority' => 15,
		);

		return $tabs;
	}

	/**
	 * Loads the styles of the tab.
	 */
	public function enqueue(): void {
		$screen = get_current_screen();

		if ( $screen && 'product' === $screen->id ) {
			wp_enqueue_style( 'widthwise-admin', plugins_url( 'assets/admin.css', WIDTHWISE_FILE ), array(), WIDTHWISE_VERSION );
		}
	}

	/**
	 * Shows the tab.
	 */
	public function show_panel(): void {
		global $product_object;

		$meta  = static fn( $key ) => $product_object instanceof WC_Product ? $product_object->get_meta( $key ) : '';
		$table = Widthwise_Table::of( $product_object );

		echo '<div id="widthwise_product_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';

		woocommerce_wp_checkbox(
			array(
				'id'          => Widthwise_Table::META_ENABLED,
				'value'       => $meta( Widthwise_Table::META_ENABLED ) ? $meta( Widthwise_Table::META_ENABLED ) : 'no',
				'label'       => __( 'Price by size', 'widthwise-price-table-for-woocommerce' ),
				'description' => __( 'Customers enter a width and a height. The price comes from the table below.', 'widthwise-price-table-for-woocommerce' ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => Widthwise_Table::META_UNIT,
				'value'   => $meta( Widthwise_Table::META_UNIT ) ? $meta( Widthwise_Table::META_UNIT ) : 'cm',
				'label'   => __( 'Unit', 'widthwise-price-table-for-woocommerce' ),
				'options' => array_combine( Widthwise_Table::UNITS, Widthwise_Table::UNITS ),
			)
		);

		$numbers = array(
			Widthwise_Table::META_STEP  => array( __( 'Step', 'widthwise-price-table-for-woocommerce' ), __( 'The precision you can make: 0.1 with centimetres means whole millimetres. Leave empty to allow any size.', 'widthwise-price-table-for-woocommerce' ) ),
			Widthwise_Table::META_MIN_W => array( __( 'Smallest width', 'widthwise-price-table-for-woocommerce' ), '' ),
			Widthwise_Table::META_MIN_H => array( __( 'Smallest height', 'widthwise-price-table-for-woocommerce' ), __( 'The largest sizes are those of the table.', 'widthwise-price-table-for-woocommerce' ) ),
		);

		foreach ( $numbers as $key => list( $label, $tip ) ) {
			woocommerce_wp_text_input(
				array(
					'id'                => $key,
					'value'             => $meta( $key ),
					'label'             => $label,
					'description'       => $tip,
					'desc_tip'          => '' !== $tip,
					'type'              => 'number',
					'custom_attributes' => array(
						'min'  => '0',
						'step' => 'any',
					),
				)
			);
		}

		woocommerce_wp_textarea_input(
			array(
				'id'          => Widthwise_Table::META_SOURCE,
				'value'       => $meta( Widthwise_Table::META_SOURCE ),
				'label'       => __( 'Price table', 'widthwise-price-table-for-woocommerce' ),
				'class'       => 'widthwise-source',
				'rows'        => 9,
				'placeholder' => ";60;80;100\n60;49;59;69\n80;55;66;78",
				'description' => __( 'Paste it from your spreadsheet: widths in the first row, heights in the first column. Sizes in between are charged at the next larger size. Leave a cell empty if you do not offer that size.', 'widthwise-price-table-for-woocommerce' ),
			)
		);

		echo '</div>';

		if ( $table ) {
			$this->show_preview( $table );
		}

		echo '<p class="widthwise-about">';
		printf(
			/* translators: 1: link to the documentation, 2: link to CBX */
			esc_html__( '%1$s. Options that depend on each other, rules and formulas? See %2$s, by the makers of this plugin.', 'widthwise-price-table-for-woocommerce' ),
			'<a href="' . esc_url( self::URL . '/en/free-plugins/size-price-table-woocommerce' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'widthwise-price-table-for-woocommerce' ) . '</a>',
			'<a href="' . esc_url( self::URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'CBX, the product configurator', 'widthwise-price-table-for-woocommerce' ) . '</a>'
		);
		echo '</p></div>';
	}

	/**
	 * Shows the stored table, so that mistakes in the pasted text stand out.
	 *
	 * @param Widthwise_Table $table Table.
	 */
	protected function show_preview( Widthwise_Table $table ): void {
		echo '<div class="widthwise-preview"><strong>' . esc_html__( 'Stored prices', 'widthwise-price-table-for-woocommerce' ) . '</strong><div class="widthwise-scroll"><table><thead><tr><th>' . esc_html( $table->unit ) . '</th>';

		foreach ( $table->widths as $width ) {
			echo '<th scope="col">' . esc_html( wc_format_localized_decimal( $width ) ) . '</th>';
		}

		echo '</tr></thead><tbody>';

		foreach ( $table->heights as $row => $height ) {
			echo '<tr><th scope="row">' . esc_html( wc_format_localized_decimal( $height ) ) . '</th>';

			foreach ( $table->prices[ $row ] as $price ) {
				echo '<td>' . ( null === $price ? '–' : wp_kses_post( wc_price( $price ) ) ) . '</td>';
			}

			echo '</tr>';
		}

		echo '</tbody></table></div></div>';
	}

	/**
	 * Stores the tab. WooCommerce has checked the nonce and the permission by now.
	 *
	 * @param WC_Product $product Product.
	 */
	public function save( $product ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked by WC_Admin_Meta_Boxes::save_meta_boxes().
		if ( ! isset( $_POST[ Widthwise_Table::META_SOURCE ] ) ) {
			return;
		}

		$enabled = isset( $_POST[ Widthwise_Table::META_ENABLED ] ) && $product->is_type( 'simple' );
		// Cleaned cell by cell: cleaning the whole text would trim the empty corner cell and shift the widths.
		$source  = Widthwise_Table::clean( wp_unslash( $_POST[ Widthwise_Table::META_SOURCE ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() runs sanitize_text_field() on every cell.
		$unit    = isset( $_POST[ Widthwise_Table::META_UNIT ] ) ? sanitize_key( wp_unslash( $_POST[ Widthwise_Table::META_UNIT ] ) ) : 'cm';

		foreach ( array( Widthwise_Table::META_STEP, Widthwise_Table::META_MIN_W, Widthwise_Table::META_MIN_H ) as $key ) {
			$number = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			$product->update_meta_data( $key, is_numeric( $number ) ? (string) max( 0, (float) $number ) : '' );
		}
		// phpcs:enable

		$product->update_meta_data( Widthwise_Table::META_UNIT, in_array( $unit, Widthwise_Table::UNITS, true ) ? $unit : 'cm' );
		$product->update_meta_data( Widthwise_Table::META_SOURCE, $source );

		if ( ! $enabled ) {
			$product->update_meta_data( Widthwise_Table::META_ENABLED, 'no' );
			return;
		}

		$table = Widthwise_Table::parse( $source );

		if ( is_wp_error( $table ) ) {
			$product->update_meta_data( Widthwise_Table::META_ENABLED, 'no' );
			WC_Admin_Meta_Boxes::add_error( $table->get_error_message() . ' ' . __( 'Price by size stays off until the table is corrected.', 'widthwise-price-table-for-woocommerce' ) );
			return;
		}

		$product->update_meta_data( Widthwise_Table::META_ENABLED, 'yes' );
		$product->update_meta_data( Widthwise_Table::META_TABLE, $table );

		// The lowest price is the product price, so that sorting and filtering by price work.
		$product->set_regular_price( (string) Widthwise_Table::of( $product )->lowest() );
		$product->set_sale_price( '' );
	}
}
