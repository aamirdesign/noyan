<?php
/**
 * Front page.
 *
 * @package Noyan
 */

get_header();
?>

<?php get_template_part( 'template-parts/home/hero' ); ?>
<?php get_template_part( 'template-parts/home/categories' ); ?>
<?php get_template_part( 'template-parts/home/products' ); ?>
<?php get_template_part( 'template-parts/home/promo' ); ?>
<?php get_template_part( 'template-parts/home/reviews' ); ?>
<?php get_template_part( 'template-parts/home/store' ); ?>

<?php
// Optional content added to the "home" page in WordPress.
if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		$content = trim( get_the_content() );
		if ( $content ) :
			?>
			<section class="section">
				<div class="container page-content" data-reveal>
					<?php the_content(); ?>
				</div>
			</section>
			<?php
		endif;
	endwhile;
endif;

get_footer();
