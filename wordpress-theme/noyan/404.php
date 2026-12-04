<?php
/**
 * 404 page.
 *
 * @package Noyan
 */

get_header();
?>
<section class="page-hero error-hero">
	<div class="container">
		<span class="eyebrow">خطای ۴۰۴</span>
		<h1 class="page-title">این صفحه پیدا نشد</h1>
		<p class="lead">شاید آدرس عوض شده یا محصول از فروشگاه حذف شده باشد. از این‌جا ادامه بده:</p>
		<div class="hero-actions" style="justify-content:center;margin-top:22px">
			<a class="btn btn-lime" href="<?php echo esc_url( home_url( '/' ) ); ?>">بازگشت به خانه</a>
			<a class="btn btn-outline" href="<?php echo esc_url( noyan_shop_url() ); ?>">رفتن به فروشگاه</a>
		</div>
	</div>
</section>

<section class="section page-section">
	<div class="container">
		<div class="sec-head" data-reveal>
			<div>
				<span class="eyebrow">پیشنهاد نویان</span>
				<h2 class="sec-title">شاید این‌ها را بخواهی</h2>
			</div>
		</div>
		<div class="picks">
			<?php
			$products = function_exists( 'noyan_get_products' ) ? noyan_get_products( 4, 'date' ) : array();
			foreach ( $products as $product ) {
				echo noyan_product_card( $product, true ); // phpcs:ignore
			}
			?>
		</div>
	</div>
</section>
<?php
get_footer();
