<?php
/**
 * Product card in loops.
 *
 * @package Noyan
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product instanceof WC_Product ) {
	return;
}

echo noyan_product_card( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
