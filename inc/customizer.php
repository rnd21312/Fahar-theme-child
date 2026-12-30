<?php
/**
 * Customizer controls the theme owns.
 *
 * The bottom navigation is the only chrome this theme renders on every page,
 * so its tabs — their titles and their icons — are editable in Appearance →
 * Customize rather than in code. Destinations stay resolved by the theme
 * (see inc/navigation.php); only the custom tab names its own URL.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize a stored bottom-navigation icon key.
 *
 * The Customizer passes only the value, so the slot default is unavailable
 * here; an unknown key falls back to the library's compass.
 *
 * @param string $value Requested icon key.
 * @return string
 */
function fahar_theme_sanitize_navigation_icon_setting( $value ) {
	return fahar_theme_sanitize_mobile_navigation_icon( $value );
}

/**
 * Register the bottom-navigation section.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function fahar_theme_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'fahar_theme_bottom_nav',
		array(
			'title'       => __( 'نوار ناوبری پایین', 'fahar-theme-child' ),
			'description' => __( 'عنوان و آیکون هر تب نوار پایین صفحه را تعیین کنید. تب دلخواه تنها زمانی نمایش داده می‌شود که هم عنوان و هم نشانی آن پر باشد. اگر منویی به جایگاه «Fahar Mobile Bottom Navigation» اختصاص داده باشید، عنوان‌ها از همان منو خوانده می‌شوند و برای هر آیتم می‌توانید کلاس CSS مانند fahar-icon-package را وارد کنید.', 'fahar-theme-child' ),
			'priority'    => 45,
		)
	);

	foreach ( fahar_theme_get_mobile_navigation_slots() as $fahar_slot => $fahar_defaults ) {
		$fahar_slot_name = isset( $fahar_defaults['name'] ) ? $fahar_defaults['name'] : $fahar_slot;

		$wp_customize->add_setting(
			'fahar_theme_nav_' . $fahar_slot . '_label',
			array(
				'default'           => isset( $fahar_defaults['label'] ) ? $fahar_defaults['label'] : '',
				'sanitize_callback' => 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			'fahar_theme_nav_' . $fahar_slot . '_label',
			array(
				'section' => 'fahar_theme_bottom_nav',
				'type'    => 'text',
				'label'   => sprintf(
					/* translators: %s: bottom navigation tab name. */
					__( 'عنوان تب %s', 'fahar-theme-child' ),
					$fahar_slot_name
				),
			)
		);

		if ( isset( $fahar_defaults['url'] ) ) {
			$wp_customize->add_setting(
				'fahar_theme_nav_' . $fahar_slot . '_url',
				array(
					'default'           => $fahar_defaults['url'],
					'sanitize_callback' => 'esc_url_raw',
					'transport'         => 'refresh',
				)
			);
			$wp_customize->add_control(
				'fahar_theme_nav_' . $fahar_slot . '_url',
				array(
					'section' => 'fahar_theme_bottom_nav',
					'type'    => 'url',
					'label'   => sprintf(
						/* translators: %s: bottom navigation tab name. */
						__( 'نشانی تب %s', 'fahar-theme-child' ),
						$fahar_slot_name
					),
				)
			);
		}

		$wp_customize->add_setting(
			'fahar_theme_nav_' . $fahar_slot . '_icon',
			array(
				'default'           => isset( $fahar_defaults['icon'] ) ? $fahar_defaults['icon'] : 'explore',
				'sanitize_callback' => 'fahar_theme_sanitize_navigation_icon_setting',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			'fahar_theme_nav_' . $fahar_slot . '_icon',
			array(
				'section' => 'fahar_theme_bottom_nav',
				'type'    => 'select',
				'choices' => fahar_theme_get_mobile_navigation_icon_choices(),
				'label'   => sprintf(
					/* translators: %s: bottom navigation tab name. */
					__( 'آیکون تب %s', 'fahar-theme-child' ),
					$fahar_slot_name
				),
			)
		);
	}

	// The contact tab: a button at the end of the bar that opens a call / WhatsApp dialog.
	$wp_customize->add_setting(
		'fahar_theme_contact_enabled',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'fahar_theme_contact_enabled',
		array(
			'section' => 'fahar_theme_bottom_nav',
			'type'    => 'checkbox',
			'label'   => __( 'نمایش تب تماس', 'fahar-theme-child' ),
		)
	);

	$fahar_contact_fields = array(
		'fahar_theme_contact_label'    => array( '', 'sanitize_text_field', __( 'عنوان تب تماس (پیش‌فرض: تماس)', 'fahar-theme-child' ) ),
		'fahar_theme_contact_phone'    => array( '09123128430', 'fahar_theme_sanitize_phone_number', __( 'شماره تلفن', 'fahar-theme-child' ) ),
		'fahar_theme_contact_whatsapp' => array( '', 'fahar_theme_sanitize_phone_number', __( 'شماره واتس‌اپ (خالی: همان شماره تلفن)', 'fahar-theme-child' ) ),
	);

	foreach ( $fahar_contact_fields as $fahar_setting => $fahar_field ) {
		$wp_customize->add_setting(
			$fahar_setting,
			array(
				'default'           => $fahar_field[0],
				'sanitize_callback' => $fahar_field[1],
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$fahar_setting,
			array(
				'section'     => 'fahar_theme_bottom_nav',
				'type'        => 'label' === substr( $fahar_setting, -5 ) ? 'text' : 'tel',
				'label'       => $fahar_field[2],
				'input_attrs' => array( 'dir' => 'label' === substr( $fahar_setting, -5 ) ? 'rtl' : 'ltr' ),
			)
		);
	}
}
add_action( 'customize_register', 'fahar_theme_customize_register' );

/**
 * Return the carousel contexts an admin can arrange, keyed by context.
 *
 * @return array<string, array{taxonomy: string, setting: string, label: string, image: callable}>
 */
function fahar_theme_get_carousel_contexts() {
	return array(
		'portfolio' => array(
			'taxonomy' => fahar_theme_get_explore_filter_taxonomy( 'category' ),
			'setting'  => 'fahar_theme_carousel_portfolio_terms',
			'label'    => __( 'دسته‌بندی نمونه‌کارها', 'fahar-theme-child' ),
			'image'    => 'fahar_theme_get_portfolio_category_image_id',
		),
		'blog'      => array(
			'taxonomy' => 'category',
			'setting'  => 'fahar_theme_carousel_blog_terms',
			'label'    => __( 'دسته‌بندی مقالات', 'fahar-theme-child' ),
			'image'    => 'fahar_theme_get_blog_category_image_id',
		),
	);
}

/**
 * Normalize a stored carousel order to a JSON list of `{id, on, img}` rows.
 *
 * `img` is the admin's thumbnail for the category, kept only when it is an
 * image attachment; 0 leaves the automatic image in place.
 *
 * @param mixed $value Raw JSON string from the Customizer.
 * @return string
 */
function fahar_theme_sanitize_carousel_term_order( $value ) {
	$rows = is_string( $value ) ? json_decode( wp_unslash( $value ), true ) : null;
	$seen = array();
	$out  = array();

	if ( ! is_array( $rows ) ) {
		return '';
	}

	foreach ( $rows as $row ) {
		$id = is_array( $row ) && isset( $row['id'] ) ? absint( $row['id'] ) : 0;

		if ( ! $id || isset( $seen[ $id ] ) ) {
			continue;
		}

		$seen[ $id ] = true;
		$out[]       = array(
			'id'  => $id,
			'on'  => ! empty( $row['on'] ) ? 1 : 0,
			'img' => isset( $row['img'] ) ? fahar_theme_normalize_image_attachment_id( $row['img'] ) : 0,
		);
	}

	return $out ? wp_json_encode( $out ) : '';
}

/**
 * Return a context's categories in the admin's order with their visibility.
 *
 * Categories the admin has never arranged — including ones created later —
 * follow the arranged ones, visible, most-used first. With nothing arranged
 * the carousel keeps its original shape: the 24 most-used categories.
 *
 * @param string      $context `portfolio` or `blog`.
 * @param string|null $stored  Stored JSON; read from the theme mod when null.
 * @return array<int, array{term: WP_Term, enabled: bool, image: int}>
 */
function fahar_theme_get_carousel_term_rows( $context, $stored = null ) {
	$contexts = fahar_theme_get_carousel_contexts();

	if ( ! isset( $contexts[ $context ] ) ) {
		return array();
	}

	$taxonomy = $contexts[ $context ]['taxonomy'];

	if ( ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$stored = null === $stored ? get_theme_mod( $contexts[ $context ]['setting'], '' ) : $stored;
	$order  = json_decode( fahar_theme_sanitize_carousel_term_order( $stored ), true );
	$order  = is_array( $order ) ? $order : array();

	$by_id = array();

	foreach ( $terms as $term ) {
		$by_id[ $term->term_id ] = $term;
	}

	$rows = array();

	foreach ( $order as $item ) {
		if ( isset( $by_id[ $item['id'] ] ) ) {
			$rows[] = array(
				'term'    => $by_id[ $item['id'] ],
				'enabled' => (bool) $item['on'],
				'image'   => (int) $item['img'],
			);
			unset( $by_id[ $item['id'] ] );
		}
	}

	$default_limit = $order ? PHP_INT_MAX : 24;

	foreach ( array_values( $by_id ) as $index => $term ) {
		$rows[] = array(
			'term'    => $term,
			'enabled' => $index < $default_limit,
			'image'   => 0,
		);
	}

	return $rows;
}

/**
 * Return the categories a carousel shows, in the admin's order.
 *
 * @param string $context `portfolio` or `blog`.
 * @return WP_Term[]
 */
function fahar_theme_get_carousel_terms( $context ) {
	$terms = array();

	foreach ( fahar_theme_get_carousel_term_rows( $context ) as $row ) {
		if ( $row['enabled'] ) {
			$terms[] = $row['term'];
		}
	}

	return $terms;
}

/**
 * Return the thumbnail an admin chose for a carousel category, if any.
 *
 * @param string $context `portfolio` or `blog`.
 * @param int    $term_id Category term ID.
 * @return int Attachment ID, or 0 for the automatic image.
 */
function fahar_theme_get_carousel_term_image_id( $context, $term_id ) {
	$contexts = fahar_theme_get_carousel_contexts();

	if ( ! isset( $contexts[ $context ] ) ) {
		return 0;
	}

	static $images = array();

	$stored = (string) get_theme_mod( $contexts[ $context ]['setting'], '' );
	$key    = $context . ':' . md5( $stored );

	if ( ! isset( $images[ $key ] ) ) {
		$images[ $key ] = array();
		$rows           = json_decode( fahar_theme_sanitize_carousel_term_order( $stored ), true );

		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( $row['img'] ) {
				$images[ $key ][ (int) $row['id'] ] = (int) $row['img'];
			}
		}
	}

	return isset( $images[ $key ][ $term_id ] ) ? $images[ $key ][ $term_id ] : 0;
}

/**
 * Register the category-carousel section: one sortable list per carousel.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function fahar_theme_customize_register_carousels( $wp_customize ) {
	require_once FAHAR_THEME_DIR . '/inc/class-fahar-theme-term-order-control.php';

	$wp_customize->add_section(
		'fahar_theme_category_carousel',
		array(
			'title'       => __( 'کروسل دسته‌بندی‌ها', 'fahar-theme-child' ),
			'description' => __( 'با کشیدن و رها کردن ترتیب دسته‌بندی‌ها را در کروسل تعیین کنید و با تیک هر ردیف آن را نمایش دهید یا پنهان کنید. با کلیک روی تصویر هر ردیف، تصویر بندانگشتی آن دسته را انتخاب کنید؛ اگر تصویری انتخاب نشود، کاور آخرین نمونه‌کار آن دسته نمایش داده می‌شود. دسته‌بندی‌های جدید در انتهای فهرست و فعال اضافه می‌شوند.', 'fahar-theme-child' ),
			'priority'    => 46,
		)
	);

	foreach ( fahar_theme_get_carousel_contexts() as $fahar_context => $fahar_carousel ) {
		$wp_customize->add_setting(
			$fahar_carousel['setting'],
			array(
				'default'           => '',
				'sanitize_callback' => 'fahar_theme_sanitize_carousel_term_order',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			new Fahar_Theme_Term_Order_Control(
				$wp_customize,
				$fahar_carousel['setting'],
				array(
					'section' => 'fahar_theme_category_carousel',
					'label'   => $fahar_carousel['label'],
					'context' => $fahar_context,
				)
			)
		);
	}
}
add_action( 'customize_register', 'fahar_theme_customize_register_carousels' );

/**
 * Load the sortable list's script and styles in the Customizer.
 *
 * @return void
 */
function fahar_theme_enqueue_customizer_controls() {
	wp_enqueue_media();
	wp_enqueue_style(
		'fahar-theme-customize-term-order',
		fahar_theme_asset_uri( 'assets/css/admin/customize-term-order.css' ),
		array( 'dashicons' ),
		fahar_theme_asset_version( 'assets/css/admin/customize-term-order.css' )
	);
	wp_enqueue_script(
		'fahar-theme-customize-term-order',
		fahar_theme_asset_uri( 'assets/js/admin/customize-term-order.js' ),
		array( 'customize-controls', 'jquery-ui-sortable', 'media-views' ),
		fahar_theme_asset_version( 'assets/js/admin/customize-term-order.js' ),
		true
	);
}
add_action( 'customize_controls_enqueue_scripts', 'fahar_theme_enqueue_customizer_controls' );
