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

/**
 * Whether the current cart needs a physical shipment.
 *
 * Deliberately does not rely on `WC_Cart::needs_shipping()`, because that
 * returns false while the store has no shipping method configured yet.
 *
 * @return bool
 */
function noyan_checkout_needs_shipping() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}

	foreach ( WC()->cart->get_cart_contents() as $item ) {
		if ( ! empty( $item['data'] ) && $item['data']->needs_shipping() ) {
			return true;
		}
	}

	return false;
}

/**
 * Create a zero-cost Tipax (postage due) shipping method if none exists.
 *
 * Runs after a theme update. It only acts when the store has no shipping
 * method at all, so a manually configured shipping setup is never touched.
 */
function noyan_ensure_tipax_shipping() {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Shipping_Zone' ) ) {
		return;
	}

	if ( wc_get_shipping_method_count( true ) > 0 ) {
		return;
	}

	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'ارسال با تیپاکس (پس‌کرایه)' );
	$zone->add_location( 'IR', 'country' );
	$zone->save();

	$instance_id = $zone->add_shipping_method( 'flat_rate' );

	if ( $instance_id && ! is_wp_error( $instance_id ) ) {
		update_option(
			'woocommerce_flat_rate_' . $instance_id . '_settings',
			array(
				'title'      => 'ارسال با تیپاکس (پس‌کرایه)',
				'tax_status' => 'none',
				'cost'       => '0',
			)
		);
	}

	if ( class_exists( 'WC_Cache_Helper' ) ) {
		WC_Cache_Helper::get_transient_version( 'shipping', true );
	}
}
add_action( 'admin_init', 'noyan_ensure_tipax_shipping' );

/**
 * Shipping-only store: replace every shipping rate with a single Tipax rate.
 *
 * The shop ships with Tipax only and the courier fee is paid on delivery
 * (پس‌کرایه), so the online shipping cost is zero. Turn the `ship_force`
 * customizer option off to let WooCommerce shipping zones charge again.
 *
 * @param array $rates   Calculated shipping rates.
 * @param array $package Shipping package.
 * @return array
 */
function noyan_tipax_shipping_rates( $rates, $package ) {
	// Never touch rates on admin order screens or when the cart is virtual.
	if ( ( is_admin() && ! wp_doing_ajax() ) || ! noyan_checkout_needs_shipping() ) {
		return $rates;
	}

	if ( ! noyan_mod( 'ship_force', true ) ) {
		return $rates;
	}

	$label = noyan_mod( 'ship_rate_label', 'ارسال با تیپاکس (پس‌کرایه)' );

	if ( ! $label ) {
		$label = 'ارسال با تیپاکس (پس‌کرایه)';
	}

	$rate = new WC_Shipping_Rate(
		'noyan_tipax',
		$label,
		0,
		array(),
		'flat_rate'
	);

	return array( 'noyan_tipax' => $rate );
}
add_filter( 'woocommerce_package_rates', 'noyan_tipax_shipping_rates', 99, 2 );

/**
 * Render the shipping card right below the order total.
 *
 * Sits inside the order-review totals table (after the total row) so it is
 * visually attached to «مجموع» and updates with the order review AJAX.
 */
function noyan_render_shipping_note() {
	if ( ! noyan_show( 'shipping_note' ) || ! noyan_checkout_needs_shipping() ) {
		return;
	}

	$title = noyan_mod( 'ship_title', 'نحوهٔ ارسال' );
	$label = noyan_mod( 'ship_method', 'ارسال با تیپاکس' );
	$text  = noyan_mod( 'ship_text', 'سفارش‌ها فقط با تیپاکس به سراسر ایران ارسال می‌شوند.' );
	$note  = noyan_mod( 'ship_cost_note', 'هزینهٔ ارسال پس‌کرایه است؛ کرایهٔ تیپاکس هنگام تحویل به مأمور پرداخت می‌شود.' );
	$eta   = noyan_mod( 'ship_eta', 'تحویل ۲ تا ۴ روز کاری پس از تحویل مرسوله به تیپاکس' );
	?>
	<tr class="noyan-ship-row">
		<td colspan="2">
			<div class="noyan-ship-note">
				<span class="ns-icon" aria-hidden="true">
					<?php echo noyan_icon( 'truck', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>

				<div class="ns-body">
					<div class="ns-head">
						<strong class="ns-title"><?php echo esc_html( $title ); ?></strong>
						<span class="ns-badge"><?php echo esc_html( $label ); ?></span>
					</div>

					<?php if ( $text ) : ?>
						<p class="ns-text"><?php echo esc_html( $text ); ?></p>
					<?php endif; ?>

					<?php if ( $note || $eta ) : ?>
						<ul class="ns-list">
							<?php if ( $note ) : ?>
								<li class="ns-cost"><?php echo esc_html( $note ); ?></li>
							<?php endif; ?>
							<?php if ( $eta ) : ?>
								<li class="ns-eta"><?php echo esc_html( $eta ); ?></li>
							<?php endif; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		</td>
	</tr>
	<?php
}
add_action( 'woocommerce_review_order_after_order_total', 'noyan_render_shipping_note' );

/**
 * Make e-mail and postcode optional on the checkout form.
 *
 * Orders are confirmed by phone / WhatsApp, so the customer may leave the
 * e-mail address and postcode empty and still place the order. WooCommerce
 * keeps validating the format whenever something is typed.
 *
 * @param array $fields Checkout fields.
 * @return array
 */
function noyan_optional_checkout_fields( $fields ) {
	foreach ( array( 'billing_email', 'billing_postcode', 'shipping_postcode' ) as $key ) {
		if ( isset( $fields['billing'][ $key ] ) ) {
			$fields['billing'][ $key ]['required'] = false;
		}

		if ( isset( $fields['shipping'][ $key ] ) ) {
			$fields['shipping'][ $key ]['required'] = false;
		}
	}

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'noyan_optional_checkout_fields', 20 );

/**
 * Do not create a user account when the e-mail field is empty.
 *
 * WooCommerce cannot create an account without an e-mail address, which would
 * block the order; the order is placed as a guest instead.
 *
 * @param array $data Posted checkout data.
 * @return array
 */
function noyan_checkout_guest_without_email( $data ) {
	if ( empty( $data['billing_email'] ) ) {
		$data['createaccount'] = 0;
	}

	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'noyan_checkout_guest_without_email' );

/**
 * Do not force account registration when the e-mail field is empty.
 *
 * @param bool $required Whether registration is required.
 * @return bool
 */
function noyan_checkout_registration_required( $required ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$email = isset( $_POST['billing_email'] ) && is_string( $_POST['billing_email'] ) ? sanitize_email( wp_unslash( $_POST['billing_email'] ) ) : '';

	if ( '' === $email ) {
		return false;
	}

	return $required;
}
add_filter( 'woocommerce_checkout_registration_required', 'noyan_checkout_registration_required' );
