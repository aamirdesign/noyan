<?php
/**
 * One-time theme setup: pages, menu, shop settings and product categories.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create a page if it does not exist.
 *
 * @param string $slug    Slug.
 * @param string $title   Title.
 * @param string $content Content.
 * @return int Page ID.
 */
function noyan_ensure_page( $slug, $title, $content = '' ) {
	$page = get_page_by_path( $slug );
	if ( $page instanceof WP_Post ) {
		return (int) $page->ID;
	}

	$id = wp_insert_post( array(
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'page',
	) );

	return is_wp_error( $id ) ? 0 : (int) $id;
}

/**
 * Run the setup once.
 */
function noyan_run_setup() {
	if ( get_option( 'noyan_setup_version' ) === NOYAN_VERSION ) {
		return;
	}

	$about_content = '<h2>از یک ایده تا بوتیک نویان</h2>
<p>نویان از یک علاقهٔ ساده شروع شد: لباس‌هایی که هم راحت باشند، هم شخصیت داشته باشند. کاکا امیر با یک رک کوچک در سبزوار شروع کرد و امروز نویان برای کسانی لباس می‌سازد که می‌خواهند متفاوت دیده شوند.</p>
<h2>چرا نویان؟</h2>
<p>ما به پارچه، دوخت و فرم اهمیت می‌دهیم. هر قطعه در تعداد محدود تولید می‌شود تا کیفیت قابل کنترل باشد. اگر سایزت را مطمئن نیستی، در واتساپ کنارتی تا راهنمایی‌ات کنیم.</p>
<h2>حضوری هم ببین</h2>
<p>بوتیک نویان در سبزوار، میدان ال‌احمد، روبه‌روی امیرکبیر ۱۸ آمادهٔ پذیرایی از توست. برای مراجعهٔ حضوری بهتر است قبلش هماهنگ کنی.</p>';

	$home_id     = noyan_ensure_page( 'home', 'خانه', '' );
	$shop_id     = noyan_ensure_page( 'shop', 'فروشگاه', '' );
	$cart_id     = noyan_ensure_page( 'cart', 'سبد خرید', '[woocommerce_cart]' );
	$checkout_id = noyan_ensure_page( 'checkout', 'تسویه‌حساب', '[woocommerce_checkout]' );
	$account_id  = noyan_ensure_page( 'my-account', 'حساب من', '[woocommerce_my_account]' );
	$about_id    = noyan_ensure_page( 'about', 'داستان نویان', $about_content );
	$contact_id  = noyan_ensure_page( 'contact', 'تماس با ما', '' );

	// Front page.
	if ( 'page' !== get_option( 'show_on_front' ) && $home_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
	}

	// Contact page template.
	if ( $contact_id ) {
		update_post_meta( $contact_id, '_wp_page_template', 'page-templates/contact.php' );
	}

	// Site identity on a fresh install only.
	$name = get_option( 'blogname' );
	if ( in_array( $name, array( 'My Blog', 'My Site', 'WordPress', 'وردپرس' ), true ) ) {
		update_option( 'blogname', 'نویان' );
		update_option( 'blogdescription', 'خاص‌ترینا اینجاست' );
	}

	// Pretty permalinks.
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}

	// Primary menu.
	if ( ! has_nav_menu( 'primary' ) ) {
		$menu_name = 'منوی اصلی نویان';
		$menu      = wp_get_nav_menu_object( $menu_name );
		$menu_id   = $menu ? (int) $menu->term_id : 0;

		if ( ! $menu_id ) {
			$created = wp_create_nav_menu( $menu_name );
			if ( ! is_wp_error( $created ) ) {
				$menu_id = (int) $created;
			}
		}

		if ( $menu_id ) {
			$items = array(
				array( $home_id, 'خانه' ),
				array( $shop_id, 'فروشگاه' ),
				array( '', 'کالکشن‌ها', home_url( '/#collections' ) ),
				array( $about_id, 'داستان نویان' ),
				array( $contact_id, 'تماس' ),
			);

			$order = 1;
			foreach ( $items as $item ) {
				$args = array(
					'menu-item-title'  => $item[1],
					'menu-item-status' => 'publish',
					'menu-item-position' => $order++,
				);
				if ( $item[0] ) {
					$args['menu-item-object']    = 'page';
					$args['menu-item-object-id'] = $item[0];
					$args['menu-item-type']      = 'post_type';
				} else {
					$args['menu-item-url']  = $item[2];
					$args['menu-item-type'] = 'custom';
				}
				wp_update_nav_menu_item( $menu_id, 0, $args );
			}

			$locations            = get_theme_mod( 'nav_menu_locations', array() );
			$locations['primary'] = $menu_id;
			set_theme_mod( 'nav_menu_locations', $locations );
		}
	}

	// WooCommerce pages and regional settings.
	if ( class_exists( 'WooCommerce' ) ) {
		if ( $shop_id ) {
			update_option( 'woocommerce_shop_page_id', $shop_id );
		}
		if ( $cart_id ) {
			update_option( 'woocommerce_cart_page_id', $cart_id );
		}
		if ( $checkout_id ) {
			update_option( 'woocommerce_checkout_page_id', $checkout_id );
		}
		if ( $account_id ) {
			update_option( 'woocommerce_myaccount_page_id', $account_id );
		}

		update_option( 'woocommerce_currency', 'IRT' );
		update_option( 'woocommerce_default_country', 'IR' );
		update_option( 'woocommerce_price_num_decimals', 0 );
		update_option( 'woocommerce_currency_pos', 'right_space' );
		update_option( 'woocommerce_price_thousand_sep', '٬' );
		update_option( 'woocommerce_price_decimal_sep', '٫' );
		update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
		update_option( 'woocommerce_cart_redirect_after_add', 'no' );
		update_option( 'woocommerce_calc_taxes', 'no' );

		noyan_create_categories();
	}

	update_option( 'noyan_setup_version', NOYAN_VERSION );
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'noyan_run_setup' );

/**
 * Run setup after a theme update too (e.g. when pulling from Git).
 */
function noyan_maybe_setup() {
	if ( is_admin() && get_option( 'noyan_setup_version' ) !== NOYAN_VERSION ) {
		noyan_run_setup();
	}
}
add_action( 'admin_init', 'noyan_maybe_setup' );

/**
 * Remove retired payment badges (Shetab / cash on delivery) from the footer.
 *
 * Only touches the saved value once per theme version, so the shop owner can
 * still add any badge back from the customizer afterwards.
 */
function noyan_clean_retired_payment_badges() {
	if ( get_option( 'noyan_payment_badges_version' ) === '1' ) {
		return;
	}

	$raw = (string) get_theme_mod( 'noyan_payment_badges', '' );

	if ( '' !== $raw ) {
		$retired = array( 'شتاب', 'پرداخت در محل', 'پرداخت درمحل' );
		$parts   = array_filter( array_map( 'trim', preg_split( '/[،,]/u', $raw ) ) );
		$kept    = array();

		foreach ( $parts as $badge ) {
			if ( ! in_array( $badge, $retired, true ) ) {
				$kept[] = $badge;
			}
		}

		if ( $kept ) {
			set_theme_mod( 'noyan_payment_badges', implode( '، ', $kept ) );
		} else {
			remove_theme_mod( 'noyan_payment_badges' );
		}
	}

	update_option( 'noyan_payment_badges_version', '1' );
}
add_action( 'admin_init', 'noyan_clean_retired_payment_badges' );

/**
 * Create the default product categories.
 */
function noyan_create_categories() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}

	$categories = array(
		'هودی'    => 'hoodie',
		'دورس'    => 'sweat',
		'سویشرت'  => 'crew',
		'تی‌شرت'  => 'tshirt',
		'کاپشن'   => 'jacket',
		'شلوار'   => 'pants',
		'اکسسوری' => 'accessory',
	);

	foreach ( $categories as $name => $slug ) {
		if ( ! term_exists( $name, 'product_cat' ) && ! term_exists( $slug, 'product_cat' ) ) {
			wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
		}
	}
}

/**
 * Create categories once WooCommerce becomes active.
 */
function noyan_maybe_create_categories() {
	if ( class_exists( 'WooCommerce' ) && ! get_option( 'noyan_categories_done' ) ) {
		noyan_create_categories();
		update_option( 'noyan_categories_done', 1 );
	}
}
add_action( 'admin_init', 'noyan_maybe_create_categories', 20 );

/**
 * Normalise a WooCommerce page so it uses the classic shortcode layout.
 *
 * WooCommerce creates its own block-based Cart/Checkout pages on activation and
 * may overwrite the pages the theme created. This restores the Persian title
 * and the classic shortcode only when the page still has the default content.
 *
 * @param int    $page_id   Page ID.
 * @param string $title     Persian title.
 * @param string $shortcode Shortcode content.
 */
function noyan_normalize_woo_page( $page_id, $title, $shortcode ) {
	$page = get_post( $page_id );
	if ( ! $page instanceof WP_Post ) {
		return;
	}

	$english_titles = array( 'Cart', 'Checkout', 'My account', 'Shop' );
	$content        = (string) $page->post_content;
	$is_block       = ( false !== strpos( $content, 'wp:woocommerce/' ) );
	$is_empty       = ( '' === trim( $content ) );

	$args = array( 'ID' => $page_id );

	if ( in_array( $page->post_title, $english_titles, true ) ) {
		$args['post_title'] = $title;
	}

	if ( $shortcode && ( $is_block || $is_empty || false === strpos( $content, '[' ) ) ) {
		$args['post_content'] = $shortcode;
	}

	if ( count( $args ) > 1 ) {
		wp_update_post( $args );
	}
}

/**
 * Assign WooCommerce pages and regional settings after WooCommerce is activated.
 */
function noyan_assign_woo_pages() {
	if ( ! class_exists( 'WooCommerce' ) || get_option( 'noyan_woo_pages_done' ) === NOYAN_VERSION ) {
		return;
	}

	$pages = array(
		'shop'       => array( 'فروشگاه', '', 'woocommerce_shop_page_id' ),
		'cart'       => array( 'سبد خرید', '[woocommerce_cart]', 'woocommerce_cart_page_id' ),
		'checkout'   => array( 'تسویه‌حساب', '[woocommerce_checkout]', 'woocommerce_checkout_page_id' ),
		'my-account' => array( 'حساب من', '[woocommerce_my_account]', 'woocommerce_myaccount_page_id' ),
	);

	foreach ( $pages as $slug => $data ) {
		$page_id = noyan_ensure_page( $slug, $data[0], $data[1] );
		if ( $page_id ) {
			noyan_normalize_woo_page( $page_id, $data[0], $data[1] );
			update_option( $data[2], $page_id );
		}
	}

	update_option( 'woocommerce_currency', 'IRT' );
	update_option( 'woocommerce_default_country', 'IR' );
	update_option( 'woocommerce_price_num_decimals', 0 );
	update_option( 'woocommerce_currency_pos', 'right_space' );
	update_option( 'woocommerce_price_thousand_sep', '٬' );
	update_option( 'woocommerce_price_decimal_sep', '٫' );
	update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
	update_option( 'woocommerce_cart_redirect_after_add', 'no' );
	update_option( 'woocommerce_calc_taxes', 'no' );
	update_option( 'noyan_woo_pages_done', NOYAN_VERSION );

	flush_rewrite_rules();
}
add_action( 'admin_init', 'noyan_assign_woo_pages', 25 );

/**
 * Friendly admin link to the customizer.
 *
 * @param array $links Action links.
 * @return array
 */
function noyan_action_links( $links ) {
	$links[] = '<a href="' . esc_url( admin_url( 'customize.php?autofocus[panel]=noyan_panel' ) ) . '">تنظیمات قالب</a>';
	return $links;
}
add_filter( 'theme_action_links_noyan', 'noyan_action_links' );

/**
 * Fallback favicon tags.
 *
 * WordPress only prints icon links when a Site Icon is chosen in the
 * customizer. The theme ships its own icons, so use them whenever the site
 * icon is missing; this keeps the browser tab and the search results showing
 * the Noyan mark on a fresh install or after a theme update.
 */
function noyan_output_favicons() {
	if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
		return;
	}

	$dir = get_template_directory_uri() . '/assets/img/';
	?>
	<link rel="icon" href="<?php echo esc_url( $dir . 'favicon-32.png' ); ?>" sizes="32x32" type="image/png">
	<link rel="icon" href="<?php echo esc_url( $dir . 'favicon-16.png' ); ?>" sizes="16x16" type="image/png">
	<link rel="icon" href="<?php echo esc_url( $dir . 'favicon-48.png' ); ?>" sizes="48x48" type="image/png">
	<link rel="apple-touch-icon" href="<?php echo esc_url( $dir . 'apple-touch-icon.png' ); ?>">
	<?php
}
add_action( 'wp_head', 'noyan_output_favicons', 5 );
