<?php
/**
 * Contact form handling.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle the contact form submission.
 */
function noyan_handle_contact_form() {
	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/contact/' );

	if ( ! isset( $_POST['noyan_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['noyan_contact_nonce'] ) ), 'noyan_contact' ) ) {
		wp_safe_redirect( add_query_arg( 'sent', 'error', $redirect ) );
		exit;
	}

	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

	if ( ! $name || ! $phone || ! $message ) {
		wp_safe_redirect( add_query_arg( 'sent', 'error', $redirect ) );
		exit;
	}

	$to          = noyan_email();
	$mail_subject = 'پیام جدید از سایت نویان: ' . ( $subject ? $subject : 'تماس' );
	$body        = "نام: {$name}\nشماره تماس: {$phone}\nموضوع: {$subject}\n\nپیام:\n{$message}\n";
	$headers     = array( 'Content-Type: text/plain; charset=UTF-8' );

	wp_mail( $to, $mail_subject, $body, $headers );

	wp_safe_redirect( add_query_arg( 'sent', 'ok', $redirect ) );
	exit;
}
add_action( 'admin_post_noyan_contact', 'noyan_handle_contact_form' );
add_action( 'admin_post_nopriv_noyan_contact', 'noyan_handle_contact_form' );

/**
 * Contact page FAQ items.
 *
 * @return array
 */
function noyan_faq_items() {
	$items = array(
		array(
			'q' => noyan_mod( 'faq1_q', 'ارسال چقدر طول می‌کشد؟' ),
			'a' => noyan_mod( 'faq1_a', 'سفارش‌های سبزوار و خراسان رضوی معمولاً بین ۲۴ تا ۴۸ ساعت کاری به دستت می‌رسد. سایر شهرها با پست پیشتاز یا تیپاکس، بین ۲ تا ۴ روز کاری. بعد از ثبت سفارش، کد رهگیری برایت پیامک می‌شود.' ),
		),
		array(
			'q' => noyan_mod( 'faq2_q', 'هزینهٔ ارسال چقدر است؟' ),
			'a' => noyan_mod( 'faq2_a', 'هزینهٔ ارسال ۸۰٬۰۰۰ تومان است و برای سفارش‌های بالای ۲٬۵۰۰٬۰۰۰ تومان رایگان می‌شود. پرداخت در محل فقط برای سبزوار فعال است.' ),
		),
		array(
			'q' => noyan_mod( 'faq3_q', 'اگر سایز نباشه، تعویض می‌کنید؟' ),
			'a' => noyan_mod( 'faq3_a', 'بله. تا ۷ روز پس از دریافت، اگر برچسب کالا باز نشده باشد، تعویض سایز انجام می‌شود. کافی است در واتساپ پیام بدهی تا مراحل را هماهنگ کنیم.' ),
		),
		array(
			'q' => noyan_mod( 'faq4_q', 'چطور سایز درست را انتخاب کنم؟' ),
			'a' => noyan_mod( 'faq4_a', 'در صفحهٔ هر محصول، راهنمای سایز با اندازه‌های دقیق قرار دارد. اگر بین دو سایز هستی، سایز بزرگ‌تر را انتخاب کن. برای برش اورسایز، همان سایز معمولت هم اغلب جواب می‌دهد. برای اطمینان، قد و دور سینه‌ات را در واتساپ بفرست.' ),
		),
		array(
			'q' => noyan_mod( 'faq5_q', 'روش‌های پرداخت چیست؟' ),
			'a' => noyan_mod( 'faq5_a', 'در حال حاضر سفارش‌ها پس از تأیید تیم پشتیبانی، با لینک پرداخت امن یا پرداخت در محل (سبزوار) نهایی می‌شوند. درگاه پرداخت آنلاین مستقیم به‌زودی اضافه می‌شود.' ),
		),
	);

	return $items;
}
