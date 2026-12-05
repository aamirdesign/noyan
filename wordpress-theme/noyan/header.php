<?php
/**
 * Header.
 *
 * @package Noyan
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="<?php echo esc_attr( noyan_mod( 'color_deep', '#0B3D2E' ) ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main">پرش به محتوا</a>

<?php if ( noyan_show( 'ticker' ) ) : ?>
	<?php noyan_ticker(); ?>
<?php endif; ?>

<header class="site-head">
	<div class="container head-inner">
		<?php noyan_logo(); ?>

		<nav class="nav" aria-label="منوی اصلی">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'nav-menu',
				'fallback_cb'    => 'noyan_primary_fallback',
				'depth'          => 1,
			) );
			?>
		</nav>

		<div class="head-tools">
			<button class="icon-btn head-search-btn" type="button" data-open-search aria-label="جست‌وجو">
				<?php echo noyan_icon( 'search' ); // phpcs:ignore ?>
			</button>

			<button class="head-search" type="button" data-open-search aria-label="جست‌وجو">
				<?php echo noyan_icon( 'search' ); // phpcs:ignore ?>
				<span><?php echo esc_html( noyan_mod( 'search_placeholder', 'نام محصول، دسته‌بندی…' ) ); ?></span>
			</button>

			<button class="icon-btn wish-btn" type="button" data-open-wish aria-label="علاقه‌مندی‌ها">
				<?php echo noyan_icon( 'heart' ); // phpcs:ignore ?>
				<span class="count" data-wish-count hidden>۰</span>
			</button>

			<button class="icon-btn theme-btn" type="button" data-theme-toggle aria-label="حالت شب" aria-pressed="false">
				<?php echo noyan_icon( 'moon' ); // phpcs:ignore ?>
				<?php echo noyan_icon( 'sun', 18 ); // phpcs:ignore ?>
			</button>

			<button class="icon-btn" type="button" data-open-cart aria-label="سبد خرید">
				<?php echo noyan_icon( 'cart', 18 ); // phpcs:ignore ?>
				<?php
				$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
				?>
				<span class="count" data-cart-count <?php echo $count ? '' : 'hidden'; ?>><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
			</button>

			<button class="icon-btn menu-btn" type="button" data-open-menu aria-label="منو">
				<?php echo noyan_icon( 'menu', 21 ); // phpcs:ignore ?>
			</button>
		</div>
	</div>
</header>

<main id="main" class="site-main">
