<?php
/**
 * WooCommerce integration and product card markup.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add Toman as a WooCommerce currency.
 *
 * @param array $currencies Currencies.
 * @return array
 */
function noyan_add_toman( $currencies ) {
	$currencies['IRT'] = 'تومان';
	return $currencies;
}
add_filter( 'woocommerce_currencies', 'noyan_add_toman' );

/**
 * Toman symbol.
 *
 * @param string $symbol   Symbol.
 * @param string $currency Currency code.
 * @return string
 */
function noyan_toman_symbol( $symbol, $currency ) {
	if ( 'IRT' === $currency ) {
		return 'تومان';
	}
	return $symbol;
}
add_filter( 'woocommerce_currency_symbol', 'noyan_toman_symbol', 10, 2 );

/**
 * Keep the header cart counter in sync with AJAX add-to-cart.
 *
 * @param array $fragments Fragments.
 * @return array
 */
function noyan_cart_count_fragment( $fragments ) {
	$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;

	$fragments['span[data-cart-count]'] = '<span class="count" data-cart-count' . ( $count ? '' : ' hidden' ) . '>' . esc_html( number_format_i18n( $count ) ) . '</span>';

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'noyan_cart_count_fragment' );

/**
 * Products query helper.
 *
 * @param int    $limit   Number of products.
 * @param string $orderby date|popularity|featured|price.
 * @return array
 */
function noyan_get_products( $limit = 8, $orderby = 'date' ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$args = array(
		'status'   => 'publish',
		'limit'    => max( 1, (int) $limit ),
		'paginate' => false,
		'order'    => 'DESC',
	);

	if ( 'popularity' === $orderby ) {
		$args['orderby'] = 'popularity';
	} elseif ( 'featured' === $orderby ) {
		$args['featured'] = true;
		$args['orderby']  = 'date';
	} elseif ( 'price' === $orderby ) {
		$args['orderby'] = 'price';
		$args['order']   = 'ASC';
	} else {
		$args['orderby'] = 'date';
	}

	$products = wc_get_products( $args );

	if ( empty( $products ) && 'featured' === $orderby ) {
		$args['featured'] = false;
		$products         = wc_get_products( $args );
	}

	return is_array( $products ) ? $products : array();
}

/**
 * Persian colour names to hex.
 *
 * @param string $name Colour name.
 * @return string
 */
function noyan_color_hex( $name ) {
	$name = trim( $name );
	$map  = array(
		'مشکی'   => '#171717',
		'سفید'   => '#f6f6f3',
		'خاکی'   => '#a97c5b',
		'سبز'    => '#2f5d4a',
		'زیتونی' => '#6b7150',
		'کرم'    => '#e8ddc7',
		'طوسی'   => '#9aa0a0',
		'خاکستری'=> '#8d9494',
		'آبی'    => '#3b5d7a',
		'سرمه‌ای'=> '#24344d',
		'قهوه‌ای'=> '#6b4b3a',
		'قرمز'   => '#8f2f2f',
		'بژ'     => '#d8c3a5',
		'نقره‌ای'=> '#c9c9c9',
		'صورتی'  => '#d8a3ad',
		'بنفش'   => '#6b4f7a',
		'نارنجی' => '#c06a35',
	);

	return isset( $map[ $name ] ) ? $map[ $name ] : '#b7d7c5';
}

/**
 * Product colours.
 *
 * @param WC_Product $product Product.
 * @return array
 */
function noyan_product_colors( $product ) {
	$colors = array();

	$terms = get_the_terms( $product->get_id(), 'pa_color' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$hex = get_term_meta( $term->term_id, 'color', true );
			if ( ! $hex || ! preg_match( '/^#([a-f0-9]{3}){1,2}$/i', $hex ) ) {
				$hex = noyan_color_hex( $term->name );
			}
			$colors[] = array( 'name' => $term->name, 'hex' => $hex );
		}
	}

	if ( ! $colors ) {
		$raw = $product->get_attribute( 'color' );
		if ( ! $raw ) {
			$raw = $product->get_attribute( 'رنگ' );
		}
		if ( $raw ) {
			foreach ( array_filter( array_map( 'trim', explode( ',', $raw ) ) ) as $name ) {
				$colors[] = array( 'name' => $name, 'hex' => noyan_color_hex( $name ) );
			}
		}
	}

	return $colors;
}

/**
 * Product sizes.
 *
 * @param WC_Product $product Product.
 * @return array
 */
function noyan_product_sizes( $product ) {
	$sizes = array();

	$terms = get_the_terms( $product->get_id(), 'pa_size' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$sizes[] = $term->name;
		}
	}

	if ( ! $sizes ) {
		$raw = $product->get_attribute( 'size' );
		if ( ! $raw ) {
			$raw = $product->get_attribute( 'سایز' );
		}
		if ( $raw ) {
			$sizes = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
		}
	}

	return array_values( array_unique( $sizes ) );
}

/**
 * First product category name.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function noyan_product_cat_name( $product ) {
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		return $terms[0]->name;
	}
	return 'محصول';
}

/**
 * Product card.
 *
 * @param WC_Product|int $product Product or ID.
 * @param bool           $reveal  Add reveal animation.
 * @return string
 */
function noyan_product_card( $product, $reveal = false ) {
	if ( is_numeric( $product ) ) {
		$product = wc_get_product( $product );
	}
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$id       = $product->get_id();
	$link     = get_permalink( $id );
	$name     = $product->get_name();
	$cat      = noyan_product_cat_name( $product );
	$colors   = noyan_product_colors( $product );
	$sizes    = noyan_product_sizes( $product );
	$is_new   = ( time() - get_post_time( 'U', false, $id ) ) < ( 30 * DAY_IN_SECONDS );
	$on_sale  = $product->is_on_sale();
	$in_stock = $product->is_in_stock();
	$simple   = $product->is_type( 'simple' ) && $product->is_purchasable() && $in_stock;

	$badge = '';
	if ( $on_sale ) {
		$badge = '<span class="badge sale">حراج</span>';
	} elseif ( $is_new ) {
		$badge = '<span class="badge new">جدید</span>';
	}

	$add = '';
	if ( $simple ) {
		$add = '<a href="' . esc_url( $product->add_to_cart_url() ) . '" data-quantity="1" data-product_id="' . esc_attr( $id ) . '" class="cm-add button add_to_cart_button ajax_add_to_cart" rel="nofollow">' . noyan_icon( 'plus', 15 ) . '<span>افزودن</span></a>';
	} elseif ( $in_stock ) {
		$add = '<a href="' . esc_url( $link ) . '" class="cm-add"><span>انتخاب گزینه‌ها</span></a>';
	} else {
		$add = '<span class="cm-add disabled"><span>ناموجود</span></span>';
	}

	$swatches = '';
	foreach ( array_slice( $colors, 0, 3 ) as $color ) {
		$swatches .= '<span class="swatch" style="background:' . esc_attr( $color['hex'] ) . '" title="' . esc_attr( $color['name'] ) . '"></span>';
	}

	$reveal_attr = $reveal ? ' data-reveal' : '';

	ob_start();
	?>
	<article class="card"<?php echo $reveal_attr; // phpcs:ignore ?>>
		<div class="card-media">
			<a class="cm-link" href="<?php echo esc_url( $link ); ?>" aria-label="<?php echo esc_attr( $name ); ?>">
				<?php echo $product->get_image( 'noyan-card', array( 'class' => 'cm-shot', 'alt' => $name, 'loading' => 'lazy' ) ); // phpcs:ignore ?>
			</a>
			<span class="cm-glow" aria-hidden="true"></span>
			<?php echo $badge; // phpcs:ignore ?>
			<button type="button" class="wish" data-wish="<?php echo esc_attr( $id ); ?>" aria-label="افزودن به علاقه‌مندی‌ها"><?php echo noyan_icon( 'heart', 15 ); // phpcs:ignore ?></button>
			<div class="cm-reveal">
				<div class="cm-head">
					<span class="cm-label">رنگ‌بندی</span>
					<span class="cm-count"><?php echo esc_html( number_format_i18n( count( $colors ) ) ); ?> رنگ</span>
				</div>
				<div class="cm-colors">
					<?php if ( $colors ) : ?>
						<?php foreach ( $colors as $i => $color ) : ?>
							<button type="button" class="cw" data-cw="<?php echo esc_attr( $color['name'] ); ?>" title="<?php echo esc_attr( $color['name'] ); ?>" aria-label="رنگ <?php echo esc_attr( $color['name'] ); ?>" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>"><i style="--c:<?php echo esc_attr( $color['hex'] ); ?>"></i><span><?php echo esc_html( $color['name'] ); ?></span></button>
						<?php endforeach; ?>
					<?php else : ?>
						<span class="cm-empty">رنگ‌بندی در صفحهٔ محصول</span>
					<?php endif; ?>
				</div>
				<div class="cm-foot">
					<div class="cm-sizes">
						<span class="cm-sizes-label">سایز</span>
						<?php if ( $sizes ) : ?>
							<?php foreach ( $sizes as $i => $size ) : ?>
								<button type="button" class="sz" data-sz="<?php echo esc_attr( $size ); ?>" title="سایز <?php echo esc_attr( $size ); ?>" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>"><?php echo esc_html( $size ); ?></button>
							<?php endforeach; ?>
						<?php else : ?>
							<span class="cm-empty">—</span>
						<?php endif; ?>
					</div>
					<?php echo $add; // phpcs:ignore ?>
				</div>
			</div>
		</div>
		<div class="card-info">
			<span class="card-cat"><?php echo esc_html( $cat ); ?></span>
			<a class="card-name" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $name ); ?></a>
			<div class="card-row">
				<div class="price"><?php echo $product->get_price_html(); // phpcs:ignore ?></div>
				<span class="card-colors">
					<span class="swatches"><?php echo $swatches; // phpcs:ignore ?></span>
					<?php if ( $colors ) : ?>
						<em><?php echo esc_html( number_format_i18n( count( $colors ) ) ); ?> رنگ</em>
					<?php endif; ?>
				</span>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Cart count fragment.
 *
 * @param array $fragments Fragments.
 * @return array
 */
function noyan_cart_count_fragment( $fragments ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $fragments;
	}
	$count = WC()->cart->get_cart_contents_count();
	$fragments['span[data-cart-count]'] = '<span class="count" data-cart-count>' . esc_html( number_format_i18n( $count ) ) . '</span>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'noyan_cart_count_fragment' );

/**
 * Persian add-to-cart labels.
 *
 * @param string $text Text.
 * @return string
 */
function noyan_add_to_cart_text( $text ) {
	return 'افزودن به سبد';
}
add_filter( 'woocommerce_product_add_to_cart_text', 'noyan_add_to_cart_text' );
add_filter( 'woocommerce_product_single_add_to_cart_text', 'noyan_add_to_cart_text' );

/**
 * Sale badge label.
 *
 * @param string $html Badge HTML.
 * @return string
 */
function noyan_sale_flash( $html ) {
	return '<span class="onsale">حراج</span>';
}
add_filter( 'woocommerce_sale_flash', 'noyan_sale_flash' );

/**
 * Remove the default sidebar.
 */
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * AJAX product search for the header overlay.
 */
function noyan_ajax_search() {
	check_ajax_referer( 'noyan_ajax', 'nonce' );

	$term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
	$out  = array();

	if ( strlen( $term ) >= 2 && function_exists( 'wc_get_product' ) ) {
		$query = new WP_Query( array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $term,
			'posts_per_page' => 6,
			'no_found_rows'  => true,
		) );

		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post->ID );
			if ( ! $product ) {
				continue;
			}
			$out[] = array(
				'name'  => $product->get_name(),
				'url'   => get_permalink( $product->get_id() ),
				'price' => wp_strip_all_tags( $product->get_price_html() ),
				'cat'   => noyan_product_cat_name( $product ),
				'image' => $product->get_image( 'thumbnail' ),
			);
		}
	}

	wp_send_json_success( $out );
}
add_action( 'wp_ajax_noyan_search', 'noyan_ajax_search' );
add_action( 'wp_ajax_nopriv_noyan_search', 'noyan_ajax_search' );

/**
 * AJAX wishlist contents.
 */
function noyan_ajax_wishlist() {
	check_ajax_referer( 'noyan_ajax', 'nonce' );

	$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
	$ids = array_slice( array_filter( array_unique( $ids ) ), 0, 30 );

	$items = array();
	if ( ! function_exists( 'wc_get_product' ) ) {
		wp_send_json_success( $items );
	}

	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( ! $product ) {
			continue;
		}
		$items[] = array(
			'id'    => $id,
			'name'  => $product->get_name(),
			'url'   => get_permalink( $id ),
			'price' => wp_strip_all_tags( $product->get_price_html() ),
			'image' => $product->get_image( 'thumbnail' ),
		);
	}

	wp_send_json_success( $items );
}
add_action( 'wp_ajax_noyan_wishlist', 'noyan_ajax_wishlist' );
add_action( 'wp_ajax_nopriv_noyan_wishlist', 'noyan_ajax_wishlist' );

/**
 * Newsletter subscription (stores emails and notifies the shop).
 */
function noyan_ajax_newsletter() {
	check_ajax_referer( 'noyan_ajax', 'nonce' );

	$email = isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! $email ) {
		wp_send_json_error( array( 'message' => 'ایمیل را وارد کن.' ) );
	}

	$list   = get_option( 'noyan_newsletter', array() );
	$list   = is_array( $list ) ? $list : array();
	$list[] = array( 'value' => $email, 'date' => current_time( 'mysql' ) );
	update_option( 'noyan_newsletter', array_slice( $list, -2000 ), false );

	wp_send_json_success( array( 'message' => 'ثبت شد؛ ممنون!' ) );
}
add_action( 'wp_ajax_noyan_newsletter', 'noyan_ajax_newsletter' );
add_action( 'wp_ajax_nopriv_noyan_newsletter', 'noyan_ajax_newsletter' );

/**
 * Products per page.
 *
 * @return int
 */
function noyan_products_per_page() {
	return 12;
}
add_filter( 'loop_shop_per_page', 'noyan_products_per_page', 20 );

/**
 * Four columns on shop archives.
 *
 * @return int
 */
function noyan_loop_columns() {
	return 4;
}
add_filter( 'loop_shop_columns', 'noyan_loop_columns' );
