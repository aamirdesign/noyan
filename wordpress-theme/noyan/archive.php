<?php
/**
 * Archive.
 *
 * @package Noyan
 */

get_header();
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow"><?php echo esc_html( noyan_mod( 'brand_en', 'NOYAN' ) ); ?></span>
		<h1 class="page-title"><?php echo esc_html( get_the_archive_title() ); ?></h1>
		<?php the_archive_description( '<p class="lead">', '</p>' ); ?>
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
							<span class="eyebrow"><?php echo esc_html( get_the_date() ); ?></span>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<div class="pagination"><?php the_posts_pagination( array( 'prev_text' => 'قبلی', 'next_text' => 'بعدی' ) ); ?></div>
		<?php else : ?>
			<div class="shop-empty">
				<b>موردی پیدا نشد</b>
				<p>عبارت دیگری را جست‌وجو کن یا به فروشگاه برگرد.</p>
				<a class="btn btn-dark" href="<?php echo esc_url( noyan_shop_url() ); ?>">رفتن به فروشگاه</a>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
