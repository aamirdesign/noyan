<?php
/**
 * Default page template.
 *
 * @package Noyan
 */

get_header();

while ( have_posts() ) :
	the_post();

	if ( noyan_is_elementor_page() ) :
		// Let Elementor control the layout without the theme container.
		?>
		<div class="noyan-elementor-page">
			<?php the_content(); ?>
		</div>
		<?php
	else :
		?>
		<section class="page-hero">
			<div class="container">
				<span class="eyebrow"><?php echo esc_html( noyan_mod( 'brand_fa', 'نویان' ) ); ?></span>
				<h1 class="page-title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="page-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</section>

		<section class="section page-section">
			<div class="container page-content">
				<?php the_content(); ?>
				<?php
				wp_link_pages( array(
					'before' => '<div class="page-links">',
					'after'  => '</div>',
				) );
				?>
			</div>
		</section>
		<?php
	endif;
endwhile;

get_footer();
