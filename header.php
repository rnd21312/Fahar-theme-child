<?php
/**
 * Theme header entry point.
 *
 * Opens the page shell: the site header and the bottom navigation stay on the
 * page while the visitor moves between pages; only `#fahar-view` (the page's
 * own content and footer) is replaced (assets/js/app-shell.js). The view is
 * closed in footer.php.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php /* The server's classes, before any script adds its own: app-shell.js swaps only these between pages. */ ?>
<script>document.body.dataset.faharClasses=document.body.className</script>
<?php wp_body_open(); ?>

<?php if ( ! fahar_theme_is_elementor_canvas_template() ) : ?>
	<a class="fahar-screen-reader-text" href="#fahar-view">
		<?php esc_html_e( 'رفتن به محتوای اصلی', 'fahar-theme-child' ); ?>
	</a>
<?php endif; ?>

<?php
if ( fahar_theme_use_theme_header() ) {
	// Always rendered, so it can stay between pages; views with their own header hide it (`fahar-header-yields`).
	get_template_part( 'template-parts/header/site-header' );
} else {
	fahar_theme_render_elementor_location( 'header' );
}
?>
<div id="fahar-view" class="fahar-view" tabindex="-1" data-fahar-view>
