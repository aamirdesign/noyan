<?php
/**
 * Search results.
 *
 * @package Noyan
 */

get_header();
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow">جست‌وجو</span>
		<h1 class="page-title">نتایج برای «<?php echo esc_html( get_search_query() ); ?>»</h1>
		<p class="lead"><?php echo esc_html( sprintf( '%s نتیجه پیدا شد.', number_format_i18n( $wp_query->found_posts ) ) ); ?></p>
	</div>
</section>

<section class="section page-section">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'post-card' ); ?> data-reveal>
						<a class="post-thumb" href="<?php the_permalink(); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'noyan-card' ); ?>
							<?php else : ?>
								<span class="post-thumb-fallback"><?php echo esc_html( noyan_mod( 'brand_en', 'NOYAN' ) ); ?></span>
							<?php endif; ?>
						</a>
						<div class="post-card-body">
							<span class="eyebrow"><?php echo esc_html( get_post_type_object( get_post_type() )->labels->singular_name ); ?></span>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<div class="pagination"><?php the_posts_pagination( array( 'prev_text' => 'قبلی', 'next_text' => 'بعدی' ) ); ?></div>
		<?php else : ?>
			<div class="shop-empty">
				<b>چیزی پیدا نشد</b>
				<p>عبارت دیگری را امتحان کن یا از دسته‌بندی‌ها محصول انتخاب کن.</p>
				<a class="btn btn-dark" href="<?php echo esc_url( noyan_shop_url() ); ?>">رفتن به فروشگاه</a>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
