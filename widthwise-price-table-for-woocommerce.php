<?php
/**
 * Plugin Name:          Widthwise – Width × Height Price Table for WooCommerce
 * Plugin URI:           https://www.cbx-configurator.com/en/free-plugins/size-price-table-woocommerce
 * Description:          Sell made-to-measure products: paste a width and height price table, and customers enter their size and see the price.
 * Version:              1.0.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               CBX Configurator
 * Author URI:           https://www.cbx-configurator.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          widthwise-price-table-for-woocommerce
 * WC requires at least: 8.2
 * WC tested up to:      11.4
 *
 * @package Widthwise
 */

defined( 'ABSPATH' ) || exit;

define( 'WIDTHWISE_VERSION', '1.0.0' );
define( 'WIDTHWISE_FILE', __FILE__ );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_filter(
	'plugin_row_meta',
	static function ( $links, $file ) {
		if ( plugin_basename( __FILE__ ) === $file ) {
			$links[] = '<a href="https://www.cbx-configurator.com/en/free-plugins/size-price-table-woocommerce" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'widthwise-price-table-for-woocommerce' ) . '</a>';
		}

		return $links;
	},
	10,
	2
);

require_once __DIR__ . '/includes/class-widthwise-table.php';
require_once __DIR__ . '/includes/class-widthwise-admin.php';
require_once __DIR__ . '/includes/class-widthwise-shop.php';

add_action(
	'woocommerce_loaded',
	static function () {
		( new Widthwise_Admin() )->register();
		( new Widthwise_Shop() )->register();
	}
);
