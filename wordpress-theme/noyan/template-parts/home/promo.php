<?php
/**
 * Home promo banner.
 *
 * @package Noyan
 */

$drop_url = noyan_mod( 'drop_btn_url', '' );
$drop_url = $drop_url ? $drop_url : noyan_shop_url();
?>
<section class="section">
	<div class="container">
		<div class="promo-beige" data-reveal>
			<div class="promo-beige-copy">
				<span class="eyebrow"><?php echo esc_html( noyan_mod( 'drop_eyebrow', 'DROP 02 — WINTER' ) ); ?></span>
				<h2><?php echo esc_html( noyan_mod( 'drop_title', 'کالکشن زمستان، به‌زودی' ) ); ?></h2>
				<p><?php echo esc_html( noyan_mod( 'drop_text', 'لایه‌های سنگین‌تر، رنگ‌های خنثی و چند سورپرایز. اعضای خبرنامه ۲۴ ساعت زودتر به دراپ دسترسی دارند.' ) ); ?></p>
				<a class="btn btn-dark" href="<?php echo esc_url( $drop_url ); ?>"><?php echo esc_html( noyan_mod( 'drop_btn_text', 'پیش‌نمایش کالکشن' ) ); ?> <?php echo noyan_icon( 'arrow-left', 16 ); // phpcs:ignore ?></a>
			</div>
			<div class="promo-beige-art">
				<figure><img src="<?php echo esc_url( noyan_mod( 'drop_img_1', noyan_img( 'drop-1.jpg' ) ) ); ?>" alt="کالکشن زمستان نویان" loading="lazy"></figure>
				<figure><img src="<?php echo esc_url( noyan_mod( 'drop_img_2', noyan_img( 'drop-2.jpg' ) ) ); ?>" alt="رک کالکشن زمستان" loading="lazy"></figure>
			</div>
		</div>
	</div>
</section>
