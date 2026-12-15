<?php
/**
 * Customizer settings: every text and image of the theme.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize a value based on its control type.
 *
 * @param mixed  $value Value.
 * @param string $type  Field type.
 * @return mixed
 */
function noyan_sanitize( $value, $type ) {
	switch ( $type ) {
		case 'url':
			return esc_url_raw( $value );
		case 'email':
			return sanitize_email( $value );
		case 'number':
			return absint( $value );
		case 'color':
			return sanitize_hex_color( $value );
		case 'html':
			return wp_kses_post( $value );
		case 'textarea':
			return sanitize_textarea_field( $value );
		case 'checkbox':
			return (bool) $value;
		default:
			return sanitize_text_field( $value );
	}
}

/**
 * Register the Noyan panel.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function noyan_customize_register( $wp_customize ) {
	$wp_customize->add_panel( 'noyan_panel', array(
		'title'       => 'تنظیمات نویان',
		'description' => 'تمام متن‌ها، تصاویر، رنگ‌ها و اطلاعات تماس سایت از اینجا قابل ویرایش است.',
		'priority'    => 10,
	) );

	$sections = array(
		'brand'   => array( 'برند و اطلاعات تماس', 10, 'شماره، ایمیل، اینستاگرام، آدرس و نقشه.' ),
		'ticker'  => array( 'نوار اطلاعیه بالای سایت', 20, 'هر عبارت را با علامت | از هم جدا کنید.' ),
		'hero'    => array( 'بخش هیرو (صفحهٔ اصلی)', 30, 'تیتر، متن، تصاویر و کارت محصول شناور.' ),
		'story'   => array( 'استوری‌ها', 40, 'سه تصویر استوری و ویدیوی کوتاه.' ),
		'sections' => array( 'نمایش بخش‌ها و صفحهٔ اصلی', 45, 'هر بخش را روشن یا خاموش کنید و مشخص کنید محتوای برگه (المنتور/گوتنبرگ) کجا نمایش داده شود.' ),
		'home'    => array( 'بخش‌های صفحهٔ اصلی', 50, 'دسته‌بندی‌ها، محصولات، بنر، لوک‌بوک، نظرات و فروشگاه حضوری. برای تفکیک «تازه رسیده‌ها» و «پرفروش‌ترین‌ها»، در ویرایش هر محصول کادر «نمایش در صفحهٔ اصلی» را ببینید.' ),
		'labels'  => array( 'متن‌های عمومی', 55, 'برچسب‌های کارت محصول، فروشگاه، محصول و ستون‌های فوتر.' ),
		'product' => array( 'صفحهٔ محصول', 56, 'جعبهٔ مزیت‌های زیر دکمهٔ افزودن به سبد (ارسال، تعویض سایز، تضمین اصالت)؛ هر مورد را می‌توانید روشن/خاموش کنید و آیکون و متنش را عوض کنید.' ),
		'contact' => array( 'صفحهٔ تماس', 60, 'تیتر و متن‌های صفحهٔ تماس.' ),
		'installment' => array( 'خرید اقساطی (تسویه‌حساب)', 62, 'کارت «خرید ۴ قسطه از ترب پی» و دکمهٔ واتساپ که پایین فرم تسویه‌حساب، زیر درگاه پرداخت، نمایش داده می‌شود.' ),
		'shipping' => array( 'ارسال و تحویل (تسویه‌حساب)', 64, 'کارت «نحوهٔ ارسال» که زیر مجموع سفارش نمایش داده می‌شود؛ پیش‌فرض: ارسال فقط با تیپاکس و هزینهٔ پس‌کرایه.' ),
		'footer'  => array( 'فوتر', 70, 'متن برند، خبرنامه، کپی‌رایت و اینماد.' ),
		'colors'  => array( 'رنگ‌ها', 80, 'پالت اصلی سایت.' ),
	);

	foreach ( $sections as $id => $data ) {
		$wp_customize->add_section( 'noyan_' . $id, array(
			'title'       => $data[0],
			'description' => $data[2],
			'panel'       => 'noyan_panel',
			'priority'    => $data[1],
		) );
	}

	$fields = array();

	/* ---------------------------------------------------------------
	 * Brand & contact
	 * --------------------------------------------------------------- */
	$fields['brand'] = array(
		array( 'brand_fa', 'نام فارسی برند', 'text', 'نویان' ),
		array( 'brand_en', 'نام انگلیسی برند', 'text', 'NOYAN' ),
		array( 'phone_display', 'شمارهٔ نمایشی', 'text', '۰۹۳۳ ۰۳۳ ۷۹۹۳' ),
		array( 'phone_raw', 'شماره برای لینک تماس', 'text', '09330337993' ),
		array( 'email', 'ایمیل', 'email', 'amirhossein15606015@gmail.com' ),
		array( 'instagram', 'آدرس اینستاگرام', 'url', 'https://instagram.com/noyan_boutiq' ),
		array( 'whatsapp', 'شمارهٔ واتساپ با کد کشور', 'text', '989330337993', 'مثال: 989330337993' ),
		array( 'address', 'آدرس کامل', 'textarea', 'خراسان رضوی، سبزوار، میدان ال‌احمد، روبه‌روی امیرکبیر ۱۸، بوتیک نویان' ),
		array( 'hours', 'ساعات کاری', 'text', 'شنبه تا پنجشنبه · ۱۰ تا ۲۰' ),
		array( 'map_embed', 'آدرس embed نقشه', 'url', 'https://www.openstreetmap.org/export/embed.html?bbox=57.6613%2C36.2103%2C57.6853%2C36.2249&layer=mapnik&marker=36.21635%2C57.67262' ),
		array( 'neshan_url', 'لینک مسیریابی نشان', 'url', 'https://neshan.org/maps/@36.21635,57.67262,16z' ),
		array( 'balad_url', 'لینک مسیریابی بلد', 'url', 'https://balad.ir/search/%D8%A8%D9%88%D8%AA%DB%8C%DA%A9%20%D9%86%D9%88%DB%8C%D8%A7%D9%86%20%D8%B3%D8%A8%D8%B2%D9%88%D8%A7%D8%B1' ),
		array( 'search_placeholder', 'متن جست‌وجو در هدر', 'text', 'جست‌وجوی محصول…' ),
		array( 'default_theme', 'حالت پیش‌فرض', 'select', 'auto', '', array( 'auto' => 'خودکار (سیستم)', 'light' => 'روشن', 'dark' => 'شب' ) ),
	);

	/* ---------------------------------------------------------------
	 * Ticker
	 * --------------------------------------------------------------- */
	$fields['ticker'] = array(
		array( 'ticker_text', 'عبارت‌های نوار اطلاعیه', 'textarea', 'ارسال رایگان بالای ۲٬۵۰۰٬۰۰۰ تومان | ارسال به سراسر ایران | تعویض سایز تا ۷ روز | کالکشن پاییز ۱۴۰۵ آنلاین شد', 'هر عبارت را با | جدا کنید.' ),
	);

	/* ---------------------------------------------------------------
	 * Hero
	 * --------------------------------------------------------------- */
	$fields['hero'] = array(
		array( 'hero_tag', 'برچسب بالای تیتر', 'text', 'کالکشن پاییز ۱۴۰۵ — آنلاین شد' ),
		array( 'hero_title_1', 'تیتر — خط اول', 'text', 'کاکا امیر' ),
		array( 'hero_title_2', 'تیتر — خط دوم', 'text', 'خاص‌ترینا اینجاست' ),
		array( 'hero_sub', 'متن زیر تیتر', 'textarea', 'بوتیک استریت‌ویر مردانهٔ نویان؛ هودی، سویشرت و تی‌شرت‌های اورسایز با پارچهٔ سنگین و دوخت تمیز. برای آن‌هایی که لباس را بخشی از لحن خودشان می‌دانند.' ),
		array( 'hero_btn_text', 'متن دکمهٔ اصلی', 'text', 'دیدن کالکشن' ),
		array( 'hero_btn_url', 'لینک دکمهٔ اصلی', 'url', '' ),
		array( 'hero_btn2_text', 'متن دکمهٔ دوم', 'text', 'یه نگاه به بوتیک' ),
		array( 'hero_image', 'تصویر محصول هیرو', 'image', noyan_img( 'hero-sato.jpg' ) ),
		array( 'hero_head_image', 'تصویر سر (کات‌اوت)', 'image', noyan_img( 'hero-head.png' ) ),
		array( 'hero_stamp', 'متن مهر هیرو', 'textarea', "DROP\n۰۲" ),
		array( 'hero_watermark', 'واترمارک پس‌زمینه', 'text', 'NOYAN' ),
		array( 'hero_proof_1', 'مزیت ۱', 'text', 'ارسال رایگان بالای ۲٫۵ میلیون' ),
		array( 'hero_proof_2', 'مزیت ۲', 'text', 'تعویض سایز تا ۷ روز' ),
		array( 'hero_proof_3', 'مزیت ۳', 'text', 'تضمین اصالت کالا' ),
		array( 'hero_float_product', 'شناسهٔ محصول کارت شناور', 'number', 0, 'شناسهٔ محصول ووکامرس را وارد کنید؛ 0 یعنی خودکار.' ),
		array( 'hero_float_image', 'تصویر کارت شناور', 'image', noyan_img( 'p1.jpg' ) ),
		array( 'hero_promo_1_title', 'پromo ۱ — تیتر', 'text', 'ارسال سریع' ),
		array( 'hero_promo_1_sub', 'پromo ۱ — زیرمتن', 'text', 'به سراسر ایران' ),
		array( 'hero_promo_2_title', 'پromo ۲ — تیتر', 'text', 'تعویض آسان' ),
		array( 'hero_promo_2_sub', 'پromo ۲ — زیرمتن', 'text', 'تا ۷ روز پس از دریافت' ),
		array( 'hero_promo_3_title', 'پromo ۳ — تیتر', 'text', 'تضمین اصالت' ),
		array( 'hero_promo_3_sub', 'پromo ۳ — زیرمتن', 'text', 'تولید محدود نویان' ),
		array( 'hero_promo_4_title', 'پromo ۴ — تیتر', 'text', 'پشتیبانی واقعی' ),
		array( 'hero_promo_4_sub', 'پromo ۴ — زیرمتن', 'text', 'مشاورهٔ سایز در واتساپ' ),
		array( 'hero_promo_cta_text', 'دکمهٔ نوار پromo', 'text', 'خرید کالکشن' ),
		array( 'hero_promo_cta_url', 'لینک دکمهٔ نوار پromo', 'url', '' ),
	);

	/* ---------------------------------------------------------------
	 * Story
	 * --------------------------------------------------------------- */
	$story_defaults = noyan_story_defaults();

	$fields['story'] = array(
		array(
			'story_count',
			'تعداد استوری‌های نوار',
			'select',
			'8',
			'تعداد بیشتری انتخاب کنید تا نوار استوری کامل پر شود. تصویر و برچسب هر شماره را پایین‌تر می‌توانید عوض کنید.',
			array(
				'3'  => '۳ استوری',
				'4'  => '۴ استوری',
				'5'  => '۵ استوری',
				'6'  => '۶ استوری',
				'7'  => '۷ استوری',
				'8'  => '۸ استوری',
				'9'  => '۹ استوری',
				'10' => '۱۰ استوری',
			),
		),
	);

	foreach ( $story_defaults as $i => $story ) {
		$fields['story'][] = array( 'story_' . $i . '_img', 'تصویر استوری ' . noyan_fa_num( $i ), 'image', $story['image'] );
		$fields['story'][] = array( 'story_' . $i . '_label', 'برچسب استوری ' . noyan_fa_num( $i ), 'text', $story['label'] );
	}

	$fields['story'][] = array( 'story_video', 'ویدیوی استوری', 'url', NOYAN_URI . '/assets/video/story.webm' );
	$fields['story'][] = array( 'story_heading', 'تیتر استوری‌ها', 'text', 'استوری‌های نویان' );
	$fields['story'][] = array( 'story_sub', 'زیرمتن استوری‌ها', 'text', 'روایت‌های کوتاه از بوتیک' );
	$fields['story'][] = array( 'story_hint', 'راهنمای استوری', 'text', 'برای دیدن بزن' );
	$fields['story'][] = array( 'story_modal_title', 'تیتر پایین استوری', 'text', 'کالکشن پاییز ۱۴۰۵' );
	$fields['story'][] = array( 'story_modal_sub', 'زیرمتن پایین استوری', 'text', 'خاص‌ترینا اینجاست' );
	$fields['story'][] = array( 'story_modal_cta_text', 'دکمهٔ استوری', 'text', 'مشاهده کالکشن' );
	$fields['story'][] = array( 'story_modal_cta_url', 'لینک دکمهٔ استوری', 'url', '' );

	/* ---------------------------------------------------------------
	 * Section visibility and home mode
	 * --------------------------------------------------------------- */
	$fields['sections'] = array(
		array(
			'home_mode',
			'حالت صفحهٔ اصلی',
			'select',
			'sections',
			'اگر صفحهٔ خانه را با المنتور ساخته‌اید و می‌خواهید همان دیده شود، «فقط محتوای برگه» را انتخاب کنید. برای ترکیب بخش‌های قالب با محتوای المنتور، «هر دو» را بزنید. نکته: اگر قالب صفحه در المنتور روی «Elementor Canvas» باشد، هدر و فوتر قالب نمایش داده نمی‌شود؛ برای استفاده از هدر/فوتر نویان، قالب صفحه را «پیش‌فرض» یا «تمام‌عرض (المنتور)» بگذارید. در حالت ویرایش المنتور، پیش‌نمایش فقط محتوای همان برگه را نشان می‌دهد تا ویرایش درست انجام شود.',
			array(
				'sections' => 'فقط بخش‌های آمادهٔ قالب',
				'content'  => 'فقط محتوای برگه (المنتور / گوتنبرگ)',
				'both'     => 'هر دو (بخش‌های قالب + محتوای برگه)',
			),
		),
		array(
			'content_position',
			'محل محتوای برگه (در حالت «هر دو»)',
			'select',
			'end',
			'',
			array(
				'top'            => 'بالای صفحه',
				'after_hero'     => 'بعد از هیرو',
				'after_products' => 'بعد از محصولات',
				'after_promo'    => 'بعد از بنر کالکشن',
				'after_lookbook' => 'بعد از لوک‌بوک',
				'end'            => 'انتهای صفحه',
			),
		),
		array( 'show_ticker', 'نوار اطلاعیهٔ بالای سایت', 'checkbox', true ),
		array( 'show_hero', 'بخش هیرو', 'checkbox', true ),
		array( 'show_stories', 'استوری‌ها (نوار استوری، دکمه و مودال)', 'checkbox', true ),
		array( 'show_categories', 'دسته‌بندی‌ها', 'checkbox', true ),
		array( 'show_new_products', 'محصولات تازه', 'checkbox', true ),
		array( 'show_best_products', 'پرفروش‌ترین‌ها', 'checkbox', true ),
		array( 'show_promo', 'بنر کالکشن', 'checkbox', true ),
		array( 'show_lookbook', 'لوک‌بوک و هات‌اسپات', 'checkbox', true ),
		array( 'show_reviews', 'نظرات مشتریان', 'checkbox', true ),
		array( 'show_store', 'فروشگاه حضوری', 'checkbox', true ),
		array( 'show_home_content', 'محتوای برگه (المنتور / گوتنبرگ)', 'checkbox', true ),
		array( 'show_newsletter', 'خبرنامهٔ فوتر', 'checkbox', true ),
		array( 'show_faq', 'سوالات متداول صفحهٔ تماس', 'checkbox', true ),
		array( 'show_contact_form', 'فرم تماس', 'checkbox', true ),
		array( 'show_installment', 'کارت خرید اقساطی در تسویه‌حساب', 'checkbox', true ),
		array( 'show_shipping_note', 'کارت نحوهٔ ارسال در تسویه‌حساب (زیر مجموع)', 'checkbox', true ),
	);

	/* ---------------------------------------------------------------
	 * Home sections
	 * --------------------------------------------------------------- */
	$fields['home'] = array(
		array( 'cat_eyebrow', 'دسته‌بندی — برچسب', 'text', 'دسته‌بندی‌ها' ),
		array( 'cat_title', 'دسته‌بندی — تیتر', 'text', 'دنبال چه چیزی هستی؟' ),
		array( 'cat_more_text', 'دسته‌بندی — متن لینک', 'text', 'همهٔ محصولات' ),
		array( 'cat_limit', 'تعداد دسته‌بندی', 'number', 7 ),

		array( 'new_eyebrow', 'تازه‌ها — برچسب', 'text', 'کالکشن پاییز ۱۴۰۵' ),
		array( 'new_title', 'تازه‌ها — تیتر', 'text', 'تازه رسیده‌ها' ),
		array( 'new_limit', 'تازه‌ها — تعداد محصول', 'number', 8 ),
		array( 'new_more_text', 'تازه‌ها — متن لینک', 'text', 'مشاهده همه' ),

		array( 'best_eyebrow', 'پرفروش‌ها — برچسب', 'text', 'انتخاب نویان' ),
		array( 'best_title', 'پرفروش‌ها — تیتر', 'text', 'پرفروش‌ترین‌ها' ),
		array( 'best_limit', 'پرفروش‌ها — تعداد محصول', 'number', 8 ),

		array( 'drop_eyebrow', 'بنر — برچسب', 'text', 'DROP 02 — WINTER' ),
		array( 'drop_title', 'بنر — تیتر', 'text', 'کالکشن زمستان، به‌زودی' ),
		array( 'drop_text', 'بنر — متن', 'textarea', 'لایه‌های سنگین‌تر، رنگ‌های خنثی و چند سورپرایز. اعضای خبرنامه ۲۴ ساعت زودتر به دراپ دسترسی دارند.' ),
		array( 'drop_btn_text', 'بنر — دکمه', 'text', 'پیش‌نمایش کالکشن' ),
		array( 'drop_btn_url', 'بنر — لینک دکمه', 'url', '' ),
		array( 'drop_img_1', 'بنر — تصویر ۱', 'image', noyan_img( 'drop-1.jpg' ) ),
		array( 'drop_img_2', 'بنر — تصویر ۲', 'image', noyan_img( 'drop-2.jpg' ) ),

		array( 'look_eyebrow', 'لوک‌بوک — برچسب', 'text', 'استایل خیابان' ),
		array( 'look_title', 'لوک‌بوک — تیتر', 'text', 'این استایل را بخر' ),
		array( 'look_more_text', 'لوک‌بوک — متن لینک', 'text', 'همهٔ کالکشن' ),
		array( 'look_image', 'لوک‌بوک — تصویر', 'image', noyan_img( 'look.jpg' ) ),
		array( 'look_label', 'لوک‌بوک — برچسب روی تصویر', 'text', 'LOOK 01' ),
		array( 'look_heading', 'لوک‌بوک — تیتر روی تصویر', 'text', 'لایه‌های شهر' ),
		array( 'look_text', 'لوک‌بوک — متن روی تصویر', 'textarea', 'روی نقطه‌ها بزن تا قطعه‌های این استایل را ببینی.' ),

		array( 'hs1_product', 'هات‌اسپات ۱ — شناسهٔ محصول', 'number', 0 ),
		array( 'hs1_top', 'هات‌اسپات ۱ — بالا (%)', 'number', 52 ),
		array( 'hs1_left', 'هات‌اسپات ۱ — چپ (%)', 'number', 48 ),
		array( 'hs2_product', 'هات‌اسپات ۲ — شناسهٔ محصول', 'number', 0 ),
		array( 'hs2_top', 'هات‌اسپات ۲ — بالا (%)', 'number', 88 ),
		array( 'hs2_left', 'هات‌اسپات ۲ — چپ (%)', 'number', 60 ),
		array( 'hs3_product', 'هات‌اسپات ۳ — شناسهٔ محصول', 'number', 0 ),
		array( 'hs3_top', 'هات‌اسپات ۳ — بالا (%)', 'number', 31 ),
		array( 'hs3_left', 'هات‌اسپات ۳ — چپ (%)', 'number', 44 ),

		array( 'rev_eyebrow', 'نظرات — برچسب', 'text', 'نظر مشتریان' ),
		array( 'rev_title', 'نظرات — تیتر', 'text', 'از زبان خودشان' ),
		array( 'rev_score', 'نظرات — امتیاز', 'text', '۴.۹' ),
		array( 'rev_count', 'نظرات — تعداد', 'text', '۸۶۰ نظر ثبت‌شده' ),
		array( 'rev1_name', 'نظر ۱ — نام', 'text', 'آرمان ر.' ),
		array( 'rev1_meta', 'نظر ۱ — شهر و محصول', 'text', 'تهران · هودی اورسایز نویان' ),
		array( 'rev1_text', 'نظر ۱ — متن', 'textarea', 'کیفیت پارچهٔ هودی واقعاً بالاتر از قیمتش بود. سایز L دقیقاً اندازهٔ اورسایزی بود که می‌خواستم و بعد از دو بار شستن هم فرمش مونده.' ),
		array( 'rev1_avatar', 'نظر ۱ — تصویر', 'image', noyan_img( 'hero-a.jpg' ) ),
		array( 'rev2_name', 'نظر ۲ — نام', 'text', 'سینا م.' ),
		array( 'rev2_meta', 'نظر ۲ — شهر و محصول', 'text', 'اصفهان · تی‌شرت اورسایز استریت' ),
		array( 'rev2_text', 'نظر ۲ — متن', 'textarea', 'بسته‌بندی تمیز و ارسال سریع. تی‌شرت استریت رو گرفتم، رنگ مشکی خیلی خوش‌رنگه و چاپش کیفیت خوبی داره. حتماً بازم خرید می‌کنم.' ),
		array( 'rev2_avatar', 'نظر ۲ — تصویر', 'image', noyan_img( 'p7.jpg' ) ),
		array( 'rev3_name', 'نظر ۳ — نام', 'text', 'پویا ک.' ),
		array( 'rev3_meta', 'نظر ۳ — شهر و محصول', 'text', 'شیراز · کاپشن بومبر نورث' ),
		array( 'rev3_text', 'نظر ۳ — متن', 'textarea', 'کاپشن نورث رو برای سفر گرفتم؛ سبک و گرمه و توی بارون هم جواب داد. تنها ایرادش اینه که سایز XL زود تموم شد.' ),
		array( 'rev3_avatar', 'نظر ۳ — تصویر', 'image', noyan_img( 'hero-c.jpg' ) ),

		array( 'store_eyebrow', 'فروشگاه حضوری — برچسب', 'text', 'حضوری هم ببین' ),
		array( 'store_title', 'فروشگاه حضوری — تیتر', 'text', 'بوتیک نویان، سبزوار' ),
		array( 'store_text', 'فروشگاه حضوری — متن', 'textarea', 'خراسان رضوی، سبزوار، میدان ال‌احمد، روبه‌روی امیرکبیر ۱۸، بوتیک نویان. برای مراجعهٔ حضوری، قبلش هماهنگ کن.' ),
		array( 'store_chip_1', 'فروشگاه حضوری — چیپ ۱', 'text', 'شنبه تا پنجشنبه · ۱۰ تا ۲۰' ),
		array( 'store_chip_2', 'فروشگاه حضوری — چیپ ۲', 'text', 'پارکینگ نزدیک' ),
		array( 'store_pin', 'فروشگاه حضوری — برچسب نقشه', 'text', 'نویان · میدان ال‌احمد' ),
	);

	/* ---------------------------------------------------------------
	 * Shared labels
	 * --------------------------------------------------------------- */
	$fields['labels'] = array(
		array( 'footer_col_shop', 'فوتر — تیتر ستون فروشگاه', 'text', 'فروشگاه' ),
		array( 'footer_col_about', 'فوتر — تیتر ستون نویان', 'text', 'نویان' ),
		array( 'footer_col_support', 'فوتر — تیتر ستون پشتیبانی', 'text', 'پشتیبانی' ),
		array( 'wish_title', 'عنوان کشوی علاقه‌مندی‌ها', 'text', 'علاقه‌مندی‌ها' ),
		array( 'wish_empty', 'متن خالی‌بودن علاقه‌مندی‌ها', 'textarea', 'محصولی را با قلب ذخیره کن تا اینجا ببینی.' ),
		array( 'search_empty', 'متن خالی‌بودن جست‌وجو', 'textarea', 'عبارت مورد نظر را بنویس و Enter بزن.' ),
		array( 'search_placeholder', 'متن جای‌نگهدار جست‌وجو', 'text', 'نام محصول، دسته‌بندی…' ),
	);

	/* ---------------------------------------------------------------
	 * Product page
	 * --------------------------------------------------------------- */
	$note_icons = array(
		'truck'    => 'کامیون (ارسال)',
		'refresh'  => 'فلش چرخش (تعویض / مرجوعی)',
		'shield'   => 'سپر (تضمین)',
		'heart'    => 'قلب',
		'cart'     => 'سبد خرید',
		'star'     => 'ستاره',
		'check'    => 'تیک',
		'clock'    => 'ساعت',
		'headset'  => 'هدست (پشتیبانی)',
		'phone'    => 'تلفن',
		'mail'     => 'ایمیل',
		'pin'      => 'مکان',
		'whatsapp' => 'واتساپ',
		'none'     => 'بدون آیکون',
	);

	$fields['product'] = array(
		array( 'pd_note_1_show', 'مزیت ۱ — نمایش داده شود', 'checkbox', true ),
		array( 'pd_note_1_icon', 'مزیت ۱ — آیکون', 'select', 'truck', '', $note_icons ),
		array( 'pd_note_1_text', 'مزیت ۱ — متن', 'text', 'ارسال رایگان برای سفارش‌های بالای ۲٬۵۰۰٬۰۰۰ تومان' ),
		array( 'pd_note_2_show', 'مزیت ۲ — نمایش داده شود', 'checkbox', true ),
		array( 'pd_note_2_icon', 'مزیت ۲ — آیکون', 'select', 'refresh', '', $note_icons ),
		array( 'pd_note_2_text', 'مزیت ۲ — متن', 'text', 'تعویض سایز تا ۷ روز پس از دریافت' ),
		array( 'pd_note_3_show', 'مزیت ۳ — نمایش داده شود', 'checkbox', true ),
		array( 'pd_note_3_icon', 'مزیت ۳ — آیکون', 'select', 'shield', '', $note_icons ),
		array( 'pd_note_3_text', 'مزیت ۳ — متن', 'text', 'تضمین اصالت و کیفیت دوخت نویان' ),
		array( 'pd_note_4_show', 'مزیت ۴ — نمایش داده شود', 'checkbox', false ),
		array( 'pd_note_4_icon', 'مزیت ۴ — آیکون', 'select', 'headset', '', $note_icons ),
		array( 'pd_note_4_text', 'مزیت ۴ — متن', 'text', '' ),
	);

	/* ---------------------------------------------------------------
	 * Contact page
	 * --------------------------------------------------------------- */
	$fields['contact'] = array(
		array( 'contact_eyebrow', 'برچسب بالای تیتر', 'text', 'تماس' ),
		array( 'contact_title', 'تیتر صفحه', 'text', 'از نویان بپرس' ),
		array( 'contact_lead', 'متن معرفی', 'textarea', 'سوالی دربارهٔ سایز، ارسال یا سفارش داری؟ ما اینجاییم. سریع‌ترین راه، واتساپ است؛ ولی فرم پایین هم مستقیم به تیم پشتیبانی می‌رسد.' ),
		array( 'contact_form_title', 'تیتر فرم', 'text', 'فرم تماس' ),
		array( 'contact_form_note', 'متن فرم', 'text', 'اطلاعاتت را بنویس؛ در اولین فرصت (حداکثر یک روز کاری) جواب می‌دهیم.' ),
		array( 'faq1_q', 'سوال ۱ — پرسش', 'text', 'ارسال چقدر طول می‌کشد؟' ),
		array( 'faq1_a', 'سوال ۱ — پاسخ', 'textarea', 'سفارش‌های سبزوار و خراسان رضوی معمولاً بین ۲۴ تا ۴۸ ساعت کاری به دستت می‌رسد. سایر شهرها با پست پیشتاز یا تیپاکس، بین ۲ تا ۴ روز کاری.' ),
		array( 'faq2_q', 'سوال ۲ — پرسش', 'text', 'هزینهٔ ارسال چقدر است؟' ),
		array( 'faq2_a', 'سوال ۲ — پاسخ', 'textarea', 'هزینهٔ ارسال ۸۰٬۰۰۰ تومان است و برای سفارش‌های بالای ۲٬۵۰۰٬۰۰۰ تومان رایگان می‌شود.' ),
		array( 'faq3_q', 'سوال ۳ — پرسش', 'text', 'اگر سایز نباشه، تعویض می‌کنید؟' ),
		array( 'faq3_a', 'سوال ۳ — پاسخ', 'textarea', 'بله. تا ۷ روز پس از دریافت، اگر برچسب کالا باز نشده باشد، تعویض سایز انجام می‌شود.' ),
		array( 'faq4_q', 'سوال ۴ — پرسش', 'text', 'چطور سایز درست را انتخاب کنم؟' ),
		array( 'faq4_a', 'سوال ۴ — پاسخ', 'textarea', 'در صفحهٔ هر محصول، راهنمای سایز با اندازه‌های دقیق قرار دارد. اگر بین دو سایز هستی، سایز بزرگ‌تر را انتخاب کن.' ),
		array( 'faq5_q', 'سوال ۵ — پرسش', 'text', 'روش‌های پرداخت چیست؟' ),
		array( 'faq5_a', 'سوال ۵ — پاسخ', 'textarea', 'سفارش‌ها پس از تأیید تیم پشتیبانی، با لینک پرداخت امن یا پرداخت در محل (سبزوار) نهایی می‌شوند.' ),
	);

	/* ---------------------------------------------------------------
	 * Checkout installment card
	 * --------------------------------------------------------------- */
	$fields['installment'] = array(
		array( 'installment_logo', 'لوگوی ترب‌پی (مربع کنار عنوان)', 'image', noyan_img( 'torobpay.svg' ), 'برای تغییر، تصویر دیگری بارگذاری کنید (PNG یا SVG).' ),
		array( 'installment_badge', 'متن جایگزین مربع (اگر لوگو خالی باشد)', 'text', '۴ قسط' ),
		array( 'installment_title', 'تیتر کارت', 'text', 'خرید ۴ قسطه از ترب پی' ),
		array( 'installment_text', 'متن کارت', 'textarea', 'بدون نیاز به کارت اعتباری؛ مبلغ خرید را از ترب پی در ۴ قسط پرداخت کنید. برای دریافت لینک و هماهنگی، در واتساپ پیام بدهید.' ),
		array( 'installment_btn', 'متن دکمهٔ واتساپ', 'text', 'هماهنگی خرید اقساطی در واتساپ' ),
		array( 'installment_wa_text', 'پیام آمادهٔ واتساپ', 'text', 'سلام، برای خرید ۴ قسطه از ترب پی راهنمایی می‌خواهم.' ),
		array( 'installment_note', 'توضیح کوچک زیر دکمه', 'text', 'پرداخت اقساطی توسط ترب پی انجام می‌شود.' ),
	);

	/* ---------------------------------------------------------------
	 * Checkout shipping card
	 * --------------------------------------------------------------- */
	$fields['shipping'] = array(
		array( 'ship_title', 'تیتر کارت', 'text', 'نحوهٔ ارسال' ),
		array( 'ship_method', 'نام روش ارسال (برچسب سبز)', 'text', 'ارسال با تیپاکس' ),
		array( 'ship_text', 'متن توضیح', 'textarea', 'سفارش‌ها فقط با تیپاکس به سراسر ایران ارسال می‌شوند.' ),
		array( 'ship_cost_note', 'متن هزینهٔ ارسال', 'textarea', 'هزینهٔ ارسال پس‌کرایه است؛ کرایهٔ تیپاکس هنگام تحویل به مأمور پرداخت می‌شود.' ),
		array( 'ship_eta', 'متن زمان تحویل', 'text', 'تحویل ۲ تا ۴ روز کاری پس از تحویل مرسوله به تیپاکس' ),
		array( 'ship_rate_label', 'نام روش ارسال در ووکامرس', 'text', 'ارسال با تیپاکس (پس‌کرایه)', 'در ردیف ارسالِ مجموع سفارش همین عنوان نمایش داده می‌شود.' ),
		array( 'ship_force', 'هزینهٔ ارسال آنلاین صفر شود (پس‌کرایه)', 'checkbox', true, 'با فعال‌بودن، روش‌های ارسال دیگر حذف می‌شوند و فقط «تیپاکس» با هزینهٔ صفر نمایش داده می‌شود؛ کرایهٔ واقعی هنگام تحویل گرفته می‌شود. اگر روزی خواستید کرایه را آنلاین بگیرید، این گزینه را خاموش کنید.' ),
	);

	/* ---------------------------------------------------------------
	 * Footer
	 * --------------------------------------------------------------- */
	$fields['footer'] = array(
		array( 'footer_about', 'متن معرفی در فوتر', 'textarea', 'بوتیک استریت‌ویر مردانهٔ نویان؛ انتخابی برای آن‌هایی که لباس را بخشی از لحن خودشان می‌دانند. خاص‌ترینا اینجاست.' ),
		array( 'newsletter_title', 'تیتر خبرنامه', 'text', 'از دراپ‌های بعدی باخبر شو' ),
		array( 'newsletter_note', 'زیرمتن خبرنامه', 'text', 'هفته‌ای یک ایمیل، فقط چیزهای مهم.' ),
		array( 'copyright', 'متن کپی‌رایت', 'text', '© ۱۴۰۵ نویان — تمام حقوق محفوظ است.' ),
		array( 'enamad_html', 'کد اینماد (HTML)', 'html', '', 'اگر کد HTML اینماد را داری، اینجا بگذار.' ),
		array( 'payment_badges', 'نشان‌های پرداخت', 'text', 'زرین‌پال', 'با ویرگول جدا کنید.' ),
		array( 'footer_address', 'آدرس کوتاه فوتر', 'text', 'سبزوار، میدان ال‌احمد، امیرکبیر ۱۸' ),
	);

	/* ---------------------------------------------------------------
	 * Colors
	 * --------------------------------------------------------------- */
	$fields['colors'] = array(
		array( 'color_deep', 'سبز تیره (هدر/فوتر)', 'color', '#0B3D2E' ),
		array( 'color_brand', 'سبز دکمه‌ها و لینک‌ها', 'color', '#006B4F' ),
		array( 'color_mint', 'سبز روشن (کارت/پromo)', 'color', '#B7D7C5' ),
		array( 'color_bg', 'پس‌زمینهٔ صفحه', 'color', '#F5F3ED' ),
	);

	foreach ( $fields as $section => $list ) {
		foreach ( $list as $field ) {
			$key         = $field[0];
			$label       = $field[1];
			$type        = $field[2];
			$default     = isset( $field[3] ) ? $field[3] : '';
			$description = isset( $field[4] ) ? $field[4] : '';
			$choices     = isset( $field[5] ) ? $field[5] : array();

			$setting_id = 'noyan_' . $key;

			$wp_customize->add_setting( $setting_id, array(
				'default'           => $default,
				'sanitize_callback' => function ( $value ) use ( $type ) {
					return noyan_sanitize( $value, $type );
				},
				'transport'         => 'refresh',
			) );

			if ( 'image' === $type ) {
				$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $setting_id, array(
					'label'       => $label,
					'description' => $description,
					'section'     => 'noyan_' . $section,
					'settings'    => $setting_id,
				) ) );
			} elseif ( 'select' === $type ) {
				$wp_customize->add_control( $setting_id, array(
					'label'       => $label,
					'description' => $description,
					'section'     => 'noyan_' . $section,
					'type'        => 'select',
					'choices'     => $choices,
				) );
			} elseif ( 'color' === $type ) {
				$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $setting_id, array(
					'label'       => $label,
					'description' => $description,
					'section'     => 'noyan_' . $section,
					'settings'    => $setting_id,
				) ) );
			} else {
				$wp_customize->add_control( $setting_id, array(
					'label'       => $label,
					'description' => $description,
					'section'     => 'noyan_' . $section,
					'type'        => in_array( $type, array( 'textarea', 'html' ), true ) ? 'textarea' : ( 'number' === $type ? 'number' : $type ),
					'input_attrs' => 'number' === $type ? array( 'min' => 0 ) : array(),
				) );
			}
		}
	}
}
add_action( 'customize_register', 'noyan_customize_register' );
