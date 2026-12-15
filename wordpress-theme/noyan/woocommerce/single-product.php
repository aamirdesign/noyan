<?php
/**
 * Single product.
 *
 * @package Noyan
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	global $product;

	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}

	$main_id = $product->get_image_id();
	$gallery = $product->get_gallery_image_ids();
	$images  = array();
	if ( $main_id ) {
		$images[] = $main_id;
	}
	$images = array_merge( $images, $gallery );
	if ( ! $images ) {
		$images[] = 0;
	}

	$cats = get_the_terms( $product->get_id(), 'product_cat' );
	?>
	<section class="container pd-wrap">
		<?php
		do_action( 'woocommerce_before_single_product' );
		if ( function_exists( 'woocommerce_output_all_notices' ) ) {
			woocommerce_output_all_notices();
		}
		?>
		<nav class="crumbs" aria-label="مسیر">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span>
			<a href="<?php echo esc_url( noyan_shop_url() ); ?>">فروشگاه</a><span class="sep">/</span>
			<span><?php the_title(); ?></span>
		</nav>

		<div class="pd">
			<div class="pd-gallery">
				<div class="pd-thumbs">
					<?php foreach ( $images as $i => $img_id ) : ?>
						<button type="button" class="pd-thumb<?php echo 0 === $i ? ' active' : ''; ?>" data-thumb="<?php echo esc_attr( $i ); ?>" aria-label="تصویر <?php echo esc_attr( $i + 1 ); ?>">
							<?php
							echo $img_id
								? wp_get_attachment_image( $img_id, 'thumbnail', false, array( 'data-large' => wp_get_attachment_image_url( $img_id, 'noyan-square' ) ) )
								: wc_placeholder_img( 'thumbnail' ); // phpcs:ignore
							?>
						</button>
					<?php endforeach; ?>
				</div>
				<div class="pd-main">
					<?php if ( $product->is_on_sale() ) : ?>
						<span class="badge sale">حراج</span>
					<?php endif; ?>
					<img id="pdMainImg"
						src="<?php echo esc_url( $images[0] ? wp_get_attachment_image_url( $images[0], 'noyan-square' ) : wc_placeholder_img_src( 'noyan-square' ) ); ?>"
						alt="<?php the_title_attribute(); ?>">
				</div>
			</div>

			<div class="pd-info">
				<span class="pd-cat"><?php echo esc_html( $cats && ! is_wp_error( $cats ) ? $cats[0]->name : 'نویان' ); ?></span>
				<h1 class="pd-title"><?php the_title(); ?></h1>

				<div class="pd-rate">
					<?php if ( $product->get_average_rating() > 0 ) : ?>
						<?php echo wc_get_rating_html( $product->get_average_rating() ); // phpcs:ignore ?>
						<span><?php echo esc_html( number_format_i18n( (float) $product->get_average_rating(), 1 ) ); ?> از ۵</span>
						<span>·</span>
						<a href="#tab-reviews"><?php echo esc_html( number_format_i18n( $product->get_review_count() ) ); ?> نظر</a>
					<?php endif; ?>
					<span class="pd-stock"><?php echo $product->is_in_stock() ? 'موجود در انبار' : 'ناموجود'; ?></span>
				</div>

				<div class="pd-price"><?php echo $product->get_price_html(); // phpcs:ignore ?></div>

				<?php if ( $product->get_short_description() ) : ?>
					<div class="pd-desc">
						<span class="pd-desc-label">دربارهٔ محصول</span>
						<?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?>
					</div>
				<?php endif; ?>

				<div class="pd-cart">
					<?php woocommerce_template_single_add_to_cart(); ?>
				</div>

				<?php
				/*
				 * Trust notes under the add-to-cart button. Texts and icons are
				 * editable in Customizer → تنظیمات نویان → صفحهٔ محصول.
				 */
				$noyan_notes = array(
					array( 'pd_note_1', 'truck', 'ارسال رایگان برای سفارش‌های بالای ۲٬۵۰۰٬۰۰۰ تومان', true ),
					array( 'pd_note_2', 'refresh', 'تعویض سایز تا ۷ روز پس از دریافت', true ),
					array( 'pd_note_3', 'shield', 'تضمین اصالت و کیفیت دوخت نویان', true ),
					array( 'pd_note_4', 'headset', '', false ),
				);
				$noyan_notes_out = array();

				foreach ( $noyan_notes as $noyan_note ) {
					if ( ! (bool) noyan_mod( $noyan_note[0] . '_show', $noyan_note[3] ) ) {
						continue;
					}

					$noyan_note_text = trim( (string) noyan_mod( $noyan_note[0] . '_text', $noyan_note[2] ) );

					if ( '' === $noyan_note_text ) {
						continue;
					}

					$noyan_notes_out[] = array(
						'icon' => (string) noyan_mod( $noyan_note[0] . '_icon', $noyan_note[1] ),
						'text' => $noyan_note_text,
					);
				}
				?>
				<?php if ( $noyan_notes_out ) : ?>
					<ul class="pd-notes">
						<?php foreach ( $noyan_notes_out as $noyan_note ) : ?>
							<li>
								<?php
								if ( 'none' !== $noyan_note['icon'] ) {
									echo noyan_icon( $noyan_note['icon'], 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								echo esc_html( $noyan_note['text'] );
								?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<div class="accordion" id="tab-reviews">
					<div class="acc-item">
						<button type="button" class="acc-btn" aria-expanded="true">مشخصات محصول <?php echo noyan_icon( 'plus', 16 ); // phpcs:ignore ?></button>
						<div class="acc-panel">
							<div class="acc-inner">
								<?php
								$attributes = $product->get_attributes();
								if ( $attributes ) {
									echo '<table class="shop_attributes">';
									foreach ( $attributes as $attribute ) {
										if ( ! $attribute->get_visible() ) {
											continue;
										}
										$values = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
										echo '<tr><th>' . esc_html( wc_attribute_label( $attribute->get_name() ) ) . '</th><td>' . esc_html( implode( '، ', $values ) ) . '</td></tr>';
									}
									echo '</table>';
								} else {
									echo '<p>مشخصات تکمیلی این محصول به‌زودی اضافه می‌شود.</p>';
								}
								?>
							</div>
						</div>
					</div>
					<div class="acc-item">
						<button type="button" class="acc-btn" aria-expanded="false">توضیحات کامل <?php echo noyan_icon( 'plus', 16 ); // phpcs:ignore ?></button>
						<div class="acc-panel">
							<div class="acc-inner"><?php the_content(); ?></div>
						</div>
					</div>
					<div class="acc-item">
						<button type="button" class="acc-btn" aria-expanded="false">ارسال و مرجوعی <?php echo noyan_icon( 'plus', 16 ); // phpcs:ignore ?></button>
						<div class="acc-panel">
							<div class="acc-inner">ارسال سبزوار ۲۴ تا ۴۸ ساعت کاری و شهرستان ۲ تا ۴ روز کاری. تعویض سایز تا ۷ روز، در صورت سالم بودن برچسب و عدم استفاده. هزینهٔ ارسال مرجوعی در صورت ایراد تولیدی با نویان است.</div>
						</div>
					</div>
					<?php if ( comments_open() ) : ?>
						<div class="acc-item">
							<button type="button" class="acc-btn" aria-expanded="false">نظرات مشتریان <?php echo noyan_icon( 'plus', 16 ); // phpcs:ignore ?></button>
							<div class="acc-panel">
								<div class="acc-inner woocommerce-reviews-inner">
									<?php comments_template(); ?>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>

	<?php
	$related_ids = wc_get_related_products( $product->get_id(), 4 );
	if ( $related_ids ) :
		?>
		<section class="section">
			<div class="container">
				<div class="sec-head" data-reveal>
					<div>
						<span class="eyebrow">تکمیل استایل</span>
						<h2 class="sec-title">شاید این‌ها را هم بخواهی</h2>
					</div>
					<a class="link-more" href="<?php echo esc_url( noyan_shop_url() ); ?>">همهٔ محصولات <?php echo noyan_icon( 'arrow-left', 16 ); // phpcs:ignore ?></a>
				</div>
				<div class="grid-products">
					<?php
					foreach ( $related_ids as $related_id ) {
						echo noyan_product_card( $related_id ); // phpcs:ignore
					}
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>
	<?php
endwhile;

get_footer();
