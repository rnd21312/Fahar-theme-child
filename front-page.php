<?php
/**
 * Front page.
 *
 * Before the migration this is still an Elementor page and Elementor prints
 * it; afterwards the page's own markup (assets/css/home-legacy.css) is printed
 * as it is, with no wrapper, as Elementor did. It skips the content filters
 * on purpose: they turn the `&&` of the page's inline scripts into entities.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) {
	the_post();

	if ( fahar_theme_is_elementor_post( get_the_ID() ) ) {
		the_content();
	} else {
		echo do_shortcode( do_blocks( get_post_field( 'post_content', get_the_ID() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The page's own markup.
	}
}

get_footer();
