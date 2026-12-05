<?php
/**
 * Home lookbook with product hotspots.
 *
 * @package Noyan
 */

$hotspots = array(
	array( absint( noyan_mod( 'hs1_product', 0 ) ), absint( noyan_mod( 'hs1_top', 52 ) ), absint( noyan_mod( 'hs1_left', 48 ) ) ),
	array( absint( noyan_mod( 'hs2_product', 0 ) ), absint( noyan_mod( 'hs2_top', 88 ) ), absint( noyan_mod( 'hs2_left', 60 ) ) ),
	array( absint( noyan_mod( 'hs3_product', 0 ) ), absint( noyan_mod( 'hs3_top', 31 ) ), absint( noyan_mod( 'hs3_left', 44 ) ) ),
);

$fallback_products = function_exists( 'noyan_get_products' ) ? noyan_get_products( 3, 'date' ) : array();
$hotspot_products  = array();

foreach ( $hotspots as $i => $spot ) {
	$product = $spot[0] && function_exists( 'wc_get_product' ) ? wc_get_product( $spot[0] ) : null;
	if ( ! $product && isset( $fallback_products[ $i ] ) ) {
		$product = $fallback_products[ $i ];
	}
	$hotspot_products[] = array( $product, $spot[1], $spot[2] );
}
?>
<section class="section">
	<div class="container">
		<div class="sec-head" data-reveal>
			<div>
				<span class="eyebrow"><?php echo esc_html( noyan_mod( 'look_eyebrow', 'استایل خیابان' ) ); ?></span>
				<h2 class="sec-title"><?php echo esc_html( noyan_mod( 'look_title', 'این استایل را بخر' ) ); ?></h2>
			</div>
			<a class="link-more" href="<?php echo esc_url( noyan_shop_url() ); ?>"><?php echo esc_html( noyan_mod( 'look_more_text', 'همهٔ کالکشن' ) ); ?> <?php echo noyan_icon( 'arrow-left', 16 ); // phpcs:ignore ?></a>
		</div>

		<div class="look" data-lookbook data-reveal>
			<img src="<?php echo esc_url( noyan_mod( 'look_image', noyan_img( 'look.jpg' ) ) ); ?>" alt="لوک‌بوک نویان — استایل خیابان" loading="lazy">
			<div class="look-caption">
				<span class="eyebrow light"><?php echo esc_html( noyan_mod( 'look_label', 'LOOK 01' ) ); ?></span>
				<h3><?php echo esc_html( noyan_mod( 'look_heading', 'لایه‌های شهر' ) ); ?></h3>
				<p><?php echo esc_html( noyan_mod( 'look_text', 'روی نقطه‌ها بزن تا قطعه‌های این استایل را ببینی.' ) ); ?></p>
			</div>

			<?php foreach ( $hotspot_products as $spot ) : ?>
				<?php if ( $spot[0] instanceof WC_Product ) : ?>
					<?php $product = $spot[0]; ?>
					<button class="hotspot" type="button" data-hs="<?php echo esc_attr( $product->get_id() ); ?>" style="top:<?php echo esc_attr( $spot[1] ); ?>%;left:<?php echo esc_attr( $spot[2] ); ?>%" aria-label="<?php echo esc_attr( $product->get_name() ); ?>"></button>
					<div class="hotspot-card" data-hs-card="<?php echo esc_attr( $product->get_id() ); ?>">
						<?php echo $product->get_image( 'thumbnail' ); // phpcs:ignore ?>
						<div class="hc-meta">
							<small><?php echo esc_html( noyan_product_cat_name( $product ) ); ?></small>
							<strong><?php echo esc_html( $product->get_name() ); ?></strong>
							<span class="hc-price"><?php echo $product->get_price_html(); // phpcs:ignore ?></span>
						</div>
						<a class="hc-go" href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" aria-label="مشاهده <?php echo esc_attr( $product->get_name() ); ?>"><?php echo noyan_icon( 'arrow-left' ); // phpcs:ignore ?></a>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
