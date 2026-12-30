<?php
/**
 * Theme asset registration and conditional loading.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register and enqueue frontend assets in deterministic order.
 *
 * @return void
 */
function fahar_theme_enqueue_assets() {
	/*
	 * The child style.css holds only the theme header, so it is not enqueued.
	 * liquid-glass.css is the one glass material every view shares; base.css
	 * carries tokens, base layers, components and the bottom navigation; each
	 * view then adds at most one stylesheet and one script.
	 */
	wp_enqueue_style(
		'fahar-theme-liquid-glass',
		fahar_theme_asset_uri( 'assets/css/liquid-glass.css' ),
		array(),
		fahar_theme_asset_version( 'assets/css/liquid-glass.css' )
	);
	wp_enqueue_style(
		'fahar-theme-base',
		fahar_theme_asset_uri( 'assets/css/base.css' ),
		array( 'fahar-theme-liquid-glass' ),
		fahar_theme_asset_version( 'assets/css/base.css' )
	);
	fahar_theme_enqueue_script_asset( 'liquid-glass' );
	fahar_theme_enqueue_script_asset( 'page-loading' );
	// Before every view script: they read the view signal it creates (window.faharApp).
	fahar_theme_enqueue_script_asset( 'app-shell' );

	// The tab bar's sliding lens and contact dialog; the bar itself works without it.
	if ( fahar_theme_should_show_mobile_navigation() ) {
		fahar_theme_enqueue_script_asset( 'mobile-nav' );
	}

	if ( apply_filters( 'fahar_theme_load_header_assets', false ) ) {
		fahar_theme_enqueue_component_assets( 'header', 'header' );
	}

	// Explore, the blog feed and a case study's "more like this" grid all share the feed assets.
	// A video-only project opens on the watch page, which has its own list and needs neither.
	$is_watch = fahar_theme_is_portfolio_watch();

	if ( fahar_theme_is_portfolio_explore() || fahar_theme_is_blog_archive() || ( fahar_theme_is_portfolio_item() && ! $is_watch ) ) {
		fahar_theme_enqueue_component_assets( 'portfolio-explore', 'portfolio-explore' );
	}

	if ( fahar_theme_is_portfolio_item() && ! $is_watch ) {
		fahar_theme_enqueue_component_assets( 'case-study', 'case-study' );
	}

	if ( $is_watch ) {
		fahar_theme_enqueue_component_assets( 'watch', 'watch' );
	}

	if ( fahar_theme_is_blog_article() ) {
		fahar_theme_enqueue_component_assets( 'blog-single', 'blog-single' );
	}
}
add_action( 'wp_enqueue_scripts', 'fahar_theme_enqueue_assets', 20 );

/**
 * Enqueue a paired component stylesheet and script.
 *
 * @param string $style_name  CSS basename.
 * @param string $script_name JS basename.
 * @return void
 */
function fahar_theme_enqueue_component_assets( $style_name, $script_name ) {
	fahar_theme_enqueue_style_asset( $style_name );
	fahar_theme_enqueue_script_asset( $script_name );
}

/**
 * Enqueue a conditional theme stylesheet.
 *
 * @param string $style_name CSS basename.
 * @return void
 */
function fahar_theme_enqueue_style_asset( $style_name ) {
	$style_name = sanitize_file_name( $style_name );
	$style_path = 'assets/css/' . $style_name . '.css';
	wp_enqueue_style(
		'fahar-theme-' . sanitize_key( $style_name ),
		fahar_theme_asset_uri( $style_path ),
		array( 'fahar-theme-base' ),
		fahar_theme_asset_version( $style_path )
	);
}

/**
 * Enqueue a dependency-free theme script in the footer.
 *
 * @param string $script_name JS basename.
 * @return void
 */
function fahar_theme_enqueue_script_asset( $script_name ) {
	$script_name = sanitize_file_name( $script_name );
	$path        = 'assets/js/' . $script_name . '.js';
	wp_enqueue_script(
		'fahar-theme-' . sanitize_key( $script_name ),
		fahar_theme_asset_uri( $path ),
		array(),
		fahar_theme_asset_version( $path ),
		true
	);
}
