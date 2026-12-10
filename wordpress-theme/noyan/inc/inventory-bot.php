<?php
/**
 * Inventory bot: record in-store sales from Bale/Telegram and sync WooCommerce stock.
 *
 * The shop owner creates a bot, pastes its token in Products → ربات موجودی,
 * adds the staff chat IDs, and then staff can tap a product and confirm a sale.
 * Stock is decreased immediately, so the website and the physical shop match.
 *
 * @package Noyan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read a bot option.
 *
 * @param string $key     Option key without the noyan_bot_ prefix.
 * @param mixed  $default Default value.
 * @return mixed
 */
function noyan_bot_get( $key, $default = '' ) {
	return get_option( 'noyan_bot_' . $key, $default );
}

/**
 * Bot webhook secret used in the REST URL.
 *
 * @return string
 */
function noyan_bot_secret() {
	$secret = (string) noyan_bot_get( 'secret', '' );

	if ( ! $secret ) {
		$secret = wp_generate_password( 40, false, false );
		update_option( 'noyan_bot_secret', $secret, false );
	}

	return $secret;
}

/**
 * Public webhook URL for the bot platform.
 *
 * @return string
 */
function noyan_bot_webhook_url() {
	return rest_url( 'noyan/v1/bot/' . noyan_bot_secret() );
}

/**
 * API base URL for the selected platform.
 *
 * @return string
 */
function noyan_bot_api_base() {
	$token = trim( (string) noyan_bot_get( 'token', '' ) );

	if ( ! $token ) {
		return '';
	}

	if ( 'telegram' === noyan_bot_get( 'platform', 'bale' ) ) {
		return 'https://api.telegram.org/bot' . $token;
	}

	return 'https://tapi.bale.ai/bot' . $token;
}

/**
 * Call a bot API method.
 *
 * @param string $method  Method name, e.g. sendMessage.
 * @param array  $payload JSON payload.
 * @return array|WP_Error
 */
function noyan_bot_api( $method, $payload = array() ) {
	$base = noyan_bot_api_base();

	if ( ! $base ) {
		return new WP_Error( 'noyan_bot_no_token', 'توکن ربات ثبت نشده است.' );
	}

	$host = wp_parse_url( $base, PHP_URL_HOST );

	$response = wp_remote_post(
		$base . '/' . $method,
		array(
			'timeout'         => 30,
			'connect_timeout' => 15,
			'httpversion'     => '1.1',
			'headers'         => array( 'Content-Type' => 'application/json' ),
			'body'            => wp_json_encode( $payload ),
			'user-agent'      => 'NoyanBot/1.0; ' . home_url( '/' ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error(
			'noyan_bot_http',
			$response->get_error_message() . ' — ' . $host,
			array( 'host' => $host )
		);
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( ! is_array( $body ) || empty( $body['ok'] ) ) {
		$message = isset( $body['description'] ) ? $body['description'] : 'پاسخ نامعتبر از سرویس ربات.';

		return new WP_Error( 'noyan_bot_api', $message . ' — ' . $host, array( 'status' => wp_remote_retrieve_response_code( $response ) ) );
	}

	return $body;
}

/**
 * Force IPv4 for bot API calls.
 *
 * Some Iranian servers advertise IPv6 without a working route, which makes
 * cURL time out before it falls back to IPv4.
 *
 * @param resource|object $handle cURL handle.
 * @param array           $args   Request args.
 * @param string          $url    Request URL.
 */
function noyan_bot_http_api_curl( $handle, $args, $url ) {
	if ( false === strpos( $url, 'bale.ai' ) && false === strpos( $url, 'telegram.org' ) ) {
		return;
	}

	if ( defined( 'CURL_IPRESOLVE_V4' ) ) {
		curl_setopt( $handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4 );
	}

	curl_setopt( $handle, CURLOPT_CONNECTTIMEOUT, 15 );

	// Some Iranian hosts negotiate HTTP/2 badly with the Bale gateway and hang
	// until the request times out; plain HTTP/1.1 is always supported.
	if ( defined( 'CURL_HTTP_VERSION_1_1' ) ) {
		curl_setopt( $handle, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1 );
	}
}
add_action( 'http_api_curl', 'noyan_bot_http_api_curl', 10, 3 );

/**
 * Register the webhook with Bale/Telegram.
 *
 * @return true|WP_Error
 */
function noyan_bot_set_webhook() {
	$result = noyan_bot_api(
		'setWebhook',
		array(
			'url' => noyan_bot_webhook_url(),
		)
	);

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	update_option( 'noyan_bot_webhook_set', current_time( 'mysql' ), false );

	return true;
}

/**
 * Remove the webhook.
 *
 * @return true|WP_Error
 */
function noyan_bot_delete_webhook() {
	$result = noyan_bot_api( 'deleteWebhook' );

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	delete_option( 'noyan_bot_webhook_set' );

	return true;
}

/**
 * Chat IDs allowed to use the bot.
 *
 * @return string[]
 */
function noyan_bot_chats() {
	$raw   = (string) noyan_bot_get( 'chats', '' );
	$parts = array_filter( array_map( 'trim', preg_split( '/[\s,،]+/u', $raw ) ) );

	return array_values( array_unique( $parts ) );
}

/**
 * Whether a chat may change stock.
 *
 * @param int|string $chat_id Chat ID.
 * @return bool
 */
function noyan_bot_chat_allowed( $chat_id ) {
	$chats = noyan_bot_chats();

	return in_array( (string) $chat_id, $chats, true );
}

/**
 * Append an entry to the bot log.
 *
 * @param string $text Description.
 */
function noyan_bot_log( $text ) {
	$log = get_option( 'noyan_bot_log', array() );

	if ( ! is_array( $log ) ) {
		$log = array();
	}

	array_unshift(
		$log,
		array(
			'time' => current_time( 'mysql' ),
			'text' => $text,
		)
	);

	update_option( 'noyan_bot_log', array_slice( $log, 0, 50 ), false );
}

/**
 * Admin submenu: bot settings.
 */
function noyan_bot_admin_menu() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	add_submenu_page(
		'edit.php?post_type=product',
		'ربات موجودی نویان',
		'ربات موجودی',
		'manage_woocommerce',
		'noyan-inventory-bot',
		'noyan_bot_admin_page'
	);
}
add_action( 'admin_menu', 'noyan_bot_admin_menu' );

/**
 * Save the bot settings.
 */
function noyan_bot_save_settings() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'noyan' ) );
	}

	check_admin_referer( 'noyan_bot_save' );

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 );
	}

	$enabled  = isset( $_POST['noyan_bot_enabled'] ) ? '1' : '';
	$platform = isset( $_POST['noyan_bot_platform'] ) ? sanitize_key( wp_unslash( $_POST['noyan_bot_platform'] ) ) : 'bale';
	$token    = isset( $_POST['noyan_bot_token'] ) ? sanitize_text_field( wp_unslash( $_POST['noyan_bot_token'] ) ) : '';
	$chats    = isset( $_POST['noyan_bot_chats'] ) ? sanitize_textarea_field( wp_unslash( $_POST['noyan_bot_chats'] ) ) : '';
	$low      = isset( $_POST['noyan_bot_low'] ) ? absint( $_POST['noyan_bot_low'] ) : 2;

	update_option( 'noyan_bot_enabled', $enabled, false );
	update_option( 'noyan_bot_platform', 'telegram' === $platform ? 'telegram' : 'bale', false );
	update_option( 'noyan_bot_token', $token, false );
	update_option( 'noyan_bot_chats', $chats, false );
	update_option( 'noyan_bot_low', $low, false );

	$notice = '';

	if ( $enabled && $token ) {
		$result = noyan_bot_set_webhook();

		if ( is_wp_error( $result ) ) {
			$notice = 'خطا در ثبت وبهوک: ' . $result->get_error_message()
				. "\n" . noyan_bot_network_report();
			noyan_bot_log( 'ثبت وبهوک ناموفق: ' . $result->get_error_message() );
		} else {
			$notice = 'تنظیمات ذخیره شد و وبهوک ربات ثبت شد.';
		}
	} elseif ( $token ) {
		noyan_bot_delete_webhook();
		$notice = 'تنظیمات ذخیره شد. ربات خاموش است و وبهوک حذف شد.';
	} else {
		$notice = 'تنظیمات ذخیره شد. برای فعال‌سازی، توکن ربات را وارد کنید.';
	}

	set_transient( 'noyan_bot_notice', $notice, 60 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=product&page=noyan-inventory-bot' ) );
	exit;
}
add_action( 'admin_post_noyan_bot_save', 'noyan_bot_save_settings' );

/**
 * Build a short network report for the bot API host.
 *
 * Used when an API call fails so the shop owner can tell the host support
 * exactly which step is broken (DNS, TCP port 443, TLS or HTTP).
 *
 * @param string $host Host name. Defaults to the configured API host.
 * @return string Plain-text report, one fact per line.
 */
function noyan_bot_network_report( $host = '' ) {
	if ( ! $host ) {
		$host = (string) wp_parse_url( noyan_bot_api_base(), PHP_URL_HOST );
	}

	if ( ! $host ) {
		$host = ( 'telegram' === noyan_bot_get( 'platform', 'bale' ) ) ? 'api.telegram.org' : 'tapi.bale.ai';
	}

	$lines   = array();
	$lines[] = 'هاست: ' . $host;

	$ips = array();
	if ( function_exists( 'dns_get_record' ) ) {
		$records = @dns_get_record( $host, DNS_A );
		if ( is_array( $records ) ) {
			foreach ( $records as $record ) {
				if ( ! empty( $record['ip'] ) ) {
					$ips[] = $record['ip'];
				}
			}
		}
	}

	if ( ! $ips ) {
		$resolved = @gethostbynamel( $host );
		if ( is_array( $resolved ) ) {
			$ips = $resolved;
		}
	}

	$lines[] = 'DNS: ' . ( $ips ? implode( ', ', array_slice( $ips, 0, 3 ) ) : 'نامشخص' );

	// Connect by name so PHP uses the same resolver as cURL.
	$errno  = 0;
	$errstr = '';
	$start  = microtime( true );
	$socket = @fsockopen( $host, 443, $errno, $errstr, 8 );

	if ( $socket ) {
		$lines[] = 'اتصال TCP پورت ۴۴۳: باز (' . (int) round( ( microtime( true ) - $start ) * 1000 ) . ' میلی‌ثانیه)';
		fclose( $socket );
	} else {
		$lines[] = 'اتصال TCP پورت ۴۴۳: بسته — ' . trim( $errstr . ' ' . ( $errno ? '(' . $errno . ')' : '' ) );
	}

	$errno  = 0;
	$errstr = '';
	$start  = microtime( true );
	$tls    = @stream_socket_client( 'ssl://' . $host . ':443', $errno, $errstr, 10, STREAM_CLIENT_CONNECT );

	if ( $tls ) {
		$lines[] = 'دست‌دادن TLS: موفق (' . (int) round( ( microtime( true ) - $start ) * 1000 ) . ' میلی‌ثانیه)';
		fclose( $tls );
	} else {
		$lines[] = 'دست‌دادن TLS: ناموفق — ' . trim( $errstr . ' ' . ( $errno ? '(' . $errno . ')' : '' ) );
	}

	$curl    = function_exists( 'curl_version' ) ? curl_version() : array();
	$lines[] = 'کتابخانهٔ HTTP: ' . ( $curl ? 'cURL ' . ( isset( $curl['version'] ) ? $curl['version'] : '?' ) : 'Streams (cURL نصب نیست)' );
	$lines[] = 'نسخهٔ وردپرس: ' . get_bloginfo( 'version' ) . ' — PHP ' . PHP_VERSION;

	$lines[] = 'راهنما: اگر «اتصال TCP» بسته بود، دسترسی خروجی سرور به ' . $host . ':443 مسدود است و باید از پشتیبانی هاست باز شود.';
	$lines[] = 'اگر TLS ناموفق بود، ساعت سرور یا بستهٔ گواهی‌های CA را بررسی کنید.';

	return implode( "\n", $lines );
}

/**
 * Test the saved bot token and report the bot username.
 */
function noyan_bot_test_connection() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'noyan' ) );
	}

	check_admin_referer( 'noyan_bot_test' );

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 );
	}

	$start  = microtime( true );
	$result = noyan_bot_api( 'getMe' );
	$took   = (int) round( ( microtime( true ) - $start ) * 1000 );

	if ( is_wp_error( $result ) ) {
		$notice = 'تست اتصال ناموفق ⛔ ' . $result->get_error_message() . ' (پس از ' . $took . ' میلی‌ثانیه)'
			. "\n" . noyan_bot_network_report();
		noyan_bot_log( 'تست اتصال ناموفق: ' . $result->get_error_message() );
	} else {
		$username = isset( $result['result']['username'] ) ? $result['result']['username'] : '—';
		$notice   = 'اتصال موفق ✅ ربات: @' . $username . ' (پاسخ در ' . $took . ' میلی‌ثانیه)';
	}

	set_transient( 'noyan_bot_notice', $notice, 60 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=product&page=noyan-inventory-bot' ) );
	exit;
}
add_action( 'admin_post_noyan_bot_test', 'noyan_bot_test_connection' );

/**
 * Show the network report without calling the bot API.
 */
function noyan_bot_run_diagnostics() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'noyan' ) );
	}

	check_admin_referer( 'noyan_bot_diag' );

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 );
	}

	set_transient( 'noyan_bot_notice', "گزارش شبکه:\n" . noyan_bot_network_report(), 60 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=product&page=noyan-inventory-bot' ) );
	exit;
}
add_action( 'admin_post_noyan_bot_diag', 'noyan_bot_run_diagnostics' );

/**
 * Render the bot settings screen.
 */
function noyan_bot_admin_page() {
	$enabled  = (bool) noyan_bot_get( 'enabled', '' );
	$platform = noyan_bot_get( 'platform', 'bale' );
	$token    = noyan_bot_get( 'token', '' );
	$chats    = noyan_bot_get( 'chats', '' );
	$low      = (int) noyan_bot_get( 'low', 2 );
	$notice   = get_transient( 'noyan_bot_notice' );
	$log      = get_option( 'noyan_bot_log', array() );
	$is_wc    = class_exists( 'WooCommerce' );

	delete_transient( 'noyan_bot_notice' );
	?>
	<div class="wrap">
		<h1>ربات موجودی نویان</h1>

		<?php if ( $notice ) : ?>
			<?php $is_error = ( false !== mb_strpos( $notice, 'ناموفق' ) || false !== mb_strpos( $notice, 'خطا' ) ); ?>
			<div class="notice <?php echo $is_error ? 'notice-error' : 'notice-success'; ?> is-dismissible">
				<p style="white-space:pre-line;line-height:1.9"><?php echo esc_html( $notice ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( ! $is_wc ) : ?>
			<div class="notice notice-error"><p>برای استفاده از ربات، ووکامرس باید فعال باشد.</p></div>
		<?php endif; ?>

		<div class="card" style="max-width:820px;padding:6px 20px 16px">
			<h2>راه‌اندازی در ۳ قدم</h2>
			<ol style="line-height:2">
				<li>در <b>بله</b> به <code>@botfather</code> یا در <b>تلگرام</b> به <code>@BotFather</code> پیام بدهید و یک ربات بسازید؛ توکن را کپی کنید.</li>
				<li>توکن را پایین وارد کنید، ذخیره کنید و مطمئن شوید «وبهوک ثبت شد» را می‌بینید.</li>
				<li>از گوشی مغازه به ربات <code>/start</code> بدهید؛ ربات شناسهٔ چت شما را نشان می‌دهد. آن را در «چت‌های مجاز» بگذارید و ذخیره کنید.</li>
			</ol>
			<p class="description" style="line-height:1.9">
				اگر هنگام ذخیره پیام «Connection timed out» یا «cURL error 28» دیدید، سرور سایت نمی‌تواند به سرویس بله وصل شود.
				دکمهٔ «تشخیص شبکهٔ سرور» را بزنید؛ اگر DNS یا پورت ۴۴۳ بسته بود، همین گزارش را برای پشتیبانی هاست بفرستید و
				بخواهید دسترسی خروجی به <code>tapi.bale.ai</code> روی پورت ۴۴۳ باز شود. تا وقتی این دسترسی برقرار نشود،
				وبهوک ثبت نمی‌شود ولی بقیهٔ تنظیمات ذخیره می‌مانند.
			</p>
			<p>
				آدرس وبهوک:
				<code style="direction:ltr;display:inline-block"><?php echo esc_html( noyan_bot_webhook_url() ); ?></code>
			</p>
			<?php $webhook_set = get_option( 'noyan_bot_webhook_set', '' ); ?>
			<p class="description">
				<?php if ( $webhook_set ) : ?>
					آخرین ثبت موفق وبهوک: <b><?php echo esc_html( $webhook_set ); ?></b>
				<?php else : ?>
					وبهوک هنوز ثبت نشده است؛ بعد از واردکردن توکن، دکمهٔ «ذخیره و ثبت وبهوک» را بزنید.
				<?php endif; ?>
			</p>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:820px;margin-top:16px">
			<input type="hidden" name="action" value="noyan_bot_save" />
			<?php wp_nonce_field( 'noyan_bot_save' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">وضعیت</th>
					<td>
						<label>
							<input type="checkbox" name="noyan_bot_enabled" value="1" <?php checked( $enabled ); ?> />
							ربات فعال باشد
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="noyan_bot_platform">پیام‌رسان</label></th>
					<td>
						<select name="noyan_bot_platform" id="noyan_bot_platform">
							<option value="bale" <?php selected( $platform, 'bale' ); ?>>بله (پیشنهادی)</option>
							<option value="telegram" <?php selected( $platform, 'telegram' ); ?>>تلگرام</option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="noyan_bot_token">توکن ربات</label></th>
					<td>
						<input type="password" class="regular-text" dir="ltr" id="noyan_bot_token" name="noyan_bot_token" value="<?php echo esc_attr( $token ); ?>" autocomplete="off" />
						<p class="description">توکن فقط در همین صفحه ذخیره می‌شود و به کسی نمایش داده نمی‌شود.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="noyan_bot_chats">چت‌های مجاز</label></th>
					<td>
						<textarea class="regular-text" rows="3" dir="ltr" id="noyan_bot_chats" name="noyan_bot_chats" placeholder="123456789, 987654321"><?php echo esc_textarea( $chats ); ?></textarea>
						<p class="description">شناسهٔ عددی چت کارمندها؛ با ویرگول یا خط جدید جدا کنید. اگر خالی باشد فقط شناسهٔ چت را نشان می‌دهد و اجازهٔ تغییر موجودی نمی‌دهد.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="noyan_bot_low">آستانهٔ موجودی کم</label></th>
					<td>
						<input type="number" min="0" step="1" id="noyan_bot_low" name="noyan_bot_low" value="<?php echo esc_attr( $low ); ?>" />
						<p class="description">محصولاتی که موجودی‌شان کمتر یا مساوی این عدد است در «موجودی کم» نمایش داده می‌شوند.</p>
					</td>
				</tr>
			</table>

			<?php submit_button( 'ذخیره و ثبت وبهوک' ); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:820px;margin-top:-6px">
			<input type="hidden" name="action" value="noyan_bot_test" />
			<?php wp_nonce_field( 'noyan_bot_test' ); ?>
			<?php submit_button( 'تست اتصال ربات', 'secondary', 'submit', false ); ?>
			<span class="description" style="margin-inline-start:8px">اول توکن را ذخیره کنید، بعد تست بگیرید. ممکن است تا ۳۰ ثانیه طول بکشد.</span>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:820px;margin:8px 0 0">
			<input type="hidden" name="action" value="noyan_bot_diag" />
			<?php wp_nonce_field( 'noyan_bot_diag' ); ?>
			<?php submit_button( 'تشخیص شبکهٔ سرور', 'secondary', 'submit', false ); ?>
			<span class="description" style="margin-inline-start:8px">بدون نیاز به توکن؛ DNS، پورت ۴۴۳ و TLS را بررسی می‌کند.</span>
		</form>

		<h2 style="margin-top:26px">آخرین عملیات</h2>
		<table class="widefat striped" style="max-width:820px">
			<thead>
				<tr><th style="width:150px">زمان</th><th>شرح</th></tr>
			</thead>
			<tbody>
				<?php if ( $log ) : ?>
					<?php foreach ( $log as $entry ) : ?>
						<tr>
							<td><?php echo esc_html( $entry['time'] ); ?></td>
							<td><?php echo esc_html( $entry['text'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr><td colspan="2">هنوز عملیاتی ثبت نشده است.</td></tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Register the REST webhook.
 */
function noyan_bot_register_rest() {
	register_rest_route(
		'noyan/v1',
		'/bot/(?P<secret>[A-Za-z0-9]+)',
		array(
			'methods'             => 'POST',
			'callback'            => 'noyan_bot_handle_update',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'noyan_bot_register_rest' );

/**
 * Handle an incoming bot update.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function noyan_bot_handle_update( $request ) {
	if ( ! hash_equals( noyan_bot_secret(), (string) $request['secret'] ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 403 );
	}

	if ( ! noyan_bot_get( 'enabled', '' ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'disabled' => true ), 200 );
	}

	if ( ! function_exists( 'wc_get_product' ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'woocommerce' => false ), 200 );
	}

	$update = $request->get_json_params();

	if ( ! is_array( $update ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	if ( ! empty( $update['callback_query'] ) ) {
		noyan_bot_handle_callback( $update['callback_query'] );
	} elseif ( ! empty( $update['message'] ) ) {
		noyan_bot_handle_message( $update['message'] );
	}

	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

/**
 * Send a message.
 *
 * @param int|string $chat_id  Chat ID.
 * @param string     $text     HTML text.
 * @param array      $keyboard Inline keyboard rows.
 * @param int        $message_id Edit this message instead of sending a new one.
 */
function noyan_bot_send( $chat_id, $text, $keyboard = array(), $message_id = 0 ) {
	$payload = array(
		'chat_id'    => $chat_id,
		'text'       => $text,
		'parse_mode' => 'HTML',
	);

	if ( $message_id ) {
		// Always send the keyboard when editing, so an empty array removes the buttons.
		$payload['message_id']   = $message_id;
		$payload['reply_markup'] = array( 'inline_keyboard' => $keyboard );
		$result                  = noyan_bot_api( 'editMessageText', $payload );
	} else {
		if ( $keyboard ) {
			$payload['reply_markup'] = array( 'inline_keyboard' => $keyboard );
		}

		$result = noyan_bot_api( 'sendMessage', $payload );
	}

	// Editing a message that did not change throws an error; that is harmless.
	return $result;
}

/**
 * Answer a callback query (stops the loading spinner).
 *
 * @param string $id   Callback ID.
 * @param string $text Optional toast text.
 */
function noyan_bot_answer( $id, $text = '' ) {
	$payload = array( 'callback_query_id' => $id );

	if ( $text ) {
		$payload['text'] = $text;
	}

	noyan_bot_api( 'answerCallbackQuery', $payload );
}

/**
 * Handle a plain message.
 *
 * @param array $message Message.
 */
function noyan_bot_handle_message( $message ) {
	$chat_id = isset( $message['chat']['id'] ) ? $message['chat']['id'] : 0;
	$text    = isset( $message['text'] ) ? trim( (string) $message['text'] ) : '';

	if ( ! $chat_id ) {
		return;
	}

	if ( ! noyan_bot_chat_allowed( $chat_id ) ) {
		$reply = "این ربات خصوصی است و چت شما هنوز مجاز نشده.\nشناسهٔ چت شما:\n<b>" . esc_html( (string) $chat_id ) . "</b>\n\nاین عدد را در پنل وردپرس → محصولات → ربات موجودی → «چت‌های مجاز» اضافه کنید.";

		if ( '/start' !== $text && 'start' !== $text ) {
			$reply .= "\n\nاگر مدیر فروشگاه هستید، همین شناسه را کپی کنید.";
		}

		noyan_bot_send( $chat_id, $reply );
		return;
	}

	if ( '' === $text || 'start' === $text || '/start' === $text || '/menu' === $text ) {
		noyan_bot_send( $chat_id, noyan_bot_main_menu_text(), noyan_bot_main_menu() );
		return;
	}

	if ( 0 === strpos( $text, '/sold' ) ) {
		noyan_bot_command_stock( $chat_id, $text, 'decrease' );
		return;
	}

	if ( 0 === strpos( $text, '/add' ) ) {
		noyan_bot_command_stock( $chat_id, $text, 'increase' );
		return;
	}

	if ( 0 === strpos( $text, '/stock' ) ) {
		noyan_bot_command_show_stock( $chat_id, $text );
		return;
	}

	if ( 0 === strpos( $text, '/find' ) ) {
		noyan_bot_command_find( $chat_id, $text );
		return;
	}

	if ( '/low' === $text ) {
		noyan_bot_send( $chat_id, noyan_bot_low_stock_text(), noyan_bot_low_stock_keyboard() );
		return;
	}

	if ( '/id' === $text ) {
		noyan_bot_send( $chat_id, 'شناسهٔ چت شما: <b>' . esc_html( (string) $chat_id ) . '</b>' );
		return;
	}

	if ( '/help' === $text ) {
		noyan_bot_send( $chat_id, noyan_bot_help_text(), noyan_bot_main_menu() );
		return;
	}

	noyan_bot_send( $chat_id, "متوجه نشدم. برای دیدن راهنما /help را بزنید.", noyan_bot_main_menu() );
}

/**
 * Handle an inline button press.
 *
 * @param array $callback Callback query.
 */
function noyan_bot_handle_callback( $callback ) {
	$id      = isset( $callback['id'] ) ? $callback['id'] : '';
	$data    = isset( $callback['data'] ) ? (string) $callback['data'] : '';
	$message = isset( $callback['message'] ) ? $callback['message'] : array();
	$chat_id = isset( $message['chat']['id'] ) ? $message['chat']['id'] : 0;
	$msg_id  = isset( $message['message_id'] ) ? (int) $message['message_id'] : 0;

	if ( ! $chat_id || ! noyan_bot_chat_allowed( $chat_id ) ) {
		noyan_bot_answer( $id, 'این چت مجاز نیست.' );
		return;
	}

	if ( 'menu' === $data ) {
		noyan_bot_answer( $id );
		noyan_bot_send( $chat_id, noyan_bot_main_menu_text(), noyan_bot_main_menu(), $msg_id );
		return;
	}

	if ( 'low' === $data ) {
		noyan_bot_answer( $id );
		noyan_bot_send( $chat_id, noyan_bot_low_stock_text(), noyan_bot_low_stock_keyboard(), $msg_id );
		return;
	}

	if ( 'help' === $data ) {
		noyan_bot_answer( $id );
		noyan_bot_send( $chat_id, noyan_bot_help_text(), noyan_bot_main_menu(), $msg_id );
		return;
	}

	if ( 'findhelp' === $data ) {
		noyan_bot_answer( $id );
		noyan_bot_send(
			$chat_id,
			"🔎 برای جست‌وجو این را بنویسید:\n<code>/find هودی</code>\n\nیا از «🛒 فروش سریع» محصول را از فهرست انتخاب کنید.",
			noyan_bot_main_menu(),
			$msg_id
		);
		return;
	}

	if ( 0 === strpos( $data, 'sale:' ) ) {
		$page = max( 1, (int) substr( $data, 5 ) );
		noyan_bot_answer( $id );
		noyan_bot_send( $chat_id, noyan_bot_products_text( $page ), noyan_bot_products_keyboard( $page ), $msg_id );
		return;
	}

	if ( 0 === strpos( $data, 'p:' ) ) {
		$product_id = absint( substr( $data, 2 ) );
		$product    = wc_get_product( $product_id );

		if ( ! $product ) {
			noyan_bot_answer( $id, 'محصول پیدا نشد.' );
			return;
		}

		if ( $product->is_type( 'variable' ) ) {
			$rows = noyan_bot_variation_keyboard( $product );

			if ( ! $rows ) {
				noyan_bot_answer( $id, 'این محصول تنوع فعالی ندارد.' );
				return;
			}

			noyan_bot_answer( $id );
			noyan_bot_send(
				$chat_id,
				'<b>' . esc_html( $product->get_name() ) . "</b>\nسایز/رنگ مورد فروش را انتخاب کنید:",
				$rows,
				$msg_id
			);
			return;
		}

		noyan_bot_answer( $id );
		noyan_bot_send( $chat_id, noyan_bot_confirm_text( $product ), noyan_bot_confirm_keyboard( $product ), $msg_id );
		return;
	}

	if ( 0 === strpos( $data, 'v:' ) ) {
		$variation_id = absint( substr( $data, 2 ) );
		$variation    = wc_get_product( $variation_id );

		if ( ! $variation ) {
			noyan_bot_answer( $id, 'تنوع پیدا نشد.' );
			return;
		}

		noyan_bot_answer( $id );
		noyan_bot_send( $chat_id, noyan_bot_confirm_text( $variation ), noyan_bot_confirm_keyboard( $variation ), $msg_id );
		return;
	}

	if ( 0 === strpos( $data, 'c:' ) ) {
		$product_id = absint( substr( $data, 2 ) );
		$product    = wc_get_product( $product_id );

		if ( ! $product ) {
			noyan_bot_answer( $id, 'محصول پیدا نشد.' );
			return;
		}

		$result = noyan_bot_adjust_stock( $product, 1, 'decrease' );

		if ( $result[0] ) {
			noyan_bot_answer( $id, 'ثبت شد.' );
			noyan_bot_send( $chat_id, '✅ ' . $result[1], array(), $msg_id );
		} else {
			noyan_bot_answer( $id, $result[1] );
			noyan_bot_send( $chat_id, '⛔ ' . $result[1], array(), $msg_id );
		}
		return;
	}

	if ( 'x' === $data ) {
		noyan_bot_answer( $id, 'لغو شد.' );
		noyan_bot_send( $chat_id, 'لغو شد. موجودی تغییری نکرد.', array(), $msg_id );
		return;
	}

	noyan_bot_answer( $id, 'این دکمه قدیمی است.' );
}

/**
 * Text of the main menu.
 *
 * @return string
 */
function noyan_bot_main_menu_text() {
	return "📦 <b>مدیریت موجودی نویان</b>\n\nیک گزینه را انتخاب کنید. هر فروش حضوری را همان لحظه از موجودی سایت کم کنید.";
}

/**
 * Main menu inline keyboard.
 *
 * @return array
 */
function noyan_bot_main_menu() {
	return array(
		array(
			array( 'text' => '🛒 فروش سریع', 'callback_data' => 'sale:1' ),
			array( 'text' => '🔎 جست‌وجو', 'callback_data' => 'findhelp' ),
		),
		array(
			array( 'text' => '⚠️ موجودی کم', 'callback_data' => 'low' ),
			array( 'text' => 'ℹ️ راهنما', 'callback_data' => 'help' ),
		),
	);
}

/**
 * Help text.
 *
 * @return string
 */
function noyan_bot_help_text() {
	return "📖 <b>راهنمای ربات</b>\n\n"
		. "• 🛒 <b>فروش سریع</b>: محصول را انتخاب کنید و «ثبت فروش» را بزنید.\n"
		. "• جست‌وجو: <code>/find نام محصول</code>\n"
		. "• کم کردن موجودی با کد کالا: <code>/sold SKU تعداد</code>\n"
		. "• برگشت کالا: <code>/add SKU تعداد</code>\n"
		. "• دیدن موجودی: <code>/stock SKU</code>\n"
		. "• موجودی کم: /low\n"
		. "• شناسهٔ چت: /id\n\n"
		. "برای محصولات متغیر، اول سایز/رنگ را انتخاب می‌کنید؛ بعد ثبت فروش.";
}

/**
 * Human-readable stock for a product.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function noyan_bot_stock_label( $product ) {
	if ( ! $product->managing_stock() ) {
		return $product->is_in_stock() ? 'موجود' : 'ناموجود';
	}

	$stock = $product->get_stock_quantity();

	return null === $stock ? '؟' : number_format_i18n( (int) $stock );
}

/**
 * Shorten a label for an inline button.
 *
 * @param string $text Text.
 * @param int    $len  Max characters.
 * @return string
 */
function noyan_bot_clip( $text, $len = 26 ) {
	$text = trim( wp_strip_all_tags( $text ) );

	if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $len ) {
		return mb_substr( $text, 0, $len - 1 ) . '…';
	}

	if ( ! function_exists( 'mb_strlen' ) && strlen( $text ) > $len ) {
		return substr( $text, 0, $len - 4 ) . '…';
	}

	return $text;
}

/**
 * Text for the "sale" product list.
 *
 * @param int $page Page number.
 * @return string
 */
function noyan_bot_products_text( $page ) {
	return "🛒 محصول مورد فروش را انتخاب کنید (صفحهٔ <b>" . esc_html( number_format_i18n( $page ) ) . "</b>):\n" . 'برای پیدا کردن سریع‌تر: <code>/find نام</code>';
}

/**
 * Inline keyboard with products.
 *
 * @param int $page Page.
 * @return array
 */
function noyan_bot_products_keyboard( $page = 1 ) {
	$page     = max( 1, (int) $page );
	$per_page = 7;

	$query = wc_get_products(
		array(
			'status'   => 'publish',
			'limit'    => $per_page,
			'page'     => $page,
			'paginate' => true,
			'orderby'  => 'date',
			'order'    => 'DESC',
		)
	);

	$rows     = array();
	$products = isset( $query->products ) ? $query->products : array();

	foreach ( $products as $product ) {
		$rows[] = array(
			array(
				'text'          => $product->get_name() . ' — ' . noyan_bot_stock_label( $product ),
				'callback_data' => 'p:' . $product->get_id(),
			),
		);
	}

	if ( ! $products ) {
		$rows[] = array(
			array( 'text' => 'محصولی پیدا نشد', 'callback_data' => 'menu' ),
		);
	}

	$nav = array();

	if ( $page > 1 ) {
		$nav[] = array( 'text' => '⬅️ صفحهٔ قبل', 'callback_data' => 'sale:' . ( $page - 1 ) );
	}

	if ( isset( $query->max_num_pages ) && $page < (int) $query->max_num_pages ) {
		$nav[] = array( 'text' => 'صفحهٔ بعد ➡️', 'callback_data' => 'sale:' . ( $page + 1 ) );
	}

	if ( $nav ) {
		$rows[] = $nav;
	}

	$rows[] = array(
		array( 'text' => '🏠 منوی اصلی', 'callback_data' => 'menu' ),
	);

	return $rows;
}

/**
 * Inline keyboard with the variations of a variable product.
 *
 * @param WC_Product $product Variable product.
 * @return array
 */
function noyan_bot_variation_keyboard( $product ) {
	$rows       = array();
	$variations = $product->get_children();

	foreach ( $variations as $variation_id ) {
		$variation = wc_get_product( $variation_id );

		if ( ! $variation || ! $variation->exists() ) {
			continue;
		}

		$label = wc_get_formatted_variation( $variation, true, false, false );

		if ( ! $label ) {
			$label = 'تنوع #' . $variation->get_id();
		}

		$rows[] = array(
			array(
				'text'          => $label . ' — ' . noyan_bot_stock_label( $variation ),
				'callback_data' => 'v:' . $variation->get_id(),
			),
		);

		if ( count( $rows ) >= 30 ) {
			break;
		}
	}

	$rows[] = array(
		array( 'text' => '🏠 منوی اصلی', 'callback_data' => 'menu' ),
	);

	return $rows;
}

/**
 * Confirmation text before decreasing stock.
 *
 * @param WC_Product $product Product or variation.
 * @return string
 */
function noyan_bot_confirm_text( $product ) {
	$name = $product->get_name();

	if ( $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );
		$label  = wc_get_formatted_variation( $product, true, false, false );

		if ( $parent ) {
			$name = $parent->get_name() . ( $label ? ' — ' . $label : '' );
		}
	}

	return "ثبت فروش <b>۱ عدد</b> از:\n<b>" . esc_html( $name ) . "</b>\n\nموجودی فعلی: <b>" . esc_html( noyan_bot_stock_label( $product ) ) . "</b>\n\nموجودی سایت کم شود؟";
}

/**
 * Confirmation keyboard.
 *
 * @param WC_Product $product Product.
 * @return array
 */
function noyan_bot_confirm_keyboard( $product ) {
	return array(
		array(
			array( 'text' => '✅ ثبت فروش', 'callback_data' => 'c:' . $product->get_id() ),
			array( 'text' => '↩️ لغو', 'callback_data' => 'x' ),
		),
	);
}

/**
 * Text listing low-stock products.
 *
 * @return string
 */
function noyan_bot_low_stock_text() {
	$threshold = (int) noyan_bot_get( 'low', 2 );
	$lines     = array();
	$products  = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => -1,
		)
	);

	foreach ( $products as $product ) {
		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $variation_id ) {
				$variation = wc_get_product( $variation_id );

				if ( ! $variation || ! $variation->exists() || ! $variation->managing_stock() ) {
					continue;
				}

				$stock = $variation->get_stock_quantity();

				if ( null !== $stock && (int) $stock <= $threshold ) {
					$label   = wc_get_formatted_variation( $variation, true, false, false );
					$lines[] = '• ' . esc_html( $product->get_name() . ( $label ? ' — ' . $label : '' ) ) . ' — <b>' . esc_html( noyan_bot_stock_label( $variation ) ) . '</b>';
				}
			}

			continue;
		}

		if ( $product->managing_stock() && null !== $product->get_stock_quantity() && (int) $product->get_stock_quantity() <= $threshold ) {
			$lines[] = '• ' . esc_html( $product->get_name() ) . ' — <b>' . esc_html( noyan_bot_stock_label( $product ) ) . '</b>';
		}
	}

	if ( ! $lines ) {
		return '✨ هیچ محصولی با موجودی کمتر یا مساوی <b>' . esc_html( number_format_i18n( $threshold ) ) . '</b> نیست.';
	}

	return '⚠️ <b>موجودی کم (≤ ' . esc_html( number_format_i18n( $threshold ) ) . ')</b>' . "\n\n" . implode( "\n", array_slice( $lines, 0, 40 ) );
}

/**
 * Keyboard for the low-stock message.
 *
 * @return array
 */
function noyan_bot_low_stock_keyboard() {
	return array(
		array(
			array( 'text' => '🛒 فروش سریع', 'callback_data' => 'sale:1' ),
			array( 'text' => '🏠 منوی اصلی', 'callback_data' => 'menu' ),
		),
	);
}

/**
 * Resolve a product by SKU or ID.
 *
 * @param string $ref SKU or numeric ID.
 * @return WC_Product|null
 */
function noyan_bot_resolve_product( $ref ) {
	$ref = trim( $ref );

	if ( '' === $ref ) {
		return null;
	}

	$id = wc_get_product_id_by_sku( $ref );

	if ( $id ) {
		$product = wc_get_product( $id );

		if ( $product ) {
			return $product;
		}
	}

	if ( ctype_digit( $ref ) ) {
		$product = wc_get_product( (int) $ref );

		if ( $product ) {
			return $product;
		}
	}

	return null;
}

/**
 * Adjust stock and log the operation.
 *
 * @param WC_Product $product Product or variation.
 * @param int        $qty     Quantity.
 * @param string     $mode    decrease|increase.
 * @return array{0:bool,1:string}
 */
function noyan_bot_adjust_stock( $product, $qty = 1, $mode = 'decrease' ) {
	$qty = max( 1, (int) $qty );

	if ( ! $product || ! $product->exists() ) {
		return array( false, 'محصول پیدا نشد.' );
	}

	if ( ! $product->managing_stock() ) {
		return array( false, 'برای این محصول موجودی عددی فعال نیست؛ از ویرایش محصول، «مدیریت موجودی» را روشن کنید.' );
	}

	$stock = $product->get_stock_quantity();

	if ( null === $stock ) {
		return array( false, 'موجودی این محصول خالی است.' );
	}

	if ( 'decrease' === $mode && $stock < $qty && ! $product->backorders_allowed() ) {
		return array( false, 'موجودی کافی نیست (فعلی: ' . number_format_i18n( $stock ) . ').' );
	}

	$before = (int) $stock;

	$updated = wc_update_product_stock( $product, $qty, $mode );

	if ( false === $updated ) {
		return array( false, 'به‌روزرسانی موجودی انجام نشد.' );
	}

	$fresh = wc_get_product( $product->get_id() );

	if ( ! $fresh ) {
		return array( false, 'به‌روزرسانی موجودی انجام نشد.' );
	}

	if ( $fresh->is_type( 'variation' ) && class_exists( 'WC_Product_Variable' ) ) {
		// Keep the parent variable product's price and stock status in sync.
		WC_Product_Variable::sync( $fresh->get_parent_id() );
	}

	$after     = (int) $fresh->get_stock_quantity();
	$action    = 'decrease' === $mode ? 'کاهش' : 'افزایش';
	$name      = $fresh->get_name();

	if ( $fresh->is_type( 'variation' ) ) {
		$parent = wc_get_product( $fresh->get_parent_id() );
		$label  = wc_get_formatted_variation( $fresh, true, false, false );

		if ( $parent ) {
			$name = $parent->get_name() . ( $label ? ' — ' . $label : '' );
		}
	}

	noyan_bot_log(
		$action . ' ' . number_format_i18n( $qty ) . ' — ' . $name . ' — موجودی ' . number_format_i18n( $before ) . ' → ' . number_format_i18n( $after )
	);

	$verb = 'decrease' === $mode ? 'ثبت شد ✅' : 'برگشت ثبت شد ✅';

	return array( true, $verb . "\n<b>" . esc_html( $name ) . "</b>\nموجودی جدید: <b>" . esc_html( noyan_bot_stock_label( $fresh ) ) . '</b>' );
}

/**
 * Parse "/sold SKU 2" and adjust stock.
 *
 * @param int|string $chat_id Chat.
 * @param string     $text    Command text.
 * @param string     $mode    decrease|increase.
 */
function noyan_bot_command_stock( $chat_id, $text, $mode ) {
	$parts = preg_split( '/\s+/u', trim( $text ) );
	$ref   = isset( $parts[1] ) ? $parts[1] : '';
	$qty   = isset( $parts[2] ) ? absint( $parts[2] ) : 1;
	$qty   = $qty ? $qty : 1;

	if ( ! $ref ) {
		noyan_bot_send( $chat_id, "دستور ناقص است.\nمثال: <code>/sold SKU-123 1</code>\nیا از دکمه‌های منو استفاده کنید.", noyan_bot_main_menu() );
		return;
	}

	$product = noyan_bot_resolve_product( $ref );

	if ( ! $product ) {
		noyan_bot_send( $chat_id, 'محصولی با این کد (SKU) یا شناسه پیدا نشد: <code>' . esc_html( $ref ) . '</code>' );
		return;
	}

	$result = noyan_bot_adjust_stock( $product, $qty, $mode );

	$icon = $result[0] ? '✅ ' : '⛔ ';
	noyan_bot_send( $chat_id, $icon . $result[1], noyan_bot_main_menu() );
}

/**
 * "/stock SKU" — show stock.
 *
 * @param int|string $chat_id Chat.
 * @param string     $text    Command text.
 */
function noyan_bot_command_show_stock( $chat_id, $text ) {
	$parts = preg_split( '/\s+/u', trim( $text ) );
	$ref   = isset( $parts[1] ) ? $parts[1] : '';

	if ( ! $ref ) {
		noyan_bot_send( $chat_id, 'مثال: <code>/stock SKU-123</code>' );
		return;
	}

	$product = noyan_bot_resolve_product( $ref );

	if ( ! $product ) {
		noyan_bot_send( $chat_id, 'محصولی با این کد پیدا نشد.' );
		return;
	}

	$name = $product->get_name();

	if ( $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );
		$label  = wc_get_formatted_variation( $product, true, false, false );

		if ( $parent ) {
			$name = $parent->get_name() . ( $label ? ' — ' . $label : '' );
		}
	}

	noyan_bot_send( $chat_id, '<b>' . esc_html( $name ) . "</b>\nموجودی: <b>" . esc_html( noyan_bot_stock_label( $product ) ) . '</b>' );
}

/**
 * "/find text" — search products and show buttons.
 *
 * @param int|string $chat_id Chat.
 * @param string     $text    Command text.
 */
function noyan_bot_command_find( $chat_id, $text ) {
	$term = trim( preg_replace( '/^\/find\s*/u', '', $text ) );

	if ( '' === $term ) {
		noyan_bot_send( $chat_id, 'مثال: <code>/find هودی</code>' );
		return;
	}

	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $term,
			'fields'         => 'ids',
			'posts_per_page' => 10,
		)
	);

	if ( ! $ids ) {
		noyan_bot_send( $chat_id, 'چیزی پیدا نشد. بخشی از نام محصول را بنویسید.' );
		return;
	}

	$rows = array();

	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );

		if ( ! $product ) {
			continue;
		}

		$rows[] = array(
			array(
				'text'          => noyan_bot_clip( $product->get_name(), 30 ) . ' — ' . noyan_bot_stock_label( $product ),
				'callback_data' => 'p:' . $product->get_id(),
			),
		);
	}

	$rows[] = array(
		array( 'text' => '🏠 منوی اصلی', 'callback_data' => 'menu' ),
	);

	noyan_bot_send( $chat_id, 'نتیجهٔ جست‌وجو برای «<b>' . esc_html( $term ) . '</b>»:', $rows );
}
