<?php
/**
 * Case study taxonomies: service, industry, and project type.
 *
 * Registered on the existing astra-portfolio post type from the Astra
 * plugin. This theme does not own that post type and must not redefine it.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the verified case study taxonomy slugs keyed by semantic role.
 *
 * @return string[]
 */
function fahar_theme_get_case_study_taxonomies() {
	return (array) apply_filters(
		'fahar_theme_case_study_taxonomies',
		array(
			'service'  => 'portfolio_service',
			'industry' => 'portfolio_industry',
			'type'     => 'portfolio_type',
		)
	);
}

/**
 * Return one verified case study taxonomy slug by semantic role.
 *
 * @param string $role service, industry, or type.
 * @return string
 */
function fahar_theme_get_case_study_taxonomy( $role ) {
	$taxonomies = fahar_theme_get_case_study_taxonomies();
	$role       = sanitize_key( (string) $role );

	return isset( $taxonomies[ $role ] ) ? sanitize_key( (string) $taxonomies[ $role ] ) : '';
}

/**
 * Register the case study taxonomies against the portfolio post type.
 *
 * @return void
 */
function fahar_theme_register_case_study_taxonomies() {
	$post_type = fahar_theme_get_portfolio_post_type();

	if ( ! $post_type || ! post_type_exists( $post_type ) ) {
		return;
	}

	register_taxonomy(
		fahar_theme_get_case_study_taxonomy( 'service' ),
		$post_type,
		array(
			'labels'            => array(
				'name'          => __( 'خدمات', 'fahar-theme-child' ),
				'singular_name' => __( 'خدمت', 'fahar-theme-child' ),
				'search_items'  => __( 'جستجوی خدمات', 'fahar-theme-child' ),
				'all_items'     => __( 'همه خدمات', 'fahar-theme-child' ),
				'edit_item'     => __( 'ویرایش خدمت', 'fahar-theme-child' ),
				'update_item'   => __( 'بروزرسانی خدمت', 'fahar-theme-child' ),
				'add_new_item'  => __( 'افزودن خدمت جدید', 'fahar-theme-child' ),
				'new_item_name' => __( 'نام خدمت جدید', 'fahar-theme-child' ),
				'menu_name'     => __( 'خدمات', 'fahar-theme-child' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'portfolio-service' ),
		)
	);

	register_taxonomy(
		fahar_theme_get_case_study_taxonomy( 'industry' ),
		$post_type,
		array(
			'labels'            => array(
				'name'          => __( 'صنعت', 'fahar-theme-child' ),
				'singular_name' => __( 'صنعت', 'fahar-theme-child' ),
				'search_items'  => __( 'جستجوی صنایع', 'fahar-theme-child' ),
				'all_items'     => __( 'همه صنایع', 'fahar-theme-child' ),
				'edit_item'     => __( 'ویرایش صنعت', 'fahar-theme-child' ),
				'update_item'   => __( 'بروزرسانی صنعت', 'fahar-theme-child' ),
				'add_new_item'  => __( 'افزودن صنعت جدید', 'fahar-theme-child' ),
				'new_item_name' => __( 'نام صنعت جدید', 'fahar-theme-child' ),
				'menu_name'     => __( 'صنعت', 'fahar-theme-child' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'portfolio-industry' ),
		)
	);

	register_taxonomy(
		fahar_theme_get_case_study_taxonomy( 'type' ),
		$post_type,
		array(
			'labels'            => array(
				'name'          => __( 'نوع پروژه', 'fahar-theme-child' ),
				'singular_name' => __( 'نوع پروژه', 'fahar-theme-child' ),
				'search_items'  => __( 'جستجوی نوع پروژه', 'fahar-theme-child' ),
				'all_items'     => __( 'همه انواع پروژه', 'fahar-theme-child' ),
				'edit_item'     => __( 'ویرایش نوع پروژه', 'fahar-theme-child' ),
				'update_item'   => __( 'بروزرسانی نوع پروژه', 'fahar-theme-child' ),
				'add_new_item'  => __( 'افزودن نوع پروژه جدید', 'fahar-theme-child' ),
				'new_item_name' => __( 'نام نوع پروژه جدید', 'fahar-theme-child' ),
				'menu_name'     => __( 'نوع پروژه', 'fahar-theme-child' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'portfolio-type' ),
		)
	);
}
add_action( 'init', 'fahar_theme_register_case_study_taxonomies', 20 );

/**
 * Return the verified case study terms for one post and semantic role.
 *
 * @param int|WP_Post|null $post Post ID, post object, or current post.
 * @param string           $role service, industry, or type.
 * @return WP_Term[]
 */
function fahar_theme_get_case_study_terms( $post, $role ) {
	$post     = fahar_theme_normalize_portfolio_post( $post );
	$taxonomy = fahar_theme_get_case_study_taxonomy( $role );

	if ( ! $post || ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}

	$terms = get_the_terms( $post, $taxonomy );

	return is_array( $terms ) ? array_values( $terms ) : array();
}
