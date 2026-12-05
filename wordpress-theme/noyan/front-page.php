<?php
/**
 * Front page.
 *
 * The built-in sections can be switched on or off in
 * Customizer → تنظیمات نویان → نمایش بخش‌ها.
 * Page content (Elementor / Gutenberg) can replace them or be placed
 * in one of the available slots.
 *
 * @package Noyan
 */

get_header();

$mode          = noyan_mod( 'home_mode', 'sections' );
$show_sections = in_array( $mode, array( 'sections', 'both' ), true );
$show_content  = in_array( $mode, array( 'content', 'both' ), true ) && noyan_show( 'home_content' );
$position      = noyan_mod( 'content_position', 'end' );

$content_html = '';
$is_elementor = false;

if ( $show_content ) {
	while ( have_posts() ) :
		the_post();

		$is_elementor = noyan_is_elementor_page( get_the_ID() );

		// Elementor stores its layout in post meta, so post_content can be empty.
		if ( '' === trim( (string) get_the_content() ) && ! $is_elementor ) {
			continue;
		}

		ob_start();
		the_content();
		$content_html = ob_get_clean();
	endwhile;
}

$render_content = function () use ( $content_html, $is_elementor ) {
	if ( '' === trim( (string) $content_html ) ) {
		return;
	}

	if ( $is_elementor ) {
		echo '<div class="noyan-elementor-content">' . $content_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		echo '<section class="section"><div class="container page-content">' . $content_html . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
};

$slot = function ( $name ) use ( $position, $render_content ) {
	if ( $name === $position ) {
		$render_content();
	}
};

if ( ! $show_sections ) {
	// Elementor / Gutenberg only.
	$render_content();
} else {
	$slot( 'top' );

	if ( noyan_show( 'hero' ) ) {
		get_template_part( 'template-parts/home/hero' );
	}
	$slot( 'after_hero' );

	if ( noyan_show( 'categories' ) ) {
		get_template_part( 'template-parts/home/categories' );
	}

	if ( noyan_show( 'new_products' ) || noyan_show( 'best_products' ) ) {
		get_template_part( 'template-parts/home/products' );
	}
	$slot( 'after_products' );

	if ( noyan_show( 'promo' ) ) {
		get_template_part( 'template-parts/home/promo' );
	}
	$slot( 'after_promo' );

	if ( noyan_show( 'lookbook' ) ) {
		get_template_part( 'template-parts/home/lookbook' );
	}
	$slot( 'after_lookbook' );

	if ( noyan_show( 'reviews' ) ) {
		get_template_part( 'template-parts/home/reviews' );
	}

	if ( noyan_show( 'store' ) ) {
		get_template_part( 'template-parts/home/store' );
	}

	$slot( 'end' );
}

get_footer();
