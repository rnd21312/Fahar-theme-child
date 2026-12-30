<?php
/**
 * Theme footer entry point.
 *
 * The site footer belongs to the page view, so it is replaced along with the
 * content between pages; the bottom navigation, printed by wp_footer(), stays.
 * The theme's own footer renders once switched on (inc/footer.php); until
 * then it follows Hello Elementor: an Elementor Theme Builder footer when one
 * is assigned, else the parent theme's own.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( fahar_theme_use_theme_footer() ) {
	get_template_part( 'template-parts/footer/site-footer' );
} elseif ( ! fahar_theme_render_elementor_location( 'footer' ) && function_exists( 'hello_elementor_display_header_footer' ) && hello_elementor_display_header_footer() ) {
	if ( did_action( 'elementor/loaded' ) && function_exists( 'hello_header_footer_experiment_active' ) && hello_header_footer_experiment_active() ) {
		get_template_part( 'template-parts/dynamic-footer' );
	} else {
		get_template_part( 'template-parts/footer' );
	}
}
?>
</div><?php // #fahar-view, opened in header.php. ?>
<?php wp_footer(); ?>
</body>
</html>
