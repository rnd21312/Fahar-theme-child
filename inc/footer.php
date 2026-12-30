<?php
/**
 * The theme's own site footer and 404 view.
 *
 * Both replace their Elementor Theme Builder templates only once switched on
 * in the Customizer («فوتر و ۴۰۴»), so the theme can ship them first and the
 * switch is flipped after a check. `?fahar_preview=theme` shows both on any
 * URL without the switch; such responses carry a noindex header.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether this request asks to preview the theme footer and 404.
 *
 * @return bool
 */
function fahar_theme_is_theme_preview() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display switch.
	return isset( $_GET['fahar_preview'] ) && 'theme' === sanitize_key( wp_unslash( $_GET['fahar_preview'] ) );
}

/**
 * Sanitize a layout switch: `theme` or `elementor`.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function fahar_theme_sanitize_layout_mode( $value ) {
	return 'theme' === $value ? 'theme' : 'elementor';
}

/**
 * Whether the theme renders its own footer instead of Elementor's.
 *
 * @return bool
 */
function fahar_theme_use_theme_footer() {
	$use = ( fahar_theme_is_theme_preview() || 'theme' === fahar_theme_sanitize_layout_mode( get_option( 'fahar_theme_footer_mode', 'elementor' ) ) )
		&& ! fahar_theme_is_elementor_canvas_template()
		&& ! is_admin();

	return (bool) apply_filters( 'fahar_theme_use_theme_footer', $use );
}

/**
 * Whether the theme renders its own 404 view instead of Elementor's.
 *
 * @return bool
 */
function fahar_theme_use_theme_404() {
	$use = fahar_theme_is_theme_preview() || 'theme' === fahar_theme_sanitize_layout_mode( get_option( 'fahar_theme_404_mode', 'elementor' ) );

	return (bool) apply_filters( 'fahar_theme_use_theme_404', $use );
}

/**
 * Keep preview responses out of search results.
 *
 * @return void
 */
function fahar_theme_theme_preview_noindex() {
	if ( fahar_theme_is_theme_preview() && ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
}
add_action( 'send_headers', 'fahar_theme_theme_preview_noindex' );

/**
 * Register the footer's two link lists as menu locations.
 *
 * @return void
 */
function fahar_theme_register_footer_menus() {
	register_nav_menus(
		array(
			'fahar-footer-services' => esc_html__( 'Fahar Footer: Services', 'fahar-theme-child' ),
			'fahar-footer-links'    => esc_html__( 'Fahar Footer: Quick links', 'fahar-theme-child' ),
		)
	);
}
add_action( 'after_setup_theme', 'fahar_theme_register_footer_menus', 21 );

/**
 * Links a footer list shows until a menu is assigned to its location.
 *
 * They are the links of the Elementor footer this replaces.
 *
 * @param string $location Menu location.
 * @return array<int, array{title: string, url: string}>
 */
function fahar_theme_get_footer_fallback_links( $location ) {
	if ( 'fahar-footer-services' === $location ) {
		$links = array(
			array( 'طراحی لوگو', '/logo-sample/' ),
			array( 'طراحی بسته بندی محصول', '/printing-and-packaging/' ),
			array( 'طراحی لیبل حرفه ای', '/label/' ),
			array( 'ساخت فیلم صنعتی', '/industrial-teaser/' ),
			array( 'عکاسی صنعتی و تبلیغاتی', '/photography-3/' ),
			array( 'طراحی پوستر تبلیغاتی', '/poster/' ),
			array( 'طراحی کاتالوگ', '/catalog-design/' ),
			array( 'تصویر برداری هوایی', '/%d8%ae%d8%af%d9%85%d8%a7%d8%aa-%d8%aa%d8%b5%d9%88%db%8c%d8%b1%d8%a8%d8%b1%d8%af%d8%a7%d8%b1%db%8c-%d9%87%d9%88%d8%a7%db%8c%db%8c/' ),
		);
	} else {
		$links = array(
			array( 'نمونه کارها', '/portfolios/' ),
			array( 'موشن گرافیک', '/motion-graphics/' ),
			array( 'لوگو موشن', '/%d8%b3%d9%81%d8%a7%d8%b1%d8%b4-%d8%b3%d8%a7%d8%ae%d8%aa-%d9%84%d9%88%da%af%d9%88-%d9%85%d9%88%d8%b4%d9%86/' ),
			array( 'مقالات', '/blog/' ),
			array( 'تماس با ما', '/contact/' ),
			array( 'درباره ما', '/about-us/' ),
			array( 'نقشه سایت', '/sitemap_index.xml' ),
		);
	}

	$out = array();

	foreach ( $links as $link ) {
		$out[] = array(
			'title' => $link[0],
			'url'   => home_url( $link[1] ),
		);
	}

	return (array) apply_filters( 'fahar_theme_footer_fallback_links', $out, $location );
}

/**
 * Print one footer link list: its assigned menu, else the fallback links.
 *
 * @param string $location Menu location.
 * @return void
 */
function fahar_theme_render_footer_links( $location ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => 'fahar-footer__list',
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);

		return;
	}

	echo '<ul class="fahar-footer__list">';

	foreach ( fahar_theme_get_footer_fallback_links( $location ) as $link ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $link['url'] ), esc_html( $link['title'] ) );
	}

	echo '</ul>';
}

/**
 * Return the footer's social profiles with their icon attachments.
 *
 * @return array<int, array{label: string, url: string, icon: int}>
 */
function fahar_theme_get_footer_social_links() {
	return (array) apply_filters(
		'fahar_theme_footer_social_links',
		array(
			array( 'label' => 'اینستاگرام', 'url' => 'https://www.instagram.com/mehdifahar/', 'icon' => 48693 ),
			array( 'label' => 'لینکدین', 'url' => 'https://www.linkedin.com/in/mehdifahar/', 'icon' => 48694 ),
			array( 'label' => 'پینترست', 'url' => 'https://www.pinterest.com/faharmehdi/', 'icon' => 48695 ),
			array( 'label' => 'تلگرام', 'url' => 'https://t.me/fahar_studio', 'icon' => 48696 ),
			array( 'label' => 'بیهنس', 'url' => 'https://www.behance.net/mehdifahar', 'icon' => 48697 ),
		)
	);
}

/**
 * Load the footer stylesheet where the theme footer or 404 view renders.
 *
 * @return void
 */
function fahar_theme_enqueue_footer_assets() {
	if ( fahar_theme_use_theme_footer() || ( is_404() && fahar_theme_use_theme_404() ) ) {
		fahar_theme_enqueue_style_asset( 'footer' );
	}
}
add_action( 'wp_enqueue_scripts', 'fahar_theme_enqueue_footer_assets', 21 );

/**
 * Register the footer and 404 switches in the Customizer.
 *
 * Stored as plain options so they can also be set without the Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function fahar_theme_customize_register_footer( $wp_customize ) {
	$wp_customize->add_section(
		'fahar_theme_footer',
		array(
			'title'       => __( 'فوتر و ۴۰۴', 'fahar-theme-child' ),
			'description' => __( 'فوتر و صفحه ۴۰۴ پوسته جایگزین قالب‌های المنتور می‌شوند. لینک‌های فوتر از جایگاه‌های «Fahar Footer» خوانده می‌شوند و تا زمانی که منویی به آن‌ها اختصاص نیابد، لینک‌های فوتر قبلی نمایش داده می‌شوند.', 'fahar-theme-child' ),
			'priority'    => 45,
		)
	);

	$switches = array(
		'fahar_theme_footer_mode' => array( __( 'کدام فوتر نمایش داده شود؟', 'fahar-theme-child' ), __( 'فوتر پوسته', 'fahar-theme-child' ), __( 'فوتر المنتور (قبلی)', 'fahar-theme-child' ) ),
		'fahar_theme_404_mode'    => array( __( 'کدام صفحه ۴۰۴ نمایش داده شود؟', 'fahar-theme-child' ), __( 'صفحه ۴۰۴ پوسته', 'fahar-theme-child' ), __( 'صفحه ۴۰۴ المنتور (قبلی)', 'fahar-theme-child' ) ),
	);

	foreach ( $switches as $id => $labels ) {
		$wp_customize->add_setting(
			$id,
			array(
				'type'              => 'option',
				'default'           => 'elementor',
				'sanitize_callback' => 'fahar_theme_sanitize_layout_mode',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'section' => 'fahar_theme_footer',
				'type'    => 'radio',
				'label'   => $labels[0],
				'choices' => array(
					'theme'     => $labels[1],
					'elementor' => $labels[2],
				),
			)
		);
	}
}
add_action( 'customize_register', 'fahar_theme_customize_register_footer' );
