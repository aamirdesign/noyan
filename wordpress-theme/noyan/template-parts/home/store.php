<?php
/**
 * Home store block.
 *
 * @package Noyan
 */

$neshan = noyan_mod( 'neshan_url', 'https://neshan.org/maps/@36.21635,57.67262,16z' );
$balad  = noyan_mod( 'balad_url', 'https://balad.ir/search/%D8%A8%D9%88%D8%AA%DB%8C%DA%A9%20%D9%86%D9%88%DB%8C%D8%A7%D9%86%20%D8%B3%D8%A8%D8%B2%D9%88%D8%A7%D8%B1' );
$map    = noyan_mod( 'map_embed', 'https://www.openstreetmap.org/export/embed.html?bbox=57.6613%2C36.2103%2C57.6853%2C36.2249&layer=mapnik&marker=36.21635%2C57.67262' );
?>
<section class="section" id="store">
	<div class="container">
		<div class="store-block" data-reveal>
			<div class="store-info">
				<span class="eyebrow"><?php echo esc_html( noyan_mod( 'store_eyebrow', 'حضوری هم ببین' ) ); ?></span>
				<h2><?php echo esc_html( noyan_mod( 'store_title', 'بوتیک نویان، سبزوار' ) ); ?></h2>
				<p class="store-address"><?php echo esc_html( noyan_mod( 'store_text', 'خراسان رضوی، سبزوار، میدان ال‌احمد، روبه‌روی امیرکبیر ۱۸، بوتیک نویان. برای مراجعهٔ حضوری، قبلش هماهنگ کن.' ) ); ?></p>
				<div class="store-chips">
					<span class="store-chip"><?php echo esc_html( noyan_mod( 'store_chip_1', 'شنبه تا پنجشنبه · ۱۰ تا ۲۰' ) ); ?></span>
					<span class="store-chip"><?php echo esc_html( noyan_mod( 'store_chip_2', 'پارکینگ نزدیک' ) ); ?></span>
				</div>
				<div class="store-actions">
					<a class="btn btn-dark" href="<?php echo esc_url( $neshan ); ?>" target="_blank" rel="noopener">
						<?php echo noyan_icon( 'pin', 16 ); // phpcs:ignore ?> مسیریابی با نشان
					</a>
					<a class="btn btn-outline" href="<?php echo esc_url( $balad ); ?>" target="_blank" rel="noopener">
						<?php echo noyan_icon( 'pin', 16 ); // phpcs:ignore ?> مسیریابی با بلد
					</a>
				</div>
			</div>
			<div class="store-map">
				<iframe title="نقشهٔ بوتیک نویان در سبزوار" data-src="<?php echo esc_url( $map ); ?>" loading="lazy"></iframe>
				<span class="store-pin"><i><?php echo noyan_icon( 'pin', 14 ); // phpcs:ignore ?></i> <?php echo esc_html( noyan_mod( 'store_pin', 'نویان · میدان ال‌احمد' ) ); ?></span>
			</div>
		</div>
	</div>
</section>
