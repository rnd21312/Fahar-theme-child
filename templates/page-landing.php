<?php
/**
 * Block-built landing page.
 *
 * Chosen automatically (inc/landing.php) for pages that hold blocks and are
 * no longer Elementor pages. The content carries its own H1; the family
 * class on <body> sets the accent colour.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="content" <?php post_class( 'fahar-landing' ); ?>>
		<div class="fahar-landing__body">
			<?php the_content(); ?>
		</div>
	</main>
	<?php
endwhile;

get_footer();
