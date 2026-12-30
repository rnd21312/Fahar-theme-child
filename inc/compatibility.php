<?php
/**
 * Cross-plugin and parent-theme compatibility helpers.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine whether the expected Hello Elementor parent is active.
 *
 * @return bool
 */
function fahar_theme_has_hello_parent() {
	$parent = wp_get_theme()->parent();

	return $parent && 'hello-elementor' === $parent->get_stylesheet();
}

/**
 * Filter classes exposed to integrations without changing parent markup.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fahar_theme_body_classes( $classes ) {
	$classes[] = is_rtl() ? 'fahar-is-rtl' : 'fahar-is-ltr';

	if ( fahar_theme_is_elementor_active() ) {
		$classes[] = 'fahar-has-elementor';
	}

	/*
	 * Both discovery feeds give the site header to the top of the page only:
	 * once the visitor scrolls, the feed keeps the viewport and the sticky
	 * search-and-categories row becomes the chrome.
	 */
	if ( fahar_theme_is_portfolio_explore() || fahar_theme_is_blog_archive() ) {
		$classes[] = 'fahar-collapsing-header';
	}

	return $classes;
}
add_filter( 'body_class', 'fahar_theme_body_classes' );

/**
 * Keep a Code Snippets captcha's missing-font warning out of the page.
 *
 * The comment-form captcha snippet draws its code with imagettftext() and its
 * font file is missing on the server, so PHP prints "Could not find/open font"
 * straight into the comment form (and into the captcha reload response). Only
 * that warning is swallowed; every other error still reaches the default handler.
 *
 * @param int    $errno   Error level.
 * @param string $errstr  Error message.
 * @param string $errfile Source file.
 * @return bool True when the warning was handled here.
 */
function fahar_theme_swallow_captcha_font_warning( $errno, $errstr, $errfile = '' ) {
	if ( E_WARNING === $errno && 0 === strpos( $errstr, 'imagettftext(): Could not find/open font' ) ) {
		return true;
	}

	return false;
}

/**
 * Register the captcha font-warning filter on the front end and AJAX requests.
 *
 * @return void
 */
function fahar_theme_register_captcha_warning_filter() {
	set_error_handler( 'fahar_theme_swallow_captcha_font_warning', E_WARNING ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_set_error_handler
}
add_action( 'init', 'fahar_theme_register_captcha_warning_filter', 1 );

/**
 * Determine whether the current request is a blog archive.
 *
 * Portfolio archives use their own taxonomies, so they are untouched by this
 * and keep whatever template resolves for them today.
 *
 * @return bool
 */
function fahar_theme_is_blog_archive() {
	if ( is_home() || is_category() || is_tag() ) {
		return true;
	}

	/*
	 * On this site the blog is an ordinary Page rather than the WordPress posts
	 * index, so it is treated as the blog archive too.
	 */
	$blog_page = fahar_theme_resolve_public_page(
		absint( apply_filters( 'fahar_theme_blog_page_id', (int) get_option( 'page_for_posts' ) ) ),
		sanitize_title( (string) apply_filters( 'fahar_theme_blog_page_slug', 'blog' ) )
	);

	return $blog_page instanceof WP_Post && is_page( $blog_page->ID );
}

/**
 * Determine whether the current request is a portfolio category archive.
 *
 * @return bool
 */
function fahar_theme_is_portfolio_category_archive() {
	$taxonomy = fahar_theme_get_explore_filter_taxonomy( 'category' );

	return $taxonomy && is_tax( $taxonomy );
}

/**
 * Render the theme's own blog, article and Explore templates rather than a builder one.
 *
 * Elementor Pro's Theme Builder claims `template_include` for archives, so the
 * theme's own layouts would never run. The filter is applied last and only for
 * the archives this theme owns.
 *
 * @param string $template Resolved template path.
 * @return string
 */
function fahar_theme_force_theme_template( $template ) {
	if ( fahar_theme_is_blog_archive() ) {
		$blog_template = locate_template( is_archive() ? 'archive.php' : 'home.php' );

		return $blog_template ? $blog_template : $template;
	}

	// An article is read in the theme's own paper layout; its Elementor content still renders inside it.
	if ( fahar_theme_is_blog_article() ) {
		$article_template = locate_template( 'single.php' );

		return $article_template ? $article_template : $template;
	}

	// A portfolio category is a filtered Explore, not a separate destination.
	if ( fahar_theme_is_portfolio_category_archive() ) {
		$explore_template = locate_template( 'templates/page-portfolios.php' );

		return $explore_template ? $explore_template : $template;
	}

	return $template;
}
add_filter( 'template_include', 'fahar_theme_force_theme_template', PHP_INT_MAX );
