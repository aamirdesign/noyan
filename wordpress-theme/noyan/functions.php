<?php
/**
 * Noyan theme functions.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NOYAN_VERSION', '1.7.1' );
define( 'NOYAN_DIR', get_template_directory() );
define( 'NOYAN_URI', get_template_directory_uri() );

/**
 * Read a theme mod with a default.
 *
 * @param string $key     Setting key without the noyan_ prefix.
 * @param mixed  $default Default value.
 * @return mixed
 */
function noyan_mod( $key, $default = '' ) {
	return get_theme_mod( 'noyan_' . $key, $default );
}

/**
 * Whether a built-in section is enabled in the customizer.
 *
 * @param string $key     Section key without the show_ prefix.
 * @param bool   $default Default state.
 * @return bool
 */
function noyan_show( $key, $default = true ) {
	$value = get_theme_mod( 'noyan_show_' . $key, $default ? 1 : 0 );

	return (bool) $value;
}

/**
 * Check whether a post was built with Elementor.
 *
 * @param int $post_id Optional post ID.
 * @return bool
 */
function noyan_is_elementor_page( $post_id = 0 ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();

	if ( ! $post_id || ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}

	$document = \Elementor\Plugin::$instance->documents->get( $post_id );

	return $document && $document->is_built_with_elementor();
}

/**
 * Whether the Elementor editor or its preview iframe is rendering.
 *
 * The editor loads the page inside an iframe with an `elementor-preview`
 * query argument. Forcing the theme front page there breaks the editor and
 * shows the "could not load" / safe-mode dialog.
 *
 * @return bool
 */
function noyan_is_elementor_editor() {
	if ( isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}

	if ( ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}

	$elementor = \Elementor\Plugin::$instance;

	if ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() ) {
		return true;
	}

	if ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() ) {
		return true;
	}

	return false;
}

/**
 * Keep the built-in front page template when its sections are enabled.
 *
 * Elementor's Canvas template bypasses the theme header/footer and
 * front-page.php. When the site owner wants the built-in sections
 * (or both), the theme template must win so the switches keep working.
 *
 * @param string $template Template path.
 * @return string
 */
function noyan_front_page_template( $template ) {
	if ( ! is_front_page() ) {
		return $template;
	}

	// Elementor's editor iframe must receive the page content, not the
	// built-in sections, otherwise the editor cannot load the document.
	if ( noyan_is_elementor_editor() ) {
		$front = locate_template( 'front-page.php' );
		$page  = locate_template( 'page.php' );

		if ( $front && $page && realpath( $template ) === realpath( $front ) ) {
			return $page;
		}

		return $template;
	}

	$mode = noyan_mod( 'home_mode', 'sections' );

	if ( ! in_array( $mode, array( 'sections', 'both' ), true ) ) {
		return $template;
	}

	$front = locate_template( 'front-page.php' );

	return $front ? $front : $template;
}
add_filter( 'template_include', 'noyan_front_page_template', 99 );

/**
 * Convert Latin digits to Persian digits.
 *
 * @param string|int $value Value.
 * @return string
 */
function noyan_fa_num( $value ) {
	return strtr( (string) $value, array(
		'0' => '۰',
		'1' => '۱',
		'2' => '۲',
		'3' => '۳',
		'4' => '۴',
		'5' => '۵',
		'6' => '۶',
		'7' => '۷',
		'8' => '۸',
		'9' => '۹',
	) );
}

/**
 * Persian digits for localized numbers (counts, pagination, etc.).
 *
 * @param string $formatted Formatted number.
 * @return string
 */
function noyan_filter_i18n_number( $formatted ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $formatted;
	}
	return noyan_fa_num( $formatted );
}
add_filter( 'number_format_i18n', 'noyan_filter_i18n_number', 20 );

/**
 * Persian digits inside WooCommerce prices.
 *
 * @param string $formatted Formatted price.
 * @return string
 */
function noyan_filter_woo_price_digits( $formatted ) {
	return noyan_fa_num( $formatted );
}
add_filter( 'formatted_woocommerce_price', 'noyan_filter_woo_price_digits', 20 );

/**
 * Theme setup.
 */
function noyan_setup() {
	load_theme_textdomain( 'noyan', NOYAN_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 120,
		'width'       => 120,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );

	// WooCommerce.
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary'         => 'منوی اصلی',
		'footer_shop'     => 'فوتر — فروشگاه',
		'footer_about'    => 'فوتر — نویان',
		'footer_support'  => 'فوتر — پشتیبانی',
	) );

	add_image_size( 'noyan-card', 600, 750, true );
	add_image_size( 'noyan-wide', 1400, 900, true );
	add_image_size( 'noyan-square', 700, 700, true );
}
add_action( 'after_setup_theme', 'noyan_setup' );

/**
 * Register header/footer/single/archive locations for Elementor Pro.
 *
 * @param object $manager Elementor theme manager.
 */
function noyan_elementor_locations( $manager ) {
	if ( method_exists( $manager, 'register_all_core_location' ) ) {
		$manager->register_all_core_location();
	}
}
add_action( 'elementor/theme/register_locations', 'noyan_elementor_locations' );

/**
 * Force Persian RTL attributes even on an English WordPress install.
 *
 * @param string $output Language attributes.
 * @return string
 */
function noyan_language_attributes( $output ) {
	return 'lang="fa-IR" dir="rtl"';
}
add_filter( 'language_attributes', 'noyan_language_attributes' );

/**
 * Front-end assets.
 */
function noyan_assets() {
	wp_enqueue_style( 'noyan-base', NOYAN_URI . '/assets/css/base.css', array(), NOYAN_VERSION );
	wp_enqueue_style( 'noyan-theme', NOYAN_URI . '/assets/css/theme.css', array( 'noyan-base' ), NOYAN_VERSION );

	$css = noyan_dynamic_css();
	if ( $css ) {
		wp_add_inline_style( 'noyan-theme', $css );
	}

	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_script( 'wc-add-to-cart' );
		wp_enqueue_script( 'wc-cart-fragments' );
	}

	wp_enqueue_script( 'noyan', NOYAN_URI . '/assets/js/noyan.js', array(), NOYAN_VERSION, true );

	$shop_url     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	$cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '';
	$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '';
	$shop_url     = $shop_url ? $shop_url : home_url( '/shop/' );
	$cart_url     = $cart_url ? $cart_url : home_url( '/cart/' );
	$checkout_url = $checkout_url ? $checkout_url : home_url( '/checkout/' );

	wp_localize_script( 'noyan', 'NOYAN_WP', array(
		'homeUrl'     => home_url( '/' ),
		'shopUrl'     => $shop_url,
		'cartUrl'     => $cart_url,
		'checkoutUrl' => $checkout_url,
		'isWoo'       => class_exists( 'WooCommerce' ) ? '1' : '',
		'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
		'nonce'       => wp_create_nonce( 'noyan_ajax' ),
		'i18n'        => array(
			'emptyCart'   => 'سبد خرید شما خالی است.',
			'added'       => 'به سبد خرید اضافه شد',
			'copied'      => 'کپی شد',
			'error'       => 'مشکلی پیش آمد؛ دوباره تلاش کنید.',
			'searchEmpty' => noyan_mod( 'search_empty', 'عبارت مورد نظر را بنویس و Enter بزن.' ),
			'searchNone'  => 'چیزی پیدا نشد؛ عبارت دیگری را امتحان کن.',
			'searchFail'  => 'جست‌وجو ممکن نشد؛ دوباره تلاش کن.',
			'wishEmpty'   => noyan_mod( 'wish_empty', 'محصولی را با قلب ذخیره کن تا اینجا ببینی.' ),
			'newsletter'  => 'ثبت شد؛ ممنون!',
		),
	) );
}
add_action( 'wp_enqueue_scripts', 'noyan_assets', 20 );

/**
 * Preload the main font.
 */
function noyan_preload_font() {
	echo '<link rel="preload" href="' . esc_url( NOYAN_URI . '/assets/fonts/Vazirmatn.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}
add_action( 'wp_head', 'noyan_preload_font', 1 );

/**
 * Apply the saved colour scheme before first paint.
 */
function noyan_theme_boot_script() {
	$default = noyan_mod( 'default_theme', 'auto' );
	?>
	<script>
	(function () {
		try {
			var saved = localStorage.getItem("noyan-theme");
			var fallback = <?php echo wp_json_encode( $default ); ?>;
			var mode = saved;
			if (mode !== "dark" && mode !== "light") {
				if (fallback === "dark" || fallback === "light") {
					mode = fallback;
				} else {
					mode = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
				}
			}
			document.documentElement.setAttribute("data-theme", mode);
		} catch (e) {}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'noyan_theme_boot_script', 2 );

/**
 * Build CSS variables from the customizer.
 *
 * @return string
 */
function noyan_dynamic_css() {
	$deep  = noyan_mod( 'color_deep', '#0B3D2E' );
	$brand = noyan_mod( 'color_brand', '#006B4F' );
	$mint  = noyan_mod( 'color_mint', '#B7D7C5' );
	$bg    = noyan_mod( 'color_bg', '#F5F3ED' );

	$deep  = $deep ? $deep : '#0B3D2E';
	$brand = $brand ? $brand : '#006B4F';
	$mint  = $mint ? $mint : '#B7D7C5';
	$bg    = $bg ? $bg : '#F5F3ED';

	$vars = array(
		'--bone'         => $bg,
		'--deep'         => $deep,
		'--forest'       => $deep,
		'--ink'          => $deep,
		'--green'        => $deep,
		'--lime'         => $brand,
		'--brand'        => $brand,
		'--brand-deep'   => $deep,
		'--mint'         => $mint,
		'--mint-surface' => $mint,
		'--sage'         => $mint,
	);

	$css = ':root{';
	foreach ( $vars as $name => $value ) {
		$css .= $name . ':' . $value . ';';
	}
	$css .= '}';

	// Light surfaces derived from the brand colour.
	$css .= ':root{--lime-soft:color-mix(in srgb,' . $brand . ' 9%,#fff);--brand-soft:color-mix(in srgb,' . $brand . ' 9%,#fff);}';

	return $css;
}

/**
 * Fallback primary menu.
 *
 * @param array $args Menu arguments.
 */
function noyan_primary_fallback( $args = array() ) {
	$items = array(
		array( home_url( '/' ), 'خانه', is_front_page() ),
		array( noyan_shop_url(), 'فروشگاه', function_exists( 'is_shop' ) && is_shop() ),
		array( home_url( '/#collections' ), 'کالکشن‌ها', false ),
		array( noyan_page_url( 'about', home_url( '/about/' ) ), 'داستان نویان', is_page( 'about' ) ),
		array( noyan_page_url( 'contact', home_url( '/contact/' ) ), 'تماس', is_page( 'contact' ) ),
	);

	$class = isset( $args['menu_class'] ) && $args['menu_class'] ? $args['menu_class'] : 'nav-menu';
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( $items as $item ) {
		echo '<li><a href="' . esc_url( $item[0] ) . '"' . ( $item[2] ? ' class="active"' : '' ) . '>' . esc_html( $item[1] ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Fallback footer menu.
 *
 * @param string $which shop|about|support.
 */
function noyan_footer_fallback( $which = 'shop' ) {
	$contact = noyan_page_url( 'contact', home_url( '/contact/' ) );

	$sets = array(
		'shop'    => array(
			array( noyan_shop_url(), 'همهٔ محصولات' ),
			array( noyan_shop_url( 'هودی' ), 'هودی' ),
			array( noyan_shop_url( 'تی‌شرت' ), 'تی‌شرت' ),
			array( noyan_shop_url( 'کاپشن' ), 'کاپشن' ),
			array( noyan_shop_url( 'شلوار' ), 'شلوار' ),
			array( noyan_shop_url( 'اکسسوری' ), 'اکسسوری' ),
		),
		'about'   => array(
			array( noyan_page_url( 'about', home_url( '/about/' ) ), 'داستان ما' ),
			array( $contact, 'تماس با ما' ),
			array( home_url( '/#reviews' ), 'نظر مشتریان' ),
			array( noyan_cart_url(), 'سبد خرید' ),
		),
		'support' => array(
			array( $contact . '#faq', 'ارسال و مرجوعی' ),
			array( $contact . '#faq', 'راهنمای سایز' ),
			array( $contact, 'پیگیری سفارش' ),
			array( noyan_whatsapp_url(), 'مشاوره در واتساپ' ),
		),
	);

	$items = isset( $sets[ $which ] ) ? $sets[ $which ] : $sets['shop'];
	echo '<ul class="f-links">';
	foreach ( $items as $item ) {
		echo '<li><a href="' . esc_url( $item[0] ) . '">' . esc_html( $item[1] ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Body classes.
 *
 * @param array $classes Classes.
 * @return array
 */
function noyan_body_classes( $classes ) {
	$classes[] = 'noyan';
	$classes[] = 'rtl';
	if ( class_exists( 'WooCommerce' ) ) {
		$classes[] = 'noyan-has-woo';
	}
	return $classes;
}
add_filter( 'body_class', 'noyan_body_classes' );

/**
 * Excerpt length.
 *
 * @return int
 */
function noyan_excerpt_length() {
	return 28;
}
add_filter( 'excerpt_length', 'noyan_excerpt_length' );

/**
 * Admin notice when WooCommerce is missing.
 */
function noyan_woocommerce_notice() {
	if ( class_exists( 'WooCommerce' ) || ! current_user_can( 'install_plugins' ) ) {
		return;
	}
	$url = admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
	echo '<div class="notice notice-warning"><p><strong>قالب نویان:</strong> برای فعال‌شدن فروشگاه، سبد خرید و صفحهٔ محصول، افزونهٔ <a href="' . esc_url( $url ) . '">WooCommerce</a> را نصب و فعال کنید.</p></div>';
}
add_action( 'admin_notices', 'noyan_woocommerce_notice' );

require_once NOYAN_DIR . '/inc/template-tags.php';
require_once NOYAN_DIR . '/inc/customizer.php';
require_once NOYAN_DIR . '/inc/setup.php';
require_once NOYAN_DIR . '/inc/woocommerce.php';
require_once NOYAN_DIR . '/inc/variations.php';
require_once NOYAN_DIR . '/inc/contact.php';
require_once NOYAN_DIR . '/inc/checkout.php';
require_once NOYAN_DIR . '/inc/inventory-bot.php';
