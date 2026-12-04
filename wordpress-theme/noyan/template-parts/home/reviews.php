<?php
/**
 * Home reviews.
 *
 * @package Noyan
 */

$reviews = array();
for ( $i = 1; $i <= 3; $i++ ) {
	$reviews[] = array(
		'name'   => noyan_mod( 'rev' . $i . '_name', 'مشتری نویان' ),
		'meta'   => noyan_mod( 'rev' . $i . '_meta', '' ),
		'text'   => noyan_mod( 'rev' . $i . '_text', '' ),
		'avatar' => noyan_mod( 'rev' . $i . '_avatar', noyan_img( 'hero-a.jpg' ) ),
	);
}
?>
<section class="section" id="reviews">
	<div class="container">
		<div class="sec-head" data-reveal>
			<div>
				<span class="eyebrow"><?php echo esc_html( noyan_mod( 'rev_eyebrow', 'نظر مشتریان' ) ); ?></span>
				<h2 class="sec-title"><?php echo esc_html( noyan_mod( 'rev_title', 'از زبان خودشان' ) ); ?></h2>
			</div>
			<div class="rev-summary">
				<span class="score"><?php echo esc_html( noyan_mod( 'rev_score', '۴.۹' ) ); ?></span>
				<div>
					<?php echo noyan_stars( 5, 13 ); // phpcs:ignore ?>
					<small style="display:block;font-size:10px;color:var(--muted)"><?php echo esc_html( noyan_mod( 'rev_count', '۸۶۰ نظر ثبت‌شده' ) ); ?></small>
				</div>
			</div>
		</div>
		<div class="rev-grid">
			<?php foreach ( $reviews as $i => $review ) : ?>
				<article class="rev" data-reveal style="--d:<?php echo esc_attr( ( $i * 0.1 ) . 's' ); ?>">
					<?php echo noyan_stars( 5, 13 ); // phpcs:ignore ?>
					<p>«<?php echo esc_html( $review['text'] ); ?>»</p>
					<div class="rev-author">
						<span class="avatar"><img src="<?php echo esc_url( $review['avatar'] ); ?>" alt="<?php echo esc_attr( $review['name'] ); ?>" loading="lazy"></span>
						<span>
							<b><?php echo esc_html( $review['name'] ); ?></b>
							<small><?php echo esc_html( $review['meta'] ); ?></small>
							<span class="rev-verified"><?php echo noyan_icon( 'check', 11 ); // phpcs:ignore ?> خرید تأییدشده</span>
						</span>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
