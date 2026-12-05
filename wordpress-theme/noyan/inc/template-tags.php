<?php
/**
 * Template helpers and small UI components.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inline SVG icon.
 *
 * @param string $name Icon name.
 * @param int    $size Pixel size.
 * @return string
 */
function noyan_icon( $name, $size = 17 ) {
	$s = (int) $size;
	$icons = array(
		'search'     => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
		'cart'       => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1.2 12H4.8L6 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>',
		'heart'      => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 1 0-7.1 7.1L12 21l8.8-8.3a5 5 0 0 0 0-7.1Z"/></svg>',
		'moon'       => '<svg class="ico-moon" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.6 6.6 0 0 0 9.8 9.8Z"/></svg>',
		'sun'        => '<svg class="ico-sun" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>',
		'menu'       => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg>',
		'close'      => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>',
		'arrow-left' => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>',
		'arrow-right'=> '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>',
		'chevron-left'=> '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>',
		'chevron-right'=> '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>',
		'instagram'  => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none"/></svg>',
		'mail'       => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg>',
		'whatsapp'   => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.4 14.1c-.2.7-1.3 1.3-1.9 1.4-.5.1-1.1.1-1.8-.1-5.1-2.1-6.5-6.2-6.6-6.5-.2-.4-.9-1.5-.9-2.9 0-1.4.7-2 1-2.3.2-.3.5-.4.7-.4h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.4 0 .6l-.4.6-.4.4c-.1.1-.3.3-.1.6.3.5 1.1 1.7 2.3 2.7 1.5 1.3 2.7 1.7 3 1.8.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l1.9.9c.4.2.5.3.5.5 0 .1 0 .7-.3 1.4Z"/></svg>',
		'phone'      => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3h3l1.5 4-2 1.5a12 12 0 0 0 6.5 6.5l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A17 17 0 0 1 4.5 5.2 2 2 0 0 1 6.5 3Z"/></svg>',
		'pin'        => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>',
		'clock'      => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
		'star'       => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor"><path d="m12 2.6 2.9 6 6.6.9-4.8 4.6 1.2 6.5-5.9-3.1-5.9 3.1 1.2-6.5L2.5 9.5l6.6-.9 2.9-6Z"/></svg>',
		'plus'       => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
		'check'      => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m4 12.5 5 5L20 6.5"/></svg>',
		'play'       => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="currentColor"><path d="M8.2 5.4c0-1 1.1-1.6 2-1.1l9 5.6a1.3 1.3 0 0 1 0 2.2l-9 5.6c-.9.5-2-.1-2-1.1V5.4Z"/></svg>',
		'truck'      => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>',
		'refresh'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 1 0-2 6"/><path d="M20 5v6h-6"/></svg>',
		'shield'     => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5c0 4.4 3 8 7 10 4-2 7-5.6 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/></svg>',
		'headset'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 13a8 8 0 0 1 16 0"/><path d="M4 13v4a2 2 0 0 0 2 2h1v-6H6a2 2 0 0 0-2 2ZM20 13v4a2 2 0 0 1-2 2h-1v-6h1a2 2 0 0 1 2 2Z"/></svg>',
	);

	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/**
 * Default theme image URL.
 *
 * @param string $file File name.
 * @return string
 */
function noyan_img( $file ) {
	return NOYAN_URI . '/assets/img/' . $file;
}

/**
 * Find a page URL by slug with a fallback.
 *
 * @param string $slug     Page slug.
 * @param string $fallback Fallback URL.
 * @return string
 */
function noyan_page_url( $slug, $fallback = '' ) {
	$page = get_page_by_path( $slug );
	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		return get_permalink( $page );
	}
	return $fallback ? $fallback : home_url( '/' );
}

/**
 * Shop URL, optionally for a product category.
 *
 * @param string $cat Category name or slug.
 * @return string
 */
function noyan_shop_url( $cat = '' ) {
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	if ( ! $shop ) {
		$shop = home_url( '/shop/' );
	}

	if ( ! $cat ) {
		return $shop;
	}

	if ( taxonomy_exists( 'product_cat' ) ) {
		$term = get_term_by( 'slug', $cat, 'product_cat' );
		if ( ! $term ) {
			$term = get_term_by( 'name', $cat, 'product_cat' );
		}
		if ( $term && ! is_wp_error( $term ) ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}

	return add_query_arg( 'product_cat', rawurlencode( $cat ), $shop );
}

/**
 * Cart URL.
 *
 * @return string
 */
function noyan_cart_url() {
	$url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '';
	return $url ? $url : noyan_page_url( 'cart', home_url( '/cart/' ) );
}

/**
 * Checkout URL.
 *
 * @return string
 */
function noyan_checkout_url() {
	$url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '';
	return $url ? $url : noyan_page_url( 'checkout', home_url( '/checkout/' ) );
}

/**
 * My account URL.
 *
 * @return string
 */
function noyan_account_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
}

/**
 * WhatsApp URL.
 *
 * @param string $text Optional message.
 * @return string
 */
function noyan_whatsapp_url( $text = '' ) {
	$number = preg_replace( '/\D+/', '', noyan_mod( 'whatsapp', '989330337993' ) );
	$url    = 'https://wa.me/' . $number;
	if ( $text ) {
		$url .= '?text=' . rawurlencode( $text );
	}
	return $url;
}

/**
 * Phone tel URL.
 *
 * @return string
 */
function noyan_phone_url() {
	$raw = preg_replace( '/\D+/', '', noyan_mod( 'phone_raw', '09330337993' ) );
	if ( 0 === strpos( $raw, '0' ) ) {
		$raw = '98' . substr( $raw, 1 );
	}
	return 'tel:+' . $raw;
}

/**
 * Email address.
 *
 * @return string
 */
function noyan_email() {
	return noyan_mod( 'email', 'amirhossein15606015@gmail.com' );
}

/**
 * Social links markup.
 *
 * @return string
 */
function noyan_social_links() {
	$instagram = noyan_mod( 'instagram', 'https://instagram.com/noyan_boutiq' );
	$email     = noyan_email();
	$whatsapp  = noyan_whatsapp_url();

	$out  = '<div class="socials">';
	$out .= '<a href="' . esc_url( $instagram ) . '" target="_blank" rel="noopener" aria-label="اینستاگرام">' . noyan_icon( 'instagram' ) . '</a>';
	$out .= '<a href="mailto:' . esc_attr( $email ) . '" aria-label="ایمیل">' . noyan_icon( 'mail' ) . '</a>';
	$out .= '<a href="' . esc_url( $whatsapp ) . '" target="_blank" rel="noopener" aria-label="واتساپ">' . noyan_icon( 'whatsapp' ) . '</a>';
	$out .= '</div>';

	return $out;
}

/**
 * Ticker items.
 *
 * @return array
 */
function noyan_ticker_items() {
	$raw = noyan_mod( 'ticker_text', 'ارسال رایگان بالای ۲٬۵۰۰٬۰۰۰ تومان | ارسال به سراسر ایران | تعویض سایز تا ۷ روز | کالکشن پاییز ۱۴۰۵ آنلاین شد' );
	$items = array_filter( array_map( 'trim', explode( '|', $raw ) ) );
	return $items ? $items : array( 'ارسال به سراسر ایران' );
}

/**
 * Render the ticker.
 */
function noyan_ticker() {
	$items = noyan_ticker_items();
	$line  = '';
	foreach ( $items as $item ) {
		$line .= '<span>' . esc_html( $item ) . ' <b>✦</b></span>';
	}
	?>
	<div class="ticker" aria-hidden="true">
		<div class="ticker-track">
			<?php echo $line . $line; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
	<?php
}

/**
 * Star row.
 *
 * @param int $count Number of stars.
 * @param int $size  Size.
 * @return string
 */
function noyan_stars( $count = 5, $size = 13 ) {
	$out = '<span class="stars" aria-hidden="true">';
	for ( $i = 0; $i < $count; $i++ ) {
		$out .= noyan_icon( 'star', $size );
	}
	return $out . '</span>';
}

/**
 * Section header.
 *
 * @param string $eyebrow   Eyebrow.
 * @param string $title     Title.
 * @param string $link_url  Optional link.
 * @param string $link_text Optional link text.
 */
function noyan_section_head( $eyebrow, $title, $link_url = '', $link_text = 'همهٔ محصولات' ) {
	?>
	<div class="sec-head" data-reveal>
		<div>
			<span class="eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
			<h2 class="sec-title"><?php echo esc_html( $title ); ?></h2>
		</div>
		<?php if ( $link_url ) : ?>
			<a class="link-more" href="<?php echo esc_url( $link_url ); ?>"><?php echo esc_html( $link_text ); ?> <?php echo noyan_icon( 'arrow-left', 16 ); // phpcs:ignore ?></a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Contact cards used on the contact page.
 */
function noyan_contact_cards() {
	$phone    = noyan_mod( 'phone_display', '۰۹۳۳ ۰۳۳ ۷۹۹۳' );
	$email    = noyan_email();
	$address  = noyan_mod( 'address', 'خراسان رضوی، سبزوار، میدان ال‌احمد، روبه‌روی امیرکبیر ۱۸، بوتیک نویان' );
	$hours    = noyan_mod( 'hours', 'شنبه تا پنجشنبه · ۱۰ تا ۲۰' );
	?>
	<div class="contact-cards">
		<a class="contact-card" href="<?php echo esc_url( noyan_whatsapp_url() ); ?>" target="_blank" rel="noopener">
			<span class="c-ico"><?php echo noyan_icon( 'whatsapp', 19 ); // phpcs:ignore ?></span>
			<span><small>واتساپ — سریع‌ترین پاسخ</small><b><?php echo esc_html( $phone ); ?></b></span>
		</a>
		<a class="contact-card" href="<?php echo esc_url( noyan_phone_url() ); ?>">
			<span class="c-ico"><?php echo noyan_icon( 'phone', 19 ); // phpcs:ignore ?></span>
			<span><small>تلفن فروشگاه</small><b><?php echo esc_html( $phone ); ?></b></span>
		</a>
		<a class="contact-card" href="mailto:<?php echo esc_attr( $email ); ?>">
			<span class="c-ico"><?php echo noyan_icon( 'mail', 19 ); // phpcs:ignore ?></span>
			<span><small>ایمیل</small><b><?php echo esc_html( $email ); ?></b></span>
		</a>
		<div class="contact-card">
			<span class="c-ico"><?php echo noyan_icon( 'pin', 19 ); // phpcs:ignore ?></span>
			<span><small>آدرس فروشگاه</small><b><?php echo esc_html( $address ); ?></b></span>
		</div>
		<div class="contact-card">
			<span class="c-ico"><?php echo noyan_icon( 'clock', 19 ); // phpcs:ignore ?></span>
			<span><small>ساعات پاسخ‌گویی</small><b><?php echo esc_html( $hours ); ?></b></span>
		</div>
	</div>
	<?php
}

/**
 * Default story images and labels.
 *
 * @return array
 */
function noyan_story_defaults() {
	$defaults = array(
		1  => array( 'image' => 'story.jpg', 'label' => 'ویدیو' ),
		2  => array( 'image' => 'story-2.jpg', 'label' => 'پاییز' ),
		3  => array( 'image' => 'p7.jpg', 'label' => 'استایل' ),
		4  => array( 'image' => 'p1.jpg', 'label' => 'جدید' ),
		5  => array( 'image' => 'p3.jpg', 'label' => 'کالکشن' ),
		6  => array( 'image' => 'p5.jpg', 'label' => 'پرفروش' ),
		7  => array( 'image' => 'drop-1.jpg', 'label' => 'دراپ' ),
		8  => array( 'image' => 'look.jpg', 'label' => 'لوک' ),
		9  => array( 'image' => 'p2.jpg', 'label' => 'ویژه' ),
		10 => array( 'image' => 'p4.jpg', 'label' => 'استایل' ),
	);

	foreach ( $defaults as $i => $story ) {
		$defaults[ $i ]['image'] = noyan_img( $story['image'] );
	}

	return $defaults;
}

/**
 * Stories shown above the hero.
 *
 * The number is controlled in Customizer → استوری‌ها and every
 * image and label can be replaced there.
 *
 * @return array
 */
function noyan_get_stories() {
	$count    = max( 1, min( 10, absint( noyan_mod( 'story_count', 8 ) ) ) );
	$defaults = noyan_story_defaults();
	$stories  = array();

	for ( $i = 1; $i <= $count; $i++ ) {
		$default = isset( $defaults[ $i ] ) ? $defaults[ $i ] : array( 'image' => '', 'label' => '' );
		$image   = noyan_mod( 'story_' . $i . '_img', $default['image'] );

		if ( '' === trim( (string) $image ) ) {
			continue;
		}

		$stories[] = array(
			'image' => $image,
			'label' => noyan_mod( 'story_' . $i . '_label', $default['label'] ),
		);
	}

	return $stories;
}

/**
 * Story viewer markup.
 */
function noyan_story_modal() {
	$items  = noyan_get_stories();
	$video  = noyan_mod( 'story_video', NOYAN_URI . '/assets/video/story.webm' );
	$title  = noyan_mod( 'story_modal_title', 'کالکشن پاییز ۱۴۰۵' );
	$sub    = noyan_mod( 'story_modal_sub', 'خاص‌ترینا اینجاست' );
	$cta    = noyan_mod( 'story_modal_cta_text', 'مشاهده کالکشن' );
	$cta_u  = noyan_mod( 'story_modal_cta_url', '' );
	$cta_u  = $cta_u ? $cta_u : noyan_shop_url();

	if ( ! $items ) {
		return;
	}
	?>
	<div class="story-modal" data-story-modal aria-hidden="true">
		<div class="story-shell" role="dialog" aria-modal="true" aria-label="استوری نویان">
			<div class="story-progress" aria-hidden="true">
				<?php foreach ( $items as $i => $item ) : ?>
					<i class="<?php echo 0 === $i ? 'active' : ''; ?>"></i>
				<?php endforeach; ?>
			</div>
			<video class="story-video" data-story-video src="<?php echo esc_url( $video ); ?>" playsinline muted loop preload="metadata" hidden></video>
			<div class="story-slides" data-story-slides>
				<?php foreach ( $items as $i => $item ) : ?>
					<figure class="<?php echo 0 === $i ? 'active' : ''; ?>"><img src="<?php echo esc_url( $item['image'] ); ?>" alt="<?php echo esc_attr( 'استوری ' . $item['label'] ); ?>"></figure>
				<?php endforeach; ?>
			</div>
			<div class="story-top">
				<img src="<?php echo esc_url( noyan_img( 'logo-rn.png' ) ); ?>" alt="">
				<div><b><?php echo esc_html( noyan_mod( 'brand_fa', 'نویان' ) ); ?></b><span>بوتیک استریت‌ویر · سبزوار</span></div>
			</div>
			<button class="story-close" type="button" data-close-story aria-label="بستن"><?php echo noyan_icon( 'close', 16 ); // phpcs:ignore ?></button>
			<button class="story-zone prev" type="button" data-story-prev aria-label="قبلی"></button>
			<button class="story-zone next" type="button" data-story-next aria-label="بعدی"></button>
			<button class="story-nav prev" type="button" data-story-prev aria-label="قبلی"><?php echo noyan_icon( 'chevron-left', 17 ); // phpcs:ignore ?></button>
			<button class="story-nav next" type="button" data-story-next aria-label="بعدی"><?php echo noyan_icon( 'chevron-right', 17 ); // phpcs:ignore ?></button>
			<div class="story-foot">
				<div><b><?php echo esc_html( $title ); ?></b><span><?php echo esc_html( $sub ); ?></span></div>
				<a class="btn" href="<?php echo esc_url( $cta_u ); ?>"><?php echo esc_html( $cta ); ?></a>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Mobile menu markup.
 */
function noyan_mobile_menu() {
	?>
	<div class="mobile-menu" id="mobileMenu">
		<div class="mm-head">
			<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="brand-fa"><?php echo esc_html( noyan_mod( 'brand_fa', 'نویان' ) ); ?></span>
				<span class="brand-en"><?php echo esc_html( noyan_mod( 'brand_en', 'NOYAN' ) ); ?></span>
			</a>
			<div class="mm-tools">
				<button class="icon-btn theme-btn" type="button" data-theme-toggle aria-label="حالت شب" aria-pressed="false">
					<?php echo noyan_icon( 'moon' ); // phpcs:ignore ?>
					<?php echo noyan_icon( 'sun', 18 ); // phpcs:ignore ?>
				</button>
				<button class="icon-btn" type="button" data-close-menu aria-label="بستن"><?php echo noyan_icon( 'close' ); // phpcs:ignore ?></button>
			</div>
		</div>
		<?php
		wp_nav_menu( array(
			'theme_location' => 'primary',
			'container'      => false,
			'menu_class'     => 'mm-links',
			'fallback_cb'    => 'noyan_primary_fallback',
			'depth'          => 2,
		) );
		?>
		<div class="mm-foot">
			<a class="btn btn-lime btn-block" href="<?php echo esc_url( noyan_shop_url() ); ?>">خرید کالکشن جدید</a>
			<?php echo noyan_social_links(); // phpcs:ignore ?>
		</div>
	</div>
	<?php
}

/**
 * Search overlay.
 */
function noyan_search_modal() {
	$terms = array();
	if ( taxonomy_exists( 'product_cat' ) ) {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 5 ) );
	}
	?>
	<div class="search-modal" id="searchModal">
		<div class="search-panel" role="dialog" aria-modal="true" aria-label="جست‌وجو">
			<form class="search-box" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
				<?php echo noyan_icon( 'search' ); // phpcs:ignore ?>
				<input id="searchInput" type="search" name="s" placeholder="<?php echo esc_attr( noyan_mod( 'search_placeholder', 'نام محصول، دسته‌بندی…' ) ); ?>" autocomplete="off">
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<input type="hidden" name="post_type" value="product">
				<?php endif; ?>
				<kbd>ESC</kbd>
				<button class="icon-btn" type="button" data-close-search aria-label="بستن" style="width:32px;height:32px;border:0;background:transparent"><?php echo noyan_icon( 'close' ); // phpcs:ignore ?></button>
			</form>
			<div class="search-results" id="searchResults">
				<div class="search-empty"><?php echo esc_html( noyan_mod( 'search_empty', 'عبارت مورد نظر را بنویس و Enter بزن.' ) ); ?></div>
			</div>
			<?php if ( $terms && ! is_wp_error( $terms ) ) : ?>
				<div class="suggests">
					<span style="font-size:10px;color:var(--muted);padding:5px 0">پیشنهاد:</span>
					<?php foreach ( $terms as $term ) : ?>
						<a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Cart drawer.
 */
function noyan_cart_drawer() {
	?>
	<div class="overlay" id="overlay" data-close-cart></div>
	<aside class="drawer" id="cartDrawer" aria-label="سبد خرید" aria-hidden="true">
		<div class="drawer-head">
			<h3>سبد خرید <?php if ( class_exists( 'WooCommerce' ) ) : ?><span class="count" data-cart-count><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></span><?php endif; ?></h3>
			<button class="icon-btn" type="button" data-close-cart aria-label="بستن"><?php echo noyan_icon( 'close' ); // phpcs:ignore ?></button>
		</div>
		<div class="drawer-body" id="drawerBody">
			<?php
			if ( class_exists( 'WooCommerce' ) ) {
				woocommerce_mini_cart();
			} else {
				echo '<p class="note">برای فعال‌شدن سبد خرید، افزونهٔ ووکامرس را نصب کنید.</p>';
			}
			?>
		</div>
		<div class="drawer-foot">
			<a class="btn btn-dark btn-block" href="<?php echo esc_url( noyan_cart_url() ); ?>">مشاهدهٔ سبد خرید</a>
			<p class="note">ارسال رایگان برای سفارش‌های بالای ۲٬۵۰۰٬۰۰۰ تومان</p>
		</div>
	</aside>
	<?php
}

/**
 * Brand/logo markup.
 */
function noyan_logo( $footer = false ) {
	$classes = $footer ? 'brand brand-footer' : 'brand';
	if ( has_custom_logo() ) {
		echo '<div class="' . esc_attr( $classes ) . ' custom-logo-wrap">';
		the_custom_logo();
		echo '</div>';
		return;
	}
	?>
	<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( noyan_mod( 'brand_fa', 'نویان' ) ); ?>">
		<img class="brand-mark" src="<?php echo esc_url( noyan_img( 'logo-rn.png' ) ); ?>" alt="" width="52" height="52">
		<?php if ( $footer ) : ?>
			<span class="brand-text"><span class="brand-fa"><?php echo esc_html( noyan_mod( 'brand_fa', 'نویان' ) ); ?></span><span class="brand-en"><?php echo esc_html( noyan_mod( 'brand_en', 'NOYAN' ) ); ?></span></span>
		<?php endif; ?>
	</a>
	<?php
}
