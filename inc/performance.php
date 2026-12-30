<?php
/**
 * Conservative performance helpers.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defer only the theme's own scripts; WordPress and plugin assets are untouched.
 *
 * @param string $tag    Script tag.
 * @param string $handle Script handle.
 * @return string
 */
function fahar_theme_defer_scripts( $tag, $handle ) {
	if ( 0 !== strpos( $handle, 'fahar-theme-' ) || false !== strpos( $tag, ' defer' ) ) {
		return $tag;
	}

	return str_replace( ' src=', ' defer src=', $tag );
}
add_filter( 'script_loader_tag', 'fahar_theme_defer_scripts', 10, 2 );

/**
 * Mark the document as scripted before the first paint.
 *
 * Skeleton placeholders hide the content they stand in for, so they may only
 * apply where the script that clears them can run.
 *
 * @return void
 */
function fahar_theme_print_scripted_flag() {
	echo '<script>document.documentElement.classList.add("fahar-js")</script>' . "
";
}
add_action( 'wp_head', 'fahar_theme_print_scripted_flag', 1 );

/*
 * Pages are fetched by the page shell (app-shell.js) when a link is hovered or
 * a tap starts, so the browser needs no speculation rules: a prerendered page
 * would never be shown, since the shell swaps the view instead.
 */
