<?php
/**
 * Home product rails.
 *
 * @package Noyan
 */

if ( function_exists( 'noyan_home_rail_products' ) ) {
	$new_products  = noyan_home_rail_products( 'new', absint( noyan_mod( 'new_limit', 8 ) ) );
	$best_products = noyan_home_rail_products( 'best', absint( noyan_mod( 'best_limit', 8 ) ) );
} else {
	$new_products  = function_exists( 'noyan_get_products' ) ? noyan_get_products( absint( noyan_mod( 'new_limit', 8 ) ), 'date' ) : array();
	$best_products = function_exists( 'noyan_get_products' ) ? noyan_get_products( absint( noyan_mod( 'best_limit', 8 ) ), 'popularity' ) : array();
}

$show_new  = noyan_show( 'new_products' );
$show_best = noyan_show( 'best_products' );

$sections = array();

if ( $show_new ) {
	$sections[] = array(
		'eyebrow' => noyan_mod( 'new_eyebrow', 'کالکشن پاییز ۱۴۰۵' ),
		'title'   => noyan_mod( 'new_title', 'تازه رسیده‌ها' ),
		'more'    => noyan_mod( 'new_more_text', 'مشاهده همه' ),
		'products'=> $new_products,
		'nav'     => 'featured',
		'data'    => 'data-featured',
		'empty_title' => 'کالکشن به‌زودی',
		'empty_text'  => 'هنوز محصولی به فروشگاه اضافه نشده است. از پنل وردپرس → محصولات، اولین محصول را اضافه کن.',
	);
}

if ( $show_best && ( $best_products || current_user_can( 'edit_products' ) ) ) {
	$sections[] = array(
		'eyebrow' => noyan_mod( 'best_eyebrow', 'انتخاب نویان' ),
		'title'   => noyan_mod( 'best_title', 'پرفروش‌ترین‌ها' ),
		'more'    => 'مشاهده همه',
		'products'=> $best_products,
		'nav'     => 'picks',
		'data'    => 'data-picks',
		'empty_title' => 'هنوز پرفروشی ثبت نشده',
		'empty_text'  => 'این بخش خودکار از محصولاتی پر می‌شود که فروش داشته باشند. برای شروع، در ویرایش هر محصول تیک «پرفروش‌ترین‌ها» را بزن یا محصولی را «ویژه» کن.',
	);
}
?>
<?php foreach ( $sections as $section ) : ?>
	<section class="section">
		<div class="container">
			<div class="sec-head picks-head" data-reveal>
				<div>
					<span class="eyebrow"><?php echo esc_html( $section['eyebrow'] ); ?></span>
					<h2 class="sec-title"><?php echo esc_html( $section['title'] ); ?></h2>
				</div>
				<div class="picks-nav">
					<a class="link-more ghost" href="<?php echo esc_url( noyan_shop_url() ); ?>"><?php echo esc_html( $section['more'] ); ?></a>
					<button class="nav-btn" type="button" data-<?php echo esc_attr( $section['nav'] ); ?>-prev aria-label="قبلی"><?php echo noyan_icon( 'arrow-right', 18 ); // phpcs:ignore ?></button>
					<button class="nav-btn" type="button" data-<?php echo esc_attr( $section['nav'] ); ?>-next aria-label="بعدی"><?php echo noyan_icon( 'arrow-left', 18 ); // phpcs:ignore ?></button>
				</div>
			</div>

			<div class="picks" <?php echo $section['data']; // phpcs:ignore ?>>
				<?php if ( $section['products'] ) : ?>
					<?php foreach ( $section['products'] as $product ) : ?>
						<?php echo noyan_product_card( $product, true ); // phpcs:ignore ?>
					<?php endforeach; ?>
				<?php else : ?>
					<div class="shop-empty" data-reveal>
						<b><?php echo esc_html( $section['empty_title'] ); ?></b>
						<p><?php echo esc_html( $section['empty_text'] ); ?></p>
						<?php if ( current_user_can( 'edit_products' ) ) : ?>
							<a class="btn btn-dark" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>">مدیریت محصولات</a>
						<?php else : ?>
							<a class="btn btn-dark" href="<?php echo esc_url( noyan_page_url( 'contact', home_url( '/contact/' ) ) ); ?>">تماس با نویان</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endforeach; ?>
