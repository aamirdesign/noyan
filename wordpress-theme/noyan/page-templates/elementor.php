<?php
/**
 * Template Name: تمام‌عرض (المنتور)
 *
 * Header and footer of the theme with full-width page content.
 * Useful for Elementor pages that need the theme header/footer.
 *
 * @package Noyan
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<div class="noyan-elementor-page">
		<?php the_content(); ?>
	</div>
	<?php
endwhile;

get_footer();
