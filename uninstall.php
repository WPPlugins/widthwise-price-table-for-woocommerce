<?php
/**
 * Removes the price tables of all products.
 *
 * @package Widthwise
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'enabled', 'table', 'source', 'unit', 'step', 'min_width', 'min_height' ) as $widthwise_key ) {
	delete_post_meta_by_key( '_widthwise_' . $widthwise_key );
}
