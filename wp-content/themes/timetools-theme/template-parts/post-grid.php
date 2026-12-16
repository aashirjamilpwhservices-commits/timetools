<?php
/**
 * Post grid + pagination for the current main query (blog index, archives, search).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timetools_featured = isset( $args['featured'] ) ? (array) $args['featured'] : array();

if ( have_posts() || $timetools_featured ) :
	?>
	<div class="tt-grid">
		<?php
		foreach ( $timetools_featured as $timetools_post ) {
			timetools_card( $timetools_post, 'featured' );
		}
		while ( have_posts() ) :
			the_post();
			timetools_card();
		endwhile;
		?>
	</div>
	<?php
	the_posts_pagination(
		array(
			'class'              => 'tt-pagination',
			'mid_size'           => 1,
			'prev_text'          => esc_html__( 'Previous', 'timetools-theme' ),
			'next_text'          => esc_html__( 'Next', 'timetools-theme' ),
			'screen_reader_text' => esc_html__( 'Posts navigation', 'timetools-theme' ),
		)
	);
else :
	?>
	<div class="tt-empty">
		<p><?php echo esc_html( isset( $args['empty'] ) ? $args['empty'] : __( 'Nothing here yet.', 'timetools-theme' ) ); ?></p>
	</div>
	<?php
endif;
