<?php
/**
 * Variable products: global size/colour attributes, a ready-made variable
 * product and an admin screen that keeps everything in sync.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default clothing sizes.
 *
 * @return array
 */
function noyan_default_sizes() {
	return array( 'S', 'M', 'L', 'XL', 'XXL' );
}

/**
 * Default colour names and hex values.
 *
 * @return array
 */
function noyan_default_colors() {
	return array(
		'مشکی' => '#171717',
		'سفید' => '#f6f6f3',
		'خاکی' => '#a97c5b',
		'سبز'  => '#2f5d4a',
	);
}

/**
 * English slugs for the default colours so variation SKUs stay readable.
 *
 * @return array
 */
function noyan_default_color_slugs() {
	return array(
		'مشکی' => 'black',
		'سفید' => 'white',
		'خاکی' => 'khaki',
		'سبز'  => 'green',
	);
}

/**
 * Attribute definitions used by the theme.
 *
 * @return array
 */
function noyan_variation_attributes() {
	return array(
		'pa_size'  => array(
			'label'  => 'سایز',
			'slug'   => 'size',
			'terms'  => noyan_default_sizes(),
			'colors' => array(),
		),
		'pa_color' => array(
			'label'  => 'رنگ',
			'slug'   => 'color',
			'terms'  => array_keys( noyan_default_colors() ),
			'colors' => noyan_default_colors(),
			'slugs'  => noyan_default_color_slugs(),
		),
	);
}

/**
 * Find a global attribute ID by its slug.
 *
 * @param string $slug Attribute slug without pa_ prefix.
 * @return int
 */
function noyan_attribute_id( $slug ) {
	if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
		return 0;
	}

	$slug = sanitize_title( $slug );
	$id   = (int) wc_attribute_taxonomy_id_by_name( $slug );

	if ( $id ) {
		return $id;
	}

	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		if ( $attribute->attribute_name === $slug ) {
			return (int) $attribute->attribute_id;
		}
	}

	return 0;
}

/**
 * Add terms to a global attribute without deleting anything.
 *
 * @param string $taxonomy Taxonomy name.
 * @param array  $names    Term names.
 * @param array  $colors   Optional name => hex map.
 * @param array  $slugs    Optional name => slug map.
 * @return array Term IDs.
 */
function noyan_ensure_attribute_terms( $taxonomy, $names, $colors = array(), $slugs = array() ) {
	$ids   = array();
	$order = 0;

	foreach ( (array) $names as $name ) {
		$name = trim( (string) $name );
		if ( '' === $name ) {
			continue;
		}

		$term = term_exists( $name, $taxonomy );
		if ( ! $term ) {
			$args = array();
			if ( isset( $slugs[ $name ] ) ) {
				$args['slug'] = $slugs[ $name ];
			}
			$term = wp_insert_term( $name, $taxonomy, $args );
		}
		if ( is_wp_error( $term ) ) {
			continue;
		}

		$term_id = is_array( $term ) ? (int) $term['term_id'] : (int) $term;

		// Keep a custom order the site owner already chose.
		if ( '' === get_term_meta( $term_id, 'order', true ) ) {
			update_term_meta( $term_id, 'order', $order );
		}
		$order++;

		if ( isset( $colors[ $name ] ) ) {
			update_term_meta( $term_id, 'color', $colors[ $name ] );
		}
		$ids[] = $term_id;
	}

	return array_values( array_unique( $ids ) );
}

/**
 * Create the global attribute and its default terms when needed.
 *
 * @param string $taxonomy Taxonomy name (pa_size / pa_color).
 * @param string $label    Attribute label.
 * @param string $slug     Attribute slug without pa_.
 * @param array  $terms    Term names.
 * @param array  $colors   Optional name => hex map.
 * @param array  $slugs    Optional name => slug map.
 * @return bool
 */
function noyan_ensure_product_attribute( $taxonomy, $label, $slug, $terms, $colors = array(), $slugs = array() ) {
	if ( ! function_exists( 'wc_create_attribute' ) ) {
		return false;
	}

	$attribute_id = noyan_attribute_id( $slug );

	if ( ! taxonomy_exists( $taxonomy ) ) {
		if ( ! $attribute_id ) {
			$created = wc_create_attribute( array(
				'name'         => $label,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			) );

			if ( is_wp_error( $created ) ) {
				return false;
			}

			$attribute_id = (int) $created;
			delete_transient( 'wc_attribute_taxonomies' );
		}

		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy( $taxonomy, array( 'product' ), array(
				'hierarchical' => false,
				'label'        => $label,
				'public'       => false,
				'show_ui'      => false,
				'query_var'    => true,
				'rewrite'      => false,
			) );
		}
	}

	noyan_ensure_attribute_terms( $taxonomy, $terms, $colors, $slugs );

	return true;
}

/**
 * Create the size and colour attributes.
 */
function noyan_ensure_variation_attributes() {
	foreach ( noyan_variation_attributes() as $taxonomy => $data ) {
		$slugs = isset( $data['slugs'] ) ? $data['slugs'] : array();
		noyan_ensure_product_attribute( $taxonomy, $data['label'], $data['slug'], $data['terms'], $data['colors'], $slugs );
	}
}

/**
 * Read the terms of an attribute in creation order.
 *
 * @param string $taxonomy Taxonomy name.
 * @return array
 */
function noyan_get_attribute_terms( $taxonomy ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}

	$terms = get_terms( array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
		'orderby'    => 'menu_order',
		'order'      => 'ASC',
	) );

	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Create a unique SKU.
 *
 * @param string $base Base SKU.
 * @return string
 */
function noyan_unique_sku( $base ) {
	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return $base;
	}

	$sku = $base;
	$i   = 2;

	while ( wc_get_product_id_by_sku( $sku ) ) {
		$sku = $base . '-' . $i;
		$i++;
	}

	return $sku;
}

/**
 * Import a theme image into the media library once.
 *
 * @param string $filename Image file name inside assets/img.
 * @param string $title    Attachment title.
 * @return int Attachment ID or 0.
 */
function noyan_import_theme_image( $filename, $title = '' ) {
	$filename = sanitize_file_name( $filename );
	$source   = NOYAN_DIR . '/assets/img/' . $filename;

	if ( ! file_exists( $source ) ) {
		return 0;
	}

	$existing = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'meta_key'       => '_noyan_theme_source',
		'meta_value'     => $filename,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );

	if ( $existing ) {
		return (int) $existing[0];
	}

	$upload = wp_upload_bits( $filename, null, file_get_contents( $source ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	$filetype = wp_check_filetype( $upload['file'] );
	if ( empty( $filetype['type'] ) ) {
		return 0;
	}

	$attachment_id = wp_insert_attachment( array(
		'post_mime_type' => $filetype['type'],
		'post_title'     => $title ? $title : pathinfo( $filename, PATHINFO_FILENAME ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	), $upload['file'] );

	if ( is_wp_error( $attachment_id ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$metadata = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
	if ( $metadata ) {
		wp_update_attachment_metadata( $attachment_id, $metadata );
	}

	update_post_meta( $attachment_id, '_noyan_theme_source', $filename );

	return (int) $attachment_id;
}

/**
 * Find the product category ID by slug or name.
 *
 * @param string $slug Slug.
 * @param string $name Name.
 * @return int
 */
function noyan_product_category_id( $slug, $name ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );

	if ( ! $term ) {
		$term = get_term_by( 'name', $name, 'product_cat' );
	}

	return $term ? (int) $term->term_id : 0;
}

/**
 * The sample variable product ID, if it still exists.
 *
 * @return int
 */
function noyan_get_sample_variable_id() {
	$id = (int) get_option( 'noyan_sample_variable_id' );

	if ( $id && 'product' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
		return $id;
	}

	$found = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'any',
		'meta_key'       => '_noyan_sample_variable',
		'meta_value'     => '1',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );

	if ( $found ) {
		update_option( 'noyan_sample_variable_id', (int) $found[0] );
		return (int) $found[0];
	}

	return 0;
}

/**
 * Build the product attributes array from the current global terms.
 *
 * @return array
 */
function noyan_sample_product_attributes() {
	$attributes = array();

	if ( ! class_exists( 'WC_Product_Attribute' ) ) {
		return $attributes;
	}

	$position = 0;

	foreach ( noyan_variation_attributes() as $taxonomy => $data ) {
		$terms = noyan_get_attribute_terms( $taxonomy );
		if ( ! $terms ) {
			continue;
		}

		$attribute = new WC_Product_Attribute();
		$attribute->set_id( noyan_attribute_id( $data['slug'] ) );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( wp_list_pluck( $terms, 'term_id' ) );
		$attribute->set_position( $position++ );
		$attribute->set_visible( true );
		$attribute->set_variation( true );

		$attributes[ $taxonomy ] = $attribute;
	}

	return $attributes;
}

/**
 * Create or update the sample variable product.
 *
 * @return int Product ID or 0.
 */
function noyan_create_sample_variable_product() {
	if ( ! class_exists( 'WC_Product_Variable' ) ) {
		return 0;
	}

	noyan_ensure_variation_attributes();

	$existing = noyan_get_sample_variable_id();
	if ( $existing ) {
		noyan_sync_sample_variable_product();
		return $existing;
	}

	$attributes = noyan_sample_product_attributes();
	if ( ! $attributes ) {
		return 0;
	}

	$image_id   = noyan_import_theme_image( 'p1.jpg', 'هودی اورسایز نویان' );
	$gallery    = array_filter( array(
		noyan_import_theme_image( 'p3.jpg', 'هودی نویان — تصویر دوم' ),
		noyan_import_theme_image( 'p5.jpg', 'هودی نویان — تصویر سوم' ),
	) );
	$category_id = noyan_product_category_id( 'hoodie', 'هودی' );

	$product = new WC_Product_Variable();
	$product->set_name( 'هودی اورسایز نویان' );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_description( 'هودی اورسایز نویان با پارچهٔ ضخیم، دوخت تمیز و فرم راحت؛ مناسب استایل روزمره و لایه‌بندی پاییزی. سایز و رنگ دلخواه را انتخاب کنید.' );
	$product->set_short_description( 'هودی اورسایز با پارچهٔ ضخیم و دوخت نویان؛ در چند سایز و رنگ.' );
	$product->set_sku( noyan_unique_sku( 'NOYAN-VAR-001' ) );
	$product->set_featured( true );
	$product->set_manage_stock( false );
	$product->set_stock_status( 'instock' );
	$product->set_attributes( $attributes );

	if ( $category_id ) {
		$product->set_category_ids( array( $category_id ) );
	}
	if ( $image_id ) {
		$product->set_image_id( $image_id );
	}
	if ( $gallery ) {
		$product->set_gallery_image_ids( array_values( $gallery ) );
	}

	$product_id = $product->save();

	if ( ! $product_id || is_wp_error( $product_id ) ) {
		return 0;
	}

	update_post_meta( $product_id, '_noyan_sample_variable', '1' );
	update_option( 'noyan_sample_variable_id', (int) $product_id );

	noyan_create_sample_variations( $product_id );

	return (int) $product_id;
}

/**
 * Create missing variations and remove variations whose terms were removed.
 *
 * @param int        $product_id Variable product ID.
 * @param array|null $sizes      Optional size terms.
 * @param array|null $colors     Optional colour terms.
 */
function noyan_create_sample_variations( $product_id, $sizes = null, $colors = null ) {
	$product = wc_get_product( $product_id );

	if ( ! $product || ! $product->is_type( 'variable' ) ) {
		return;
	}

	if ( null === $sizes ) {
		$sizes = noyan_get_attribute_terms( 'pa_size' );
	}
	if ( null === $colors ) {
		$colors = noyan_get_attribute_terms( 'pa_color' );
	}

	if ( ! $sizes || ! $colors ) {
		return;
	}

	$size_slugs  = wp_list_pluck( $sizes, 'slug' );
	$color_slugs = wp_list_pluck( $colors, 'slug' );
	$existing    = array();

	foreach ( $product->get_children() as $variation_id ) {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation ) {
			continue;
		}

		$values = $variation->get_attributes();
		$size   = isset( $values['pa_size'] ) ? $values['pa_size'] : '';
		$color  = isset( $values['pa_color'] ) ? $values['pa_color'] : '';
		$key    = $size . '|' . $color;

		if ( ! in_array( $size, $size_slugs, true ) || ! in_array( $color, $color_slugs, true ) ) {
			$variation->delete( true );
			continue;
		}

		$existing[ $key ] = $variation_id;
	}

	$image_id = $product->get_image_id();

	foreach ( $sizes as $size ) {
		foreach ( $colors as $color ) {
			$key = $size->slug . '|' . $color->slug;

			if ( isset( $existing[ $key ] ) ) {
				continue;
			}

			$size_code  = preg_match( '/^[a-z0-9\-]+$/i', $size->slug ) ? strtoupper( $size->slug ) : 'S' . (int) $size->term_id;
			$color_code = preg_match( '/^[a-z0-9\-]+$/i', $color->slug ) ? strtoupper( $color->slug ) : 'C' . (int) $color->term_id;

			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $product_id );
			$variation->set_attributes( array(
				'pa_size'  => $size->slug,
				'pa_color' => $color->slug,
			) );
			$variation->set_regular_price( '1850000' );
			$variation->set_sale_price( '1690000' );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( 6 );
			$variation->set_stock_status( 'instock' );
			$variation->set_sku( noyan_unique_sku( 'NOYAN-VAR-001-' . $size_code . '-' . $color_code ) );

			if ( $image_id ) {
				$variation->set_image_id( $image_id );
			}

			$variation->save();
		}
	}

	WC_Product_Variable::sync( $product_id );

	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients( $product_id );
	}

	$product = wc_get_product( $product_id );
	if ( $product ) {
		$product->set_default_attributes( array(
			'pa_size'  => $sizes[0]->slug,
			'pa_color' => $colors[0]->slug,
		) );
		$product->save();
	}
}

/**
 * Keep the sample product attributes and variations in sync with the terms.
 *
 * @param array $desired Optional taxonomy => term IDs to keep on the sample product.
 * @return bool
 */
function noyan_sync_sample_variable_product( $desired = array() ) {
	static $running = false;

	if ( $running ) {
		return false;
	}

	$product_id = noyan_get_sample_variable_id();
	if ( ! $product_id ) {
		return false;
	}

	$product = wc_get_product( $product_id );
	if ( ! $product || ! $product->is_type( 'variable' ) ) {
		return false;
	}

	$running      = true;
	$attributes   = $product->get_attributes();
	$terms_by_tax = array();

	// Work on fresh instances so WooCommerce registers the attribute change
	// and writes the new term relationships on save.
	$updated = array();

	foreach ( $attributes as $key => $attribute ) {
		$updated[ $key ] = $attribute instanceof WC_Product_Attribute ? clone $attribute : $attribute;
	}

	foreach ( noyan_variation_attributes() as $taxonomy => $data ) {
		$terms = noyan_get_attribute_terms( $taxonomy );

		if ( ! empty( $desired[ $taxonomy ] ) ) {
			$wanted = array_map( 'intval', (array) $desired[ $taxonomy ] );
			$terms  = array_values( array_filter( $terms, function ( $term ) use ( $wanted ) {
				return in_array( (int) $term->term_id, $wanted, true );
			} ) );
		}

		if ( ! $terms ) {
			continue;
		}

		$terms_by_tax[ $taxonomy ] = $terms;
		$ids                       = wp_list_pluck( $terms, 'term_id' );

		if ( isset( $updated[ $taxonomy ] ) && $updated[ $taxonomy ] instanceof WC_Product_Attribute ) {
			$updated[ $taxonomy ]->set_options( $ids );
			$updated[ $taxonomy ]->set_variation( true );
			$updated[ $taxonomy ]->set_visible( true );
			continue;
		}

		if ( class_exists( 'WC_Product_Attribute' ) ) {
			$attribute = new WC_Product_Attribute();
			$attribute->set_id( noyan_attribute_id( $data['slug'] ) );
			$attribute->set_name( $taxonomy );
			$attribute->set_options( $ids );
			$attribute->set_position( count( $updated ) );
			$attribute->set_visible( true );
			$attribute->set_variation( true );
			$updated[ $taxonomy ] = $attribute;
		}
	}

	$product->set_attributes( $updated );
	$product->save();

	// Taxonomy attribute options live in term relationships; write them
	// explicitly so a stale object cache can never drop them.
	foreach ( $updated as $taxonomy => $attribute ) {
		if ( $attribute instanceof WC_Product_Attribute && $attribute->is_taxonomy() && taxonomy_exists( $taxonomy ) ) {
			wp_set_object_terms( $product_id, wp_list_pluck( (array) $attribute->get_terms(), 'term_id' ), $taxonomy );
		}
	}

	noyan_create_sample_variations(
		$product_id,
		isset( $terms_by_tax['pa_size'] ) ? $terms_by_tax['pa_size'] : null,
		isset( $terms_by_tax['pa_color'] ) ? $terms_by_tax['pa_color'] : null
	);

	$running = false;

	return true;
}

/**
 * Run the automatic variable-product setup once per theme version.
 */
function noyan_maybe_setup_variations() {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_create_attribute' ) ) {
		return;
	}

	if ( get_option( 'noyan_variations_version' ) === NOYAN_VERSION ) {
		return;
	}

	noyan_ensure_variation_attributes();
	$product_id = noyan_create_sample_variable_product();

	if ( $product_id ) {
		update_option( 'noyan_variation_notice', '1', false );
	}

	update_option( 'noyan_variations_version', NOYAN_VERSION );
}
add_action( 'admin_init', 'noyan_maybe_setup_variations', 30 );

/**
 * Show a one-time notice after the sample product is created.
 */
function noyan_variation_setup_notice() {
	if ( ! current_user_can( 'manage_woocommerce' ) || '1' !== get_option( 'noyan_variation_notice' ) ) {
		return;
	}

	delete_option( 'noyan_variation_notice' );

	$product_id = noyan_get_sample_variable_id();
	$edit_url   = $product_id ? get_edit_post_link( $product_id, 'url' ) : '';
	$page_url   = admin_url( 'edit.php?post_type=product&page=noyan-variations' );

	echo '<div class="notice notice-success is-dismissible"><p><strong>محصول متغیر نویان آماده شد.</strong> یک محصول نمونه با ویژگی‌های «سایز» و «رنگ» ساخته شد. ';
	if ( $edit_url ) {
		echo '<a href="' . esc_url( $edit_url ) . '">ویرایش محصول</a> · ';
	}
	echo '<a href="' . esc_url( $page_url ) . '">مدیریت ویژگی‌ها</a></p></div>';
}
add_action( 'admin_notices', 'noyan_variation_setup_notice' );

/**
 * Register the variable-product admin screen.
 */
function noyan_variation_admin_menu() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	add_submenu_page(
		'edit.php?post_type=product',
		'ویژگی‌های نویان',
		'ویژگی‌های نویان',
		'manage_woocommerce',
		'noyan-variations',
		'noyan_variations_page'
	);
}
add_action( 'admin_menu', 'noyan_variation_admin_menu' );

/**
 * Parse a comma/newline separated size list.
 *
 * @param string $raw Raw value.
 * @return array
 */
function noyan_parse_sizes( $raw ) {
	$raw   = str_replace( array( '،', ';', '؛' ), ',', (string) $raw );
	$parts = preg_split( '/[\r\n,]+/', $raw );
	$out   = array();

	foreach ( (array) $parts as $part ) {
		$part = trim( $part );
		if ( '' !== $part ) {
			$out[] = $part;
		}
	}

	return array_values( array_unique( $out ) );
}

/**
 * Parse colour lines such as "مشکی | #171717".
 *
 * @param string $raw Raw value.
 * @return array name => hex
 */
function noyan_parse_colors( $raw ) {
	$lines = preg_split( '/[\r\n]+/', (string) $raw );
	$out   = array();

	foreach ( (array) $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}

		$hex = '';
		if ( preg_match( '/#([a-f0-9]{3}){1,2}/i', $line, $match ) ) {
			$hex  = $match[0];
			$line = str_replace( $match[0], '', $line );
		}

		// Trim ASCII separators only; trim() is byte based and would corrupt UTF-8.
		$line = preg_replace( '/^[\s\-:|،]+|[\s\-:|،]+$/u', '', $line );
		$line = trim( (string) $line );
		if ( '' === $line ) {
			continue;
		}

		$out[ $line ] = $hex ? $hex : noyan_color_hex( $line );
	}

	return $out;
}

/**
 * Sync attribute terms from the admin screen.
 *
 * @param string $taxonomy Taxonomy.
 * @param array  $names    Desired names.
 * @param array  $colors   name => hex.
 * @return array
 */
function noyan_sync_attribute_terms( $taxonomy, $names, $colors = array() ) {
	$names = array_values( array_filter( array_map( 'trim', (array) $names ), 'strlen' ) );
	$ids   = array();
	$kept  = array();

	if ( ! $names || ! taxonomy_exists( $taxonomy ) ) {
		return array( 'ids' => array(), 'kept' => array() );
	}

	$desired = array();
	$slugs   = noyan_default_color_slugs();
	$order   = 0;

	foreach ( $names as $name ) {
		$term = term_exists( $name, $taxonomy );
		if ( ! $term ) {
			$args = array();
			if ( isset( $slugs[ $name ] ) ) {
				$args['slug'] = $slugs[ $name ];
			}
			$term = wp_insert_term( $name, $taxonomy, $args );
		}
		if ( is_wp_error( $term ) ) {
			continue;
		}

		$term_id = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
		$desired[ $term_id ] = true;
		$ids[]               = $term_id;

		update_term_meta( $term_id, 'order', $order );
		$order++;

		if ( isset( $colors[ $name ] ) ) {
			update_term_meta( $term_id, 'color', $colors[ $name ] );
		}
	}

	$sample_id = noyan_get_sample_variable_id();

	foreach ( noyan_get_attribute_terms( $taxonomy ) as $term ) {
		if ( isset( $desired[ $term->term_id ] ) ) {
			continue;
		}

		// Keep terms that are still used by products other than the sample.
		$used_by_others = false;
		foreach ( (array) get_objects_in_term( $term->term_id, $taxonomy ) as $object_id ) {
			if ( (int) $object_id !== $sample_id ) {
				$used_by_others = true;
				break;
			}
		}

		if ( $used_by_others ) {
			$kept[] = $term->name;
			continue;
		}

		wp_delete_term( $term->term_id, $taxonomy );
	}

	return array( 'ids' => $ids, 'kept' => $kept );
}

/**
 * Build the editable colour text for the admin screen.
 *
 * @return string
 */
function noyan_colors_text() {
	$lines = array();

	foreach ( noyan_get_attribute_terms( 'pa_color' ) as $term ) {
		$hex = get_term_meta( $term->term_id, 'color', true );
		if ( ! $hex || ! preg_match( '/^#([a-f0-9]{3}){1,2}$/i', $hex ) ) {
			$hex = noyan_color_hex( $term->name );
		}
		$lines[] = $term->name . ' | ' . $hex;
	}

	return implode( "\n", $lines );
}

/**
 * The variable-product admin screen.
 */
function noyan_variations_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	$notice = '';
	$error  = '';

	if ( isset( $_POST['noyan_variations_action'] ) && check_admin_referer( 'noyan_variations_save', 'noyan_variations_nonce' ) ) {
		$action = sanitize_text_field( wp_unslash( $_POST['noyan_variations_action'] ) );

		if ( 'save' === $action ) {
			$sizes  = noyan_parse_sizes( wp_unslash( isset( $_POST['noyan_sizes'] ) ? $_POST['noyan_sizes'] : '' ) );
			$colors = noyan_parse_colors( wp_unslash( isset( $_POST['noyan_colors'] ) ? $_POST['noyan_colors'] : '' ) );

			if ( ! $sizes || ! $colors ) {
				$error = 'حداقل یک سایز و یک رنگ وارد کنید.';
			} else {
				noyan_ensure_variation_attributes();
				$size_result  = noyan_sync_attribute_terms( 'pa_size', $sizes );
				$color_result = noyan_sync_attribute_terms( 'pa_color', array_keys( $colors ), $colors );

				noyan_sync_sample_variable_product( array(
					'pa_size'  => $size_result['ids'],
					'pa_color' => $color_result['ids'],
				) );

				$notice = 'ویژگی‌ها ذخیره شد.';
				if ( $size_result['kept'] || $color_result['kept'] ) {
					$kept    = array_merge( $size_result['kept'], $color_result['kept'] );
					$notice .= ' این موارد چون در محصول دیگری استفاده می‌شوند حذف نشدند: ' . implode( '، ', $kept );
				}
			}
		} elseif ( 'rebuild' === $action ) {
			$product_id = noyan_create_sample_variable_product();
			if ( $product_id ) {
				$notice = 'محصول نمونهٔ متغیر ساخته یا به‌روز شد.';
			} else {
				$error = 'ساخت محصول نمونه ممکن نشد؛ مطمئن شوید ووکامرس فعال است.';
			}
		}
	}

	$sizes      = noyan_get_attribute_terms( 'pa_size' );
	$sample_id  = noyan_get_sample_variable_id();
	$sample     = $sample_id ? wc_get_product( $sample_id ) : null;
	$size_text  = implode( ', ', wp_list_pluck( $sizes, 'name' ) );
	$color_text = noyan_colors_text();
	$edit_url   = $sample_id ? get_edit_post_link( $sample_id, 'url' ) : '';
	$view_url   = $sample_id ? get_permalink( $sample_id ) : '';
	$attrs_url  = admin_url( 'edit.php?post_type=product&page=product_attributes' );
	?>
	<div class="wrap" dir="rtl" style="max-width:1100px">
		<h1>ویژگی‌های محصول نویان</h1>
		<p>سایزها و رنگ‌ها را اینجا تغییر بدهید. محصول نمونهٔ متغیر به‌صورت خودکار با همین ویژگی‌ها همگام می‌شود.</p>

		<?php if ( $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>
		<?php if ( $error ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
		<?php endif; ?>

		<div style="display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:24px;align-items:start">
			<form method="post" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px">
				<?php wp_nonce_field( 'noyan_variations_save', 'noyan_variations_nonce' ); ?>
				<input type="hidden" name="noyan_variations_action" value="save">

				<h2 style="margin-top:0">سایزها</h2>
				<input type="text" name="noyan_sizes" value="<?php echo esc_attr( $size_text ); ?>" class="regular-text" style="width:100%;direction:ltr;text-align:left" placeholder="S, M, L, XL, XXL">
				<p class="description">با کاما جدا کنید. ترتیب همین‌جا ترتیب نمایش در محصول است.</p>

				<h2>رنگ‌ها</h2>
				<textarea name="noyan_colors" rows="9" style="width:100%;direction:ltr;text-align:left;font-family:monospace" placeholder="مشکی | #171717"><?php echo esc_textarea( $color_text ); ?></textarea>
				<p class="description">هر خط یک رنگ: نام | کد رنگ. اگر کد رنگ ننویسید، رنگ تقریبی خودکار انتخاب می‌شود.</p>

				<?php submit_button( 'ذخیرهٔ ویژگی‌ها' ); ?>
			</form>

			<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px">
				<h2 style="margin-top:0">محصول متغیر نمونه</h2>
				<?php if ( $sample ) : ?>
					<p><strong><?php echo esc_html( $sample->get_name() ); ?></strong></p>
					<p>تعداد تنوع‌ها: <?php echo esc_html( number_format_i18n( count( $sample->get_children() ) ) ); ?></p>
					<p>
						<?php if ( $edit_url ) : ?><a class="button" href="<?php echo esc_url( $edit_url ); ?>">ویرایش محصول</a><?php endif; ?>
						<?php if ( $view_url ) : ?><a class="button" href="<?php echo esc_url( $view_url ); ?>" target="_blank" rel="noopener">مشاهده</a><?php endif; ?>
					</p>
				<?php else : ?>
					<p>هنوز محصول نمونه ساخته نشده است.</p>
				<?php endif; ?>

				<form method="post" style="margin-top:12px">
					<?php wp_nonce_field( 'noyan_variations_save', 'noyan_variations_nonce' ); ?>
					<input type="hidden" name="noyan_variations_action" value="rebuild">
					<?php submit_button( 'ساخت / به‌روزرسانی محصول نمونه', 'secondary', 'submit', false ); ?>
				</form>

				<hr>
				<p><a href="<?php echo esc_url( $attrs_url ); ?>">ویژگی‌های ووکامرس</a></p>
				<p class="description">اگر سایز یا رنگی را در صفحهٔ ویژگی‌های ووکامرس اضافه یا حذف کنید، محصول نمونه به‌صورت خودکار به‌روز می‌شود.</p>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Keep the sample product in sync when an attribute term changes in WooCommerce.
 *
 * @param int    $term_id  Term ID.
 * @param int    $tt_id    Term taxonomy ID.
 * @param string $taxonomy Taxonomy.
 */
function noyan_attribute_term_changed( $term_id, $tt_id, $taxonomy ) {
	if ( ! in_array( $taxonomy, array( 'pa_size', 'pa_color' ), true ) ) {
		return;
	}

	if ( get_option( 'noyan_variations_version' ) !== NOYAN_VERSION ) {
		return;
	}

	noyan_sync_sample_variable_product();
}
add_action( 'created_term', 'noyan_attribute_term_changed', 20, 3 );
add_action( 'edited_term', 'noyan_attribute_term_changed', 20, 3 );
add_action( 'delete_term', 'noyan_attribute_term_changed', 20, 3 );
