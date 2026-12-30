<?php
/**
 * Navigation helpers.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load the header's stylesheet and script only when the theme header renders.
 *
 * @return bool
 */
function fahar_theme_enable_header_assets() {
	return fahar_theme_renders_theme_header();
}
add_filter( 'fahar_theme_load_header_assets', 'fahar_theme_enable_header_assets', 10, 0 );

/**
 * Resolve a public WordPress page without inventing a destination.
 *
 * @param int    $page_id Preferred page ID.
 * @param string $slug    Fallback page slug.
 * @return WP_Post|null
 */
function fahar_theme_resolve_public_page( $page_id, $slug ) {
	$page_id = absint( $page_id );
	$slug    = sanitize_title( $slug );
	$page    = $page_id ? get_post( $page_id ) : null;

	if ( ! $page && $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
	}

	if ( ! $page instanceof WP_Post || 'page' !== $page->post_type || 'publish' !== $page->post_status ) {
		return null;
	}

	return $page;
}

/**
 * Return the configurable bottom-navigation slots and their defaults.
 *
 * `name` titles the slot's Customizer controls; `label` and `icon` are what
 * the tab falls back to before an administrator changes them. Only the custom
 * slot carries a `url`, because the other three resolve their own destination.
 *
 * @return array<string, array<string, string>>
 */
function fahar_theme_get_mobile_navigation_slots() {
	return array(
		'home'    => array(
			'name'  => __( 'خانه', 'fahar-theme-child' ),
			'label' => __( 'خانه', 'fahar-theme-child' ),
			'icon'  => 'home',
		),
		'explore' => array(
			'name'  => __( 'کاوش', 'fahar-theme-child' ),
			'label' => __( 'کاوش', 'fahar-theme-child' ),
			'icon'  => 'explore',
		),
		'blog'    => array(
			'name'  => __( 'مقالات', 'fahar-theme-child' ),
			'label' => __( 'مقالات', 'fahar-theme-child' ),
			'icon'  => 'blog',
		),
		'custom'  => array(
			'name'  => __( 'تب دلخواه', 'fahar-theme-child' ),
			'label' => '',
			'icon'  => 'contact',
			'url'   => '',
		),
	);
}

/**
 * Read one Customizer-backed bottom-navigation value, falling back to the slot default.
 *
 * @param string $slot  Slot key.
 * @param string $field label, icon, or url.
 * @return string
 */
function fahar_theme_get_mobile_navigation_option( $slot, $field ) {
	$slots   = fahar_theme_get_mobile_navigation_slots();
	$slot    = sanitize_key( (string) $slot );
	$field   = sanitize_key( (string) $field );
	$default = isset( $slots[ $slot ][ $field ] ) ? (string) $slots[ $slot ][ $field ] : '';
	$value   = get_theme_mod( 'fahar_theme_nav_' . $slot . '_' . $field, $default );

	if ( 'icon' === $field ) {
		return fahar_theme_sanitize_mobile_navigation_icon( $value, $default );
	}

	if ( 'url' === $field ) {
		return esc_url_raw( (string) $value );
	}

	$value = trim( sanitize_text_field( (string) $value ) );

	return '' !== $value ? $value : $default;
}

/**
 * Mark a configured destination as current without claiming the whole site.
 *
 * @param string $url Destination URL.
 * @return bool
 */
function fahar_theme_is_current_navigation_url( $url ) {
	$path = wp_parse_url( (string) $url, PHP_URL_PATH );
	$home = wp_parse_url( home_url( '/' ), PHP_URL_PATH );

	if ( ! is_string( $path ) || '' === $path ) {
		return false;
	}

	$path = untrailingslashit( $path );

	// A link to the front page would otherwise match every request.
	if ( $path === untrailingslashit( is_string( $home ) ? $home : '' ) ) {
		return is_front_page();
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only comparison.
	$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$request = is_string( $request ) ? wp_parse_url( $request, PHP_URL_PATH ) : '';

	return is_string( $request ) && untrailingslashit( $request ) === $path;
}

/**
 * Return the bottom navigation destinations.
 *
 * Home, Explore and Blog, plus an optional custom tab. Each optional
 * destination is included only when its page resolves publicly, so the bar
 * never links nowhere. Labels and icons come from the Customizer.
 *
 * @return array<string, array<string, mixed>>
 */
function fahar_theme_get_mobile_navigation_items() {
	$items = array(
		'home' => array(
			'label'  => fahar_theme_get_mobile_navigation_option( 'home', 'label' ),
			'url'    => home_url( '/' ),
			'active' => is_front_page(),
			'icon'   => fahar_theme_get_mobile_navigation_option( 'home', 'icon' ),
		),
	);

	$explore_page = fahar_theme_resolve_public_page(
		fahar_theme_get_portfolio_page_id(),
		fahar_theme_get_portfolio_page_slug()
	);

	if ( $explore_page ) {
		$items['explore'] = array(
			'label'  => fahar_theme_get_mobile_navigation_option( 'explore', 'label' ),
			'url'    => get_permalink( $explore_page ),
			'active' => fahar_theme_is_portfolio_explore(),
			'icon'   => fahar_theme_get_mobile_navigation_option( 'explore', 'icon' ),
		);
	}

	$blog_page = fahar_theme_resolve_public_page(
		absint( apply_filters( 'fahar_theme_blog_page_id', (int) get_option( 'page_for_posts' ) ) ),
		sanitize_title( (string) apply_filters( 'fahar_theme_blog_page_slug', 'blog' ) )
	);

	if ( $blog_page ) {
		$items['blog'] = array(
			'label'  => fahar_theme_get_mobile_navigation_option( 'blog', 'label' ),
			'url'    => get_permalink( $blog_page ),
			'active' => is_page( $blog_page->ID ) || is_home() || is_singular( 'post' ),
			'icon'   => fahar_theme_get_mobile_navigation_option( 'blog', 'icon' ),
		);
	}

	$custom_label = fahar_theme_get_mobile_navigation_option( 'custom', 'label' );
	$custom_url   = fahar_theme_get_mobile_navigation_option( 'custom', 'url' );

	if ( '' !== $custom_label && '' !== $custom_url ) {
		$items['custom'] = array(
			'label'  => $custom_label,
			'url'    => $custom_url,
			'active' => fahar_theme_is_current_navigation_url( $custom_url ),
			'icon'   => fahar_theme_get_mobile_navigation_option( 'custom', 'icon' ),
		);
	}

	return (array) apply_filters( 'fahar_theme_mobile_navigation_items', $items );
}

/**
 * Return the bottom-navigation icon library: key => SVG body.
 *
 * One fixed, escaped allowlist. Administrators pick a key per tab in the
 * Customizer; nothing here is ever built from stored input, so the markup
 * stays safe to print. Every path is drawn on the same 24x24 grid and is
 * stroked by the stylesheet, so the set reads as one family.
 *
 * @return array<string, string>
 */
function fahar_theme_get_mobile_navigation_icons() {
	static $icons = null;

	if ( null === $icons ) {
		$icons = array(
			'home'      => '<path d="M3 11.5 12 4l9 7.5v8a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />',
			'explore'   => '<circle cx="12" cy="12" r="9" /><path d="m15.5 8.5-2.1 4.9-4.9 2.1 2.1-4.9z" />',
			'blog'      => '<path d="M5 4h11l3 3v13H5z" /><path d="M8 10h8M8 14h8" />',
			'contact'   => '<path d="M4 5h16v11H9l-5 4z" />',
			'phone'     => '<path d="M5 3h3l2 5-2.4 1.5a11 11 0 0 0 5.9 5.9L15 13l5 2v3a2 2 0 0 1-2.2 2A16 16 0 0 1 3 5.2 2 2 0 0 1 5 3z" />',
			'mail'      => '<path d="M3 6h18v12H3z" /><path d="m3 7 9 6 9-6" />',
			'user'      => '<circle cx="12" cy="8" r="3.5" /><path d="M4.5 20a7.5 7.5 0 0 1 15 0" />',
			'briefcase' => '<path d="M3 8h18v11H3z" /><path d="M9 8V5h6v3" /><path d="M3 13h18" />',
			'grid'      => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z" />',
			'image'     => '<path d="M3 5h18v14H3z" /><circle cx="8.5" cy="9.5" r="1.5" /><path d="m4 17 5-5 4 4 2.5-2.5L20 17" />',
			'camera'    => '<path d="M3 7h4l1.5-2h7L17 7h4v12H3z" /><circle cx="12" cy="13" r="3.5" />',
			'video'     => '<path d="M3 6h12v12H3z" /><path d="m15 10 6-3v10l-6-3z" />',
			'palette'   => '<path d="M12 3a9 9 0 1 0 0 18 2 2 0 0 0 1.6-3.2 2 2 0 0 1 1.6-3.2H19a3 3 0 0 0 3-3.1A9 9 0 0 0 12 3z" /><circle cx="7.5" cy="12.5" r="1" /><circle cx="9.5" cy="8.5" r="1" /><circle cx="14" cy="7.5" r="1" />',
			'package'   => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z" /><path d="m4 7.5 8 4.5 8-4.5" /><path d="M12 12v9" />',
			'pen'       => '<path d="M4 20h4L20 8l-4-4L4 16z" /><path d="m14 6 4 4" />',
			'star'      => '<path d="m12 4 2.5 5 5.5.8-4 3.9.9 5.5-4.9-2.6-4.9 2.6.9-5.5-4-3.9 5.5-.8z" />',
			'heart'     => '<path d="M12 20s-7-4.4-7-9a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 4.6-7 9-7 9z" />',
			'search'    => '<circle cx="11" cy="11" r="6" /><path d="m15.5 15.5 4.5 4.5" />',
			'info'      => '<circle cx="12" cy="12" r="9" /><path d="M12 11v5" /><path d="M12 8h.01" />',
			'map-pin'   => '<path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11z" /><circle cx="12" cy="10" r="2.5" />',
		);
	}

	return $icons;
}

/**
 * Return the icon library as Customizer choices: key => Persian name.
 *
 * @return array<string, string>
 */
function fahar_theme_get_mobile_navigation_icon_choices() {
	$names = array(
		'home'      => __( 'خانه', 'fahar-theme-child' ),
		'explore'   => __( 'قطب‌نما (کاوش)', 'fahar-theme-child' ),
		'blog'      => __( 'مقاله', 'fahar-theme-child' ),
		'contact'   => __( 'گفتگو', 'fahar-theme-child' ),
		'phone'     => __( 'تلفن', 'fahar-theme-child' ),
		'mail'      => __( 'ایمیل', 'fahar-theme-child' ),
		'user'      => __( 'کاربر', 'fahar-theme-child' ),
		'briefcase' => __( 'نمونه‌کار', 'fahar-theme-child' ),
		'grid'      => __( 'شبکه', 'fahar-theme-child' ),
		'image'     => __( 'تصویر', 'fahar-theme-child' ),
		'camera'    => __( 'دوربین', 'fahar-theme-child' ),
		'video'     => __( 'ویدیو', 'fahar-theme-child' ),
		'palette'   => __( 'پالت رنگ', 'fahar-theme-child' ),
		'package'   => __( 'بسته‌بندی', 'fahar-theme-child' ),
		'pen'       => __( 'قلم', 'fahar-theme-child' ),
		'star'      => __( 'ستاره', 'fahar-theme-child' ),
		'heart'     => __( 'قلب', 'fahar-theme-child' ),
		'search'    => __( 'جستجو', 'fahar-theme-child' ),
		'info'      => __( 'درباره ما', 'fahar-theme-child' ),
		'map-pin'   => __( 'نشانی', 'fahar-theme-child' ),
	);
	$choices = array();

	foreach ( array_keys( fahar_theme_get_mobile_navigation_icons() ) as $key ) {
		$choices[ $key ] = isset( $names[ $key ] ) ? $names[ $key ] : $key;
	}

	return $choices;
}

/**
 * Keep a stored icon key inside the library.
 *
 * @param string $icon    Requested icon key.
 * @param string $default Key to fall back to.
 * @return string
 */
function fahar_theme_sanitize_mobile_navigation_icon( $icon, $default = 'explore' ) {
	$icons   = fahar_theme_get_mobile_navigation_icons();
	$icon    = str_replace( '_', '-', sanitize_key( (string) $icon ) );
	$default = isset( $icons[ $default ] ) ? $default : 'explore';

	return isset( $icons[ $icon ] ) ? $icon : $default;
}

/**
 * Return the inline icon markup for one icon key.
 *
 * @param string $icon Icon key.
 * @return string
 */
function fahar_theme_get_mobile_navigation_icon_markup( $icon ) {
	$icons = fahar_theme_get_mobile_navigation_icons();
	$icon  = fahar_theme_sanitize_mobile_navigation_icon( $icon );

	return '<span class="fahar-mobile-nav__icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false">' . $icons[ $icon ] . '</svg></span>';
}

/**
 * Keep only the digits of a phone number, plus a leading `+`.
 *
 * Persian and Arabic-Indic digits are folded to Latin first, so a number
 * typed on a Persian keyboard in the Customizer still dials.
 *
 * @param string $value Raw phone number.
 * @return string
 */
function fahar_theme_sanitize_phone_number( $value ) {
	$value = strtr(
		trim( (string) $value ),
		array(
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		)
	);
	$plus  = 0 === strpos( $value, '+' ) ? '+' : '';
	$value = preg_replace( '/\D+/', '', $value );

	return is_string( $value ) && '' !== $value ? $plus . $value : '';
}

/**
 * Turn a stored phone number into international digits without the `+`.
 *
 * An Iranian national number (09…) gains the 98 country code; `00` and `+`
 * prefixes are dropped.
 *
 * @param string $number Sanitized phone number.
 * @return string
 */
function fahar_theme_get_international_phone_digits( $number ) {
	$digits = ltrim( fahar_theme_sanitize_phone_number( $number ), '+' );

	if ( 0 === strpos( $digits, '00' ) ) {
		return substr( $digits, 2 );
	}

	if ( 0 === strpos( $digits, '0' ) ) {
		return '98' . substr( $digits, 1 );
	}

	return $digits;
}

/**
 * Return the contact tab and its dialog's details, or an empty array when off.
 *
 * `display` is the number as people read it (national form, grouped), `tel`
 * the dialable link, and `whatsapp` a wa.me chat link, which opens the app on
 * a phone and WhatsApp Web or Desktop on a computer.
 *
 * @return array<string, string>
 */
function fahar_theme_get_contact_details() {
	if ( ! get_theme_mod( 'fahar_theme_contact_enabled', true ) ) {
		return array();
	}

	$phone    = fahar_theme_sanitize_phone_number( get_theme_mod( 'fahar_theme_contact_phone', '09123128430' ) );
	$whatsapp = fahar_theme_sanitize_phone_number( get_theme_mod( 'fahar_theme_contact_whatsapp', '' ) );
	$whatsapp = '' !== $whatsapp ? $whatsapp : $phone;

	if ( '' === $phone && '' === $whatsapp ) {
		return array();
	}

	$display = '';

	if ( '' !== $phone ) {
		$national = fahar_theme_get_international_phone_digits( $phone );
		$national = 0 === strpos( $national, '98' ) ? '0' . substr( $national, 2 ) : '+' . $national;
		$display  = preg_match( '/^0\d{10}$/', $national ) ? preg_replace( '/^(\d{4})(\d{3})(\d{4})$/', '$1 $2 $3', $national ) : $national;
	}

	$label = trim( sanitize_text_field( (string) get_theme_mod( 'fahar_theme_contact_label', '' ) ) );

	return array(
		'label'    => '' !== $label ? $label : __( 'تماس', 'fahar-theme-child' ),
		'display'  => (string) $display,
		'tel'      => '' !== $phone ? 'tel:+' . fahar_theme_get_international_phone_digits( $phone ) : '',
		'whatsapp' => '' !== $whatsapp ? 'https://wa.me/' . fahar_theme_get_international_phone_digits( $whatsapp ) : '',
	);
}

/**
 * Return the contact island: a glass button beside the tab bar that opens the contact dialog.
 *
 * @return string Empty when the contact tab is off.
 */
function fahar_theme_get_mobile_navigation_contact_button() {
	$contact = fahar_theme_get_contact_details();

	if ( ! $contact ) {
		return '';
	}

	return '<button type="button" class="fahar-mobile-nav__contact fahar-lg" aria-label="' . esc_attr( $contact['label'] ) . '" aria-haspopup="dialog" aria-controls="fahar-contact-dialog" commandfor="fahar-contact-dialog" command="show-modal">'
		. fahar_theme_get_mobile_navigation_icon_markup( 'phone' )
		. '</button>';
}

/**
 * Resolve an icon for an assigned menu item without changing its destination.
 *
 * A `fahar-icon-<key>` CSS class on the menu item wins, so a menu can reach
 * the whole library. Otherwise an item pointing at one of the theme's own
 * destinations inherits that tab's Customizer icon.
 *
 * @param WP_Post $item WordPress menu item.
 * @return string
 */
function fahar_theme_get_mobile_navigation_menu_item_icon( $item ) {
	$icons = fahar_theme_get_mobile_navigation_icons();

	foreach ( (array) ( isset( $item->classes ) ? $item->classes : array() ) as $class ) {
		if ( 0 !== strpos( (string) $class, 'fahar-icon-' ) ) {
			continue;
		}

		$icon = str_replace( '_', '-', sanitize_key( substr( (string) $class, strlen( 'fahar-icon-' ) ) ) );

		if ( isset( $icons[ $icon ] ) ) {
			return $icon;
		}
	}

	$item_url = untrailingslashit( (string) $item->url );

	foreach ( fahar_theme_get_mobile_navigation_items() as $fallback_item ) {
		$fallback_url = isset( $fallback_item['url'] ) ? untrailingslashit( (string) $fallback_item['url'] ) : '';

		if ( $fallback_url && $item_url === $fallback_url && isset( $fallback_item['icon'] ) ) {
			return fahar_theme_sanitize_mobile_navigation_icon( $fallback_item['icon'] );
		}
	}

	return 'explore';
}

/**
 * Add the existing icon system to assigned mobile-menu items.
 *
 * The menu title remains in the screen-reader-only label wrapper supplied by
 * the template, preserving each link's accessible name.
 *
 * @param string   $item_output Menu-item HTML.
 * @param WP_Post  $item        WordPress menu item.
 * @param int      $depth       Menu depth.
 * @param stdClass $args        Menu arguments.
 * @return string
 */
function fahar_theme_add_mobile_navigation_menu_icon( $item_output, $item, $depth, $args ) {
	if (
		0 !== $depth
		|| ! isset( $args->theme_location )
		|| 'fahar-mobile-bottom' !== $args->theme_location
	) {
		return $item_output;
	}

	$icon_markup = fahar_theme_get_mobile_navigation_icon_markup(
		fahar_theme_get_mobile_navigation_menu_item_icon( $item )
	);

	$output = preg_replace( '/(<a\b[^>]*>)/', '$1' . $icon_markup, $item_output, 1 );

	return is_string( $output ) ? $output : $item_output;
}
add_filter( 'walker_nav_menu_start_el', 'fahar_theme_add_mobile_navigation_menu_icon', 10, 4 );

/**
 * Give assigned bottom-menu links the same class as the fallback links.
 *
 * Without it a menu set in Appearance → Menus renders unstyled links.
 *
 * @param array    $atts  Link attributes.
 * @param WP_Post  $item  Menu item.
 * @param stdClass $args  Menu arguments.
 * @param int      $depth Menu depth.
 * @return array
 */
function fahar_theme_mobile_navigation_link_class( $atts, $item, $args, $depth ) {
	unset( $item, $depth );

	if ( isset( $args->theme_location ) && 'fahar-mobile-bottom' === $args->theme_location ) {
		$atts['class'] = trim( ( isset( $atts['class'] ) ? $atts['class'] . ' ' : '' ) . 'fahar-mobile-nav__link' );
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'fahar_theme_mobile_navigation_link_class', 10, 4 );

/**
 * Determine whether a mobile navigation can render on the current request.
 *
 * Elementor Canvas intentionally owns its entire shell. Elementor editor mode
 * is suppressed by a stable body class in the component stylesheet.
 *
 * @return bool
 */
function fahar_theme_should_show_mobile_navigation() {
	$show = ! is_admin() && ! fahar_theme_is_elementor_canvas_template();

	if ( $show ) {
		$show = has_nav_menu( 'fahar-mobile-bottom' ) || ! empty( fahar_theme_get_mobile_navigation_items() );
	}

	return (bool) apply_filters( 'fahar_theme_show_mobile_navigation', $show );
}

/**
 * Add page clearance only when the mobile navigation can render.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fahar_theme_mobile_navigation_body_class( $classes ) {
	if ( fahar_theme_should_show_mobile_navigation() ) {
		$classes[] = 'fahar-has-mobile-nav';

		if ( fahar_theme_get_contact_details() ) {
			$classes[] = 'fahar-has-contact';
		}
	}

	return $classes;
}
add_filter( 'body_class', 'fahar_theme_mobile_navigation_body_class' );

/**
 * Render the single global mobile-navigation instance in the footer.
 *
 * @return void
 */
function fahar_theme_render_mobile_navigation() {
	if ( ! fahar_theme_should_show_mobile_navigation() ) {
		return;
	}

	get_template_part( 'template-parts/navigation/mobile-bottom-nav' );
}
add_action( 'wp_footer', 'fahar_theme_render_mobile_navigation', 5 );
