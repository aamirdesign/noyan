<?php
/**
 * Checkout extras: the 4-installment (Torob Pay) card below the checkout form.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the installment card under the checkout form.
 *
 * The card sits after `</form>` (below the payment box) and never touches
 * WooCommerce's own payment markup, so adding a gateway later stays safe.
 */
function noyan_render_installment_card() {
	if ( ! noyan_show( 'installment' ) ) {
		return;
	}

	$badge   = noyan_mod( 'installment_badge', '۴ قسط' );
	$logo    = noyan_mod( 'installment_logo', noyan_img( 'torobpay.svg' ) );
	$title   = noyan_mod( 'installment_title', 'خرید ۴ قسطه از ترب پی' );
	$text    = noyan_mod( 'installment_text', 'بدون نیاز به کارت اعتباری؛ مبلغ خرید را از ترب پی در ۴ قسط پرداخت کنید. برای دریافت لینک و هماهنگی، در واتساپ پیام بدهید.' );
	$button  = noyan_mod( 'installment_btn', 'هماهنگی خرید اقساطی در واتساپ' );
	$message = noyan_mod( 'installment_wa_text', 'سلام، برای خرید ۴ قسطه از ترب پی راهنمایی می‌خواهم.' );
	$note    = noyan_mod( 'installment_note', 'پرداخت اقساطی توسط ترب پی انجام می‌شود.' );
	$phone   = noyan_mod( 'phone_display', '۰۹۳۳ ۰۳۳ ۷۹۹۳' );
	$link    = noyan_whatsapp_url( $message );
	?>
	<aside class="noyan-installments" aria-labelledby="noyan-installments-title">
		<span class="ni-badge<?php echo $logo ? ' ni-badge-logo' : ''; ?>">
			<?php if ( $logo ) : ?>
				<img src="<?php echo esc_url( $logo ); ?>" alt="ترب‌پی" width="44" height="44" loading="lazy">
			<?php else : ?>
				<?php echo esc_html( $badge ); ?>
			<?php endif; ?>
		</span>

		<div class="ni-body">
			<h3 id="noyan-installments-title"><?php echo esc_html( $title ); ?></h3>
			<p class="ni-text"><?php echo esc_html( $text ); ?></p>

			<a class="btn btn-dark ni-btn" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener">
				<?php echo noyan_icon( 'whatsapp', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( $button ); ?></span>
			</a>

			<?php if ( $phone ) : ?>
				<span class="ni-meta">
					<span class="ni-phone"><?php echo esc_html( $phone ); ?></span>
					<?php if ( $note ) : ?>
						<span class="ni-note"><?php echo esc_html( $note ); ?></span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</div>
	</aside>
	<?php
}
add_action( 'woocommerce_after_checkout_form', 'noyan_render_installment_card', 20 );
