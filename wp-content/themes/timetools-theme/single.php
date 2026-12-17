<?php
/**
 * Single blog post: one H1, featured image (the LCP image: eager, high priority), byline
 * with published and updated dates, content with TOC and FAQ, author box, related posts.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<?php
	$timetools_content = timetools_get_rendered_content();
	$timetools_aside   = timetools_toc_aside();
	?>
	<div class="tt-container tt-layout<?php echo $timetools_aside ? ' tt-layout--toc' : ''; ?>">
		<div class="tt-layout__main">
		<?php timetools_breadcrumbs(); ?>
		<article <?php post_class( 'tt-article' ); ?>>
			<header class="tt-page-header">
				<h1 class="tt-page-header__title"><?php the_title(); ?></h1>
				<?php timetools_byline( true ); ?>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="tt-article__media">
					<?php
					the_post_thumbnail(
						'post-thumbnail',
						array(
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'sizes'         => '(min-width: 80rem) 52rem, (min-width: 64rem) 42rem, (min-width: 48rem) 44rem, 100vw',
						)
					);
					?>
				</figure>
			<?php endif; ?>
			<div class="tt-prose">
				<?php echo $timetools_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered post content. ?>
			</div>
			<?php if ( get_the_author() ) : ?>
			<aside class="tt-author-box" aria-label="<?php esc_attr_e( 'About the author', 'timetools-theme' ); ?>">
				<p class="tt-author-box__name"><?php the_author(); ?></p>
				<?php if ( get_the_author_meta( 'description' ) ) : ?>
					<p><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
				<?php endif; ?>
			</aside>
			<?php endif; ?>
		</article>
		<?php timetools_related_posts(); ?>
		</div>
		<?php echo $timetools_aside; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_* in timetools_toc_list(). ?>
	</div>
	<?php
endwhile;

get_footer();
