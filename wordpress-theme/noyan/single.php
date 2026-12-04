<?php
/**
 * Single post.
 *
 * @package Noyan
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<section class="page-hero">
		<div class="container">
			<nav class="crumbs" aria-label="مسیر">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span class="sep">/</span>
				<a href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/' ) ); ?>">مجله</a><span class="sep">/</span>
				<span><?php the_title(); ?></span>
			</nav>
			<h1 class="page-title"><?php the_title(); ?></h1>
			<p class="page-meta"><?php echo esc_html( get_the_date() ); ?> · <?php echo esc_html( get_the_author() ); ?></p>
		</div>
	</section>

	<section class="section page-section">
		<div class="container page-content">
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="single-cover"><?php the_post_thumbnail( 'noyan-wide' ); ?></figure>
			<?php endif; ?>
			<?php the_content(); ?>
			<?php
			wp_link_pages( array(
				'before' => '<div class="page-links">',
				'after'  => '</div>',
			) );
			?>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</section>
	<?php
endwhile;

get_footer();
