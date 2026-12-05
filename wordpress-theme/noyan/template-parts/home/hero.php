<?php
/**
 * Home hero.
 *
 * @package Noyan
 */

$float_id = absint( noyan_mod( 'hero_float_product', 0 ) );
$float    = ( $float_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $float_id ) : null;

if ( ! $float && function_exists( 'noyan_get_products' ) ) {
	$latest = noyan_get_products( 1 );
	$float  = $latest ? $latest[0] : null;
}

$float_link  = $float ? get_permalink( $float->get_id() ) : noyan_shop_url();
$float_name  = $float ? $float->get_name() : 'هودی اورسایز نویان';
$float_price = $float ? $float->get_price_html() : '۲٬۸۹۰٬۰۰۰ تومان';
$float_img   = $float ? $float->get_image( 'noyan-square' ) : '<img src="' . esc_url( noyan_mod( 'hero_float_image', noyan_img( 'p1.jpg' ) ) ) . '" alt="">';

$btn_url  = noyan_mod( 'hero_btn_url', '' );
$btn_url  = $btn_url ? $btn_url : noyan_shop_url();
$promo_url = noyan_mod( 'hero_promo_cta_url', '' );
$promo_url = $promo_url ? $promo_url : noyan_shop_url();

$stories = array(
	array( noyan_mod( 'story_1_img', noyan_img( 'story.jpg' ) ), 'ویدیو' ),
	array( noyan_mod( 'story_2_img', noyan_img( 'story-2.jpg' ) ), 'پاییز' ),
	array( noyan_mod( 'story_3_img', noyan_img( 'p7.jpg' ) ), 'استایل' ),
);
?>
<section class="hero">
	<div class="container">
		<?php if ( noyan_show( 'stories' ) ) : ?>
		<div class="story-bar" data-reveal>
			<div class="story-orbs">
				<?php foreach ( $stories as $i => $story ) : ?>
					<button class="story-orb" type="button" data-open-story data-story-index="<?php echo esc_attr( $i ); ?>" data-label="<?php echo esc_attr( $story[1] ); ?>" aria-label="استوری <?php echo esc_attr( $story[1] ); ?>">
						<span class="story-ring"><img src="<?php echo esc_url( $story[0] ); ?>" alt="بوتیک نویان" width="160" height="160"></span>
						<?php if ( 0 === $i ) : ?>
							<span class="story-play"><?php echo noyan_icon( 'play', 22 ); // phpcs:ignore ?></span>
						<?php endif; ?>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="story-copy">
				<b><?php echo esc_html( noyan_mod( 'story_heading', 'استوری‌های نویان' ) ); ?></b>
				<span><?php echo esc_html( noyan_mod( 'story_sub', 'سه روایت کوتاه از بوتیک' ) ); ?></span>
			</div>
			<span class="story-hint"><?php echo esc_html( noyan_mod( 'story_hint', 'برای دیدن بزن' ) ); ?></span>
		</div>
		<?php endif; ?>

		<div class="hero-card">
			<span class="hero-watermark" aria-hidden="true"><?php echo esc_html( noyan_mod( 'hero_watermark', 'NOYAN' ) ); ?></span>
			<div class="hero-copy">
				<span class="hero-tag"><i></i> <?php echo esc_html( noyan_mod( 'hero_tag', 'کالکشن پاییز ۱۴۰۵ — آنلاین شد' ) ); ?></span>
				<h1 class="hero-title"><?php echo esc_html( noyan_mod( 'hero_title_1', 'کاکا امیر' ) ); ?><br><span class="outline"><?php echo esc_html( noyan_mod( 'hero_title_2', 'خاص‌ترینا اینجاست' ) ); ?></span></h1>
				<p class="hero-sub"><?php echo esc_html( noyan_mod( 'hero_sub', 'بوتیک استریت‌ویر مردانهٔ نویان؛ هودی، سویشرت و تی‌شرت‌های اورسایز با پارچهٔ سنگین و دوخت تمیز. برای آن‌هایی که لباس را بخشی از لحن خودشان می‌دانند.' ) ); ?></p>
				<div class="hero-actions">
					<a class="btn btn-lime" href="<?php echo esc_url( $btn_url ); ?>"><?php echo esc_html( noyan_mod( 'hero_btn_text', 'دیدن کالکشن' ) ); ?> <?php echo noyan_icon( 'arrow-left' ); // phpcs:ignore ?></a>
					<?php if ( noyan_show( 'stories' ) ) : ?>
					<button class="btn btn-outline-light" type="button" data-open-story><?php echo esc_html( noyan_mod( 'hero_btn2_text', 'یه نگاه به بوتیک' ) ); ?> <?php echo noyan_icon( 'play' ); // phpcs:ignore ?></button>
					<?php endif; ?>
				</div>
				<ul class="hero-proof">
					<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
						<li><?php echo noyan_icon( 'check', 14 ); // phpcs:ignore ?> <?php echo esc_html( noyan_mod( 'hero_proof_' . $i, 'مزیت ' . $i ) ); ?></li>
					<?php endfor; ?>
				</ul>
			</div>

			<div class="hero-stage">
				<span class="hero-halo" aria-hidden="true"></span>
				<span class="hero-word" aria-hidden="true"><?php echo esc_html( noyan_mod( 'hero_watermark', 'NOYAN' ) ); ?></span>
				<figure class="hero-cut">
					<img src="<?php echo esc_url( noyan_mod( 'hero_image', noyan_img( 'hero-sato.jpg' ) ) ); ?>" alt="هودی نویان" width="483" height="605" fetchpriority="high" style="object-position:50% 16%">
				</figure>
				<?php if ( noyan_mod( 'hero_head_image', noyan_img( 'hero-head.png' ) ) ) : ?>
					<div class="hero-head" aria-hidden="true">
						<img src="<?php echo esc_url( noyan_mod( 'hero_head_image', noyan_img( 'hero-head.png' ) ) ); ?>" alt="" width="483" height="605" fetchpriority="high">
					</div>
				<?php endif; ?>
				<span class="hero-stamp" aria-hidden="true"><?php echo nl2br( esc_html( noyan_mod( 'hero_stamp', "DROP\n۰۲" ) ) ); ?></span>
				<a class="float-product" href="<?php echo esc_url( $float_link ); ?>">
					<?php echo $float_img; // phpcs:ignore ?>
					<span class="fp-meta">
						<small>پرفروش‌ترین این هفته</small>
						<strong><?php echo esc_html( $float_name ); ?></strong>
						<span class="fp-price"><?php echo $float_price; // phpcs:ignore ?></span>
					</span>
					<span class="fp-go"><?php echo noyan_icon( 'arrow-left', 16 ); // phpcs:ignore ?></span>
				</a>
			</div>
		</div>

		<div class="hero-promo" data-reveal>
			<?php
			$promo_icons = array( 'truck', 'refresh', 'shield', 'headset' );
			for ( $i = 1; $i <= 4; $i++ ) :
				?>
				<div class="hp-item">
					<span class="hp-icon"><?php echo noyan_icon( $promo_icons[ $i - 1 ], 18 ); // phpcs:ignore ?></span>
					<span><b><?php echo esc_html( noyan_mod( 'hero_promo_' . $i . '_title', 'مزیت' ) ); ?></b><?php echo esc_html( noyan_mod( 'hero_promo_' . $i . '_sub', '' ) ); ?></span>
				</div>
			<?php endfor; ?>
			<div class="hp-cta"><a class="btn btn-dark" href="<?php echo esc_url( $promo_url ); ?>"><?php echo esc_html( noyan_mod( 'hero_promo_cta_text', 'خرید کالکشن' ) ); ?></a></div>
		</div>
	</div>
</section>
