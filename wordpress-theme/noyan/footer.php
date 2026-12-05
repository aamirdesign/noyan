<?php
/**
 * Footer.
 *
 * @package Noyan
 */
?>
</main>

<?php
if ( noyan_show( 'stories' ) ) {
	noyan_story_modal();
}
noyan_mobile_menu();
noyan_search_modal();
noyan_cart_drawer();
?>

<div class="overlay" id="wishOverlay" data-close-wish></div>
<aside class="drawer" id="wishDrawer" aria-label="علاقه‌مندی‌ها" aria-hidden="true">
	<div class="drawer-head">
		<h3><?php echo esc_html( noyan_mod( 'wish_title', 'علاقه‌مندی‌ها' ) ); ?></h3>
		<button class="icon-btn" type="button" data-close-wish aria-label="بستن"><?php echo noyan_icon( 'close' ); // phpcs:ignore ?></button>
	</div>
	<div class="drawer-body" id="wishBody">
		<p class="note"><?php echo esc_html( noyan_mod( 'wish_empty', 'محصولی را با قلب ذخیره کن تا اینجا ببینی.' ) ); ?></p>
	</div>
	<div class="drawer-foot">
		<a class="btn btn-dark btn-block" href="<?php echo esc_url( noyan_shop_url() ); ?>">ادامهٔ خرید</a>
	</div>
</aside>

<footer class="site-footer">
	<div class="footer-card">
		<div class="footer-top">
			<div class="f-brand">
				<?php noyan_logo( true ); ?>
				<p><?php echo esc_html( noyan_mod( 'footer_about', 'بوتیک استریت‌ویر مردانهٔ نویان؛ انتخابی برای آن‌هایی که لباس را بخشی از لحن خودشان می‌دانند. خاص‌ترینا اینجاست.' ) ); ?></p>
				<?php echo noyan_social_links(); // phpcs:ignore ?>

				<?php if ( noyan_show( 'newsletter' ) ) : ?>
				<div class="newsletter">
					<label for="nlEmail"><?php echo esc_html( noyan_mod( 'newsletter_title', 'از دراپ‌های بعدی باخبر شو' ) ); ?></label>
					<form class="nl-form" data-newsletter>
						<input id="nlEmail" type="text" name="email" placeholder="ایمیل یا شماره موبایل" required aria-label="ایمیل یا شماره موبایل">
						<button type="submit" aria-label="عضویت"><?php echo noyan_icon( 'arrow-left' ); // phpcs:ignore ?></button>
					</form>
					<small><?php echo esc_html( noyan_mod( 'newsletter_note', 'هفته‌ای یک ایمیل، فقط چیزهای مهم.' ) ); ?></small>
				</div>
				<?php endif; ?>
			</div>

			<div>
				<div class="f-title"><?php echo esc_html( noyan_mod( 'footer_col_shop', 'فروشگاه' ) ); ?></div>
				<?php
				if ( has_nav_menu( 'footer_shop' ) ) {
					wp_nav_menu( array(
						'theme_location' => 'footer_shop',
						'container'      => false,
						'menu_class'     => 'f-links',
						'depth'          => 1,
					) );
				} else {
					noyan_footer_fallback( 'shop' );
				}
				?>
			</div>

			<div>
				<div class="f-title"><?php echo esc_html( noyan_mod( 'footer_col_about', 'نویان' ) ); ?></div>
				<?php
				if ( has_nav_menu( 'footer_about' ) ) {
					wp_nav_menu( array(
						'theme_location' => 'footer_about',
						'container'      => false,
						'menu_class'     => 'f-links',
						'depth'          => 1,
					) );
				} else {
					noyan_footer_fallback( 'about' );
				}
				?>
			</div>

			<div>
				<div class="f-title"><?php echo esc_html( noyan_mod( 'footer_col_support', 'پشتیبانی' ) ); ?></div>
				<?php
				if ( has_nav_menu( 'footer_support' ) ) {
					wp_nav_menu( array(
						'theme_location' => 'footer_support',
						'container'      => false,
						'menu_class'     => 'f-links',
						'depth'          => 1,
					) );
				} else {
					noyan_footer_fallback( 'support' );
				}
				?>
			</div>
		</div>

		<div class="footer-bottom">
			<div class="fb-right">
				<?php
				$enamad = noyan_mod( 'enamad_html', '' );
				if ( $enamad ) {
					echo '<div class="enamad-slot">' . wp_kses_post( $enamad ) . '</div>';
				} else {
					echo '<div class="enamad-slot" aria-label="جای لوگوی اینماد"><span class="sr-only">جای لوگوی اینماد</span></div>';
				}
				?>
				<span><?php echo esc_html( noyan_mod( 'copyright', '© ۱۴۰۵ نویان — تمام حقوق محفوظ است.' ) ); ?></span>
			</div>

			<div class="pay-badges">
				<?php
				$badges = noyan_mod( 'payment_badges', 'زرین‌پال، شتاب، پرداخت در محل' );
				foreach ( preg_split( '/[،,]/u', $badges ) as $badge ) {
					$badge = trim( $badge );
					if ( $badge ) {
						echo '<span>' . esc_html( $badge ) . '</span>';
					}
				}
				?>
			</div>

			<span><?php echo esc_html( noyan_mod( 'footer_address', 'سبزوار، میدان ال‌احمد، امیرکبیر ۱۸' ) ); ?> ✳</span>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
