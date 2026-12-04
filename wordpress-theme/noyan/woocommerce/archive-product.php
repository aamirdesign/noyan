<?php
/**
 * Product archive.
 *
 * @package Noyan
 */

defined( 'ABSPATH' ) || exit;

get_header();

$shop_title = woocommerce_page_title( false );
$shop_desc  = '';
if ( is_shop() ) {
	$shop_page_id = wc_get_page_id( 'shop' );
	if ( $shop_page_id > 0 ) {
		$shop_desc = get_post_field( 'post_excerpt', $shop_page_id );
		if ( ! $shop_desc ) {
			$shop_desc = get_post_field( 'post_content', $shop_page_id );
		}
	}
}
if ( ! $shop_desc && is_product_category() ) {
	$shop_desc = term_description();
}
?>
<section class="page-hero">
	<div class="container">
		<nav class="crumbs" aria-label="مسیر">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span>
			<?php if ( is_product_category() || is_product_tag() ) : ?>
				<a href="<?php echo esc_url( noyan_shop_url() ); ?>">فروشگاه</a><span class="sep">/</span>
				<span><?php echo esc_html( $shop_title ); ?></span>
			<?php else : ?>
				<span>فروشگاه</span>
			<?php endif; ?>
		</nav>
		<h1><?php echo esc_html( is_shop() ? 'فروشگاه نویان' : $shop_title ); ?></h1>
		<?php if ( $shop_desc ) : ?>
			<p class="lead"><?php echo esc_html( wp_strip_all_tags( $shop_desc ) ); ?></p>
		<?php else : ?>
			<p class="lead">کالکشن پاییز ۱۴۰۵؛ از هودی‌های اورسایز تا تی‌شرت‌های گرافیک. هر قطعه در تعداد محدود تولید شده و برای پوشیدن روزمره طراحی شده است.</p>
		<?php endif; ?>
	</div>
</section>

<section class="section" style="padding-top:0">
	<div class="container">
		<?php woocommerce_output_all_notices(); ?>

		<div class="shop-toolbar">
			<div class="chips">
				<a class="chip<?php echo is_shop() ? ' active' : ''; ?>" href="<?php echo esc_url( noyan_shop_url() ); ?>">همه</a>
				<?php
				$cats = get_terms( array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => false,
					'number'     => 8,
					'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
				) );
				if ( $cats && ! is_wp_error( $cats ) ) {
					foreach ( $cats as $cat ) {
						$active = is_product_category( $cat->slug ) ? ' active' : '';
						echo '<a class="chip' . esc_attr( $active ) . '" href="' . esc_url( get_term_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>';
					}
				}
				?>
			</div>
			<div class="toolbar-side">
				<?php woocommerce_result_count(); ?>
				<?php woocommerce_catalog_ordering(); ?>
			</div>
		</div>

		<?php if ( woocommerce_product_loop() ) : ?>
			<div class="grid-products">
				<?php
				while ( have_posts() ) {
					the_post();
					wc_get_template_part( 'content', 'product' );
				}
				?>
			</div>

			<div class="shop-more">
				<?php woocommerce_pagination(); ?>
			</div>
		<?php else : ?>
			<div class="shop-empty">
				<b>هنوز محصولی در این دسته نیست</b>
				<p>محصولات از پنل وردپرس → محصولات اضافه می‌شوند.</p>
				<a class="btn btn-dark" href="<?php echo esc_url( noyan_shop_url() ); ?>">همهٔ محصولات</a>
			</div>
		<?php endif; ?>

		<div style="margin-top:40px" data-reveal>
			<div class="size-help">
				<div>
					<b>سایزت را مطمئن نیستی؟</b>
					<small>قد و دور سینه‌ات را بفرست تا سایز درست را پیشنهاد بدهیم.</small>
				</div>
				<a class="btn btn-lime btn-sm" href="<?php echo esc_url( noyan_whatsapp_url( 'سلام، برای انتخاب سایز راهنمایی می‌خواهم.' ) ); ?>" target="_blank" rel="noopener">مشاورهٔ سایز در واتساپ</a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
