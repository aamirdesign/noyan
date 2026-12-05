<?php
/**
 * Template Name: تماس با نویان
 *
 * @package Noyan
 */

get_header();

$sent = isset( $_GET['sent'] ) ? sanitize_text_field( wp_unslash( $_GET['sent'] ) ) : '';
?>
<section class="page-hero">
	<div class="container">
		<nav class="crumbs" aria-label="مسیر">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span><span>تماس</span>
		</nav>
		<h1><?php echo esc_html( noyan_mod( 'contact_title', 'از نویان بپرس' ) ); ?></h1>
		<p class="lead"><?php echo esc_html( noyan_mod( 'contact_lead', 'سوالی دربارهٔ سایز، ارسال یا سفارش داری؟ ما اینجاییم. سریع‌ترین راه، واتساپ است؛ ولی فرم پایین هم مستقیم به تیم پشتیبانی می‌رسد.' ) ); ?></p>
	</div>
</section>

<section class="section" style="padding-top:0">
	<div class="container">
		<div class="contact-grid">
			<div data-reveal>
				<?php noyan_contact_cards(); ?>

				<div class="contact-map">
					<iframe title="نقشهٔ بوتیک نویان در سبزوار" data-src="<?php echo esc_url( noyan_mod( 'map_embed', 'https://www.openstreetmap.org/export/embed.html?bbox=57.6613%2C36.2103%2C57.6853%2C36.2249&layer=mapnik&marker=36.21635%2C57.67262' ) ); ?>" loading="lazy"></iframe>
				</div>
				<div class="contact-map-actions">
					<a class="btn btn-dark" href="<?php echo esc_url( noyan_mod( 'neshan_url', 'https://neshan.org/maps/@36.21635,57.67262,16z' ) ); ?>" target="_blank" rel="noopener">مسیریابی با نشان</a>
					<a class="btn btn-outline" href="<?php echo esc_url( noyan_mod( 'balad_url', 'https://balad.ir/search/%D8%A8%D9%88%D8%AA%DB%8C%DA%A9%20%D9%86%D9%88%DB%8C%D8%A7%D9%86%20%D8%B3%D8%A8%D8%B2%D9%88%D8%A7%D8%B1' ) ); ?>" target="_blank" rel="noopener">مسیریابی با بلد</a>
				</div>
				<p class="contact-map-note"><?php echo esc_html( noyan_mod( 'address', 'خراسان رضوی، سبزوار، میدان ال‌احمد، روبه‌روی امیرکبیر ۱۸، بوتیک نویان' ) ); ?> — برای مراجعهٔ حضوری، قبلش هماهنگ کن.</p>
			</div>

			<?php if ( noyan_show( 'contact_form' ) ) : ?>
			<form class="contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-reveal>
				<input type="hidden" name="action" value="noyan_contact">
				<?php wp_nonce_field( 'noyan_contact', 'noyan_contact_nonce' ); ?>
				<h3><?php echo esc_html( noyan_mod( 'contact_form_title', 'فرم تماس' ) ); ?></h3>
				<p><?php echo esc_html( noyan_mod( 'contact_form_note', 'اطلاعاتت را بنویس؛ در اولین فرصت (حداکثر یک روز کاری) جواب می‌دهیم.' ) ); ?></p>

				<?php if ( 'ok' === $sent ) : ?>
					<p class="form-alert ok">پیامت ثبت شد. به‌زودی با تو تماس می‌گیریم.</p>
				<?php elseif ( 'error' === $sent ) : ?>
					<p class="form-alert error">ارسال پیام انجام نشد؛ لطفاً فیلدها را کامل کن یا در واتساپ پیام بده.</p>
				<?php endif; ?>

				<div class="form-grid">
					<div class="field">
						<label for="cName">نام و نام خانوادگی *</label>
						<input class="input" id="cName" name="name" required autocomplete="name" placeholder="مثلاً سینا محمدی">
					</div>
					<div class="field">
						<label for="cPhone">شماره تماس *</label>
						<input class="input" id="cPhone" name="phone" required inputmode="numeric" placeholder="09xxxxxxxxx">
					</div>
					<div class="field full">
						<label for="cSubject">موضوع</label>
						<select class="input" id="cSubject" name="subject">
							<option>مشاورهٔ سایز</option>
							<option>پیگیری سفارش</option>
							<option>ارسال و مرجوعی</option>
							<option>همکاری و عمده‌فروشی</option>
							<option>سایر</option>
						</select>
					</div>
					<div class="field full">
						<label for="cMsg">پیام *</label>
						<textarea class="input" id="cMsg" name="message" required placeholder="چه کمکی می‌توانیم بکنیم؟"></textarea>
					</div>
				</div>
				<button class="btn btn-dark btn-block" type="submit" style="margin-top:14px">ارسال پیام <?php echo noyan_icon( 'arrow-left', 16 ); // phpcs:ignore ?></button>
				<p class="note" style="font-size:9.5px;text-align:center;margin-top:8px">اطلاعات تو فقط برای پاسخ‌گویی استفاده می‌شود.</p>
			</form>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
// Optional content added to the contact page in WordPress.
while ( have_posts() ) :
	the_post();
	$content = trim( get_the_content() );
	if ( $content ) :
		?>
		<section class="section" style="padding-top:0">
			<div class="container page-content" data-reveal>
				<?php the_content(); ?>
			</div>
		</section>
		<?php
	endif;
endwhile;
?>

<?php if ( noyan_show( 'faq' ) ) : ?>
<section class="section" id="faq">
	<div class="container">
		<div class="sec-head" data-reveal style="justify-content:center;text-align:center">
			<div>
				<span class="eyebrow">سوالات متداول</span>
				<h2 class="sec-title">چیزهایی که زیاد پرسیده می‌شود</h2>
			</div>
		</div>
		<div class="faq" data-reveal>
			<?php foreach ( noyan_faq_items() as $i => $item ) : ?>
				<div class="acc-item">
					<button class="acc-btn" type="button" aria-expanded="<?php echo 0 === $i ? 'true' : 'false'; ?>"><?php echo esc_html( $item['q'] ); ?> <?php echo noyan_icon( 'plus', 16 ); // phpcs:ignore ?></button>
					<div class="acc-panel">
						<div class="acc-inner"><?php echo esc_html( $item['a'] ); ?></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
get_footer();
