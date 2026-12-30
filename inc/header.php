<?php
/**
 * The theme's own site header: a liquid-glass bar with mega menus, a mobile
 * menu sheet and a search sheet.
 *
 * It replaces the Elementor Theme Builder header unless the Customizer switch
 * «هدر سایت» is set back to Elementor. Menu items come from the «Fahar Primary
 * Navigation» location, or from the site's existing «top-nav» menu until one
 * is assigned; a «نمونه‌کارها» panel of portfolio categories can close the row.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the theme renders its own header instead of Elementor's.
 *
 * @return bool
 */
function fahar_theme_use_theme_header() {
	$use = 'elementor' !== get_theme_mod( 'fahar_theme_header_mode', 'theme' )
		&& ! fahar_theme_is_elementor_canvas_template()
		&& ! is_admin();

	return (bool) apply_filters( 'fahar_theme_use_theme_header', $use );
}

/**
 * Whether this view brings its own header, so the site header steps aside.
 *
 * A case study has its back and share buttons; there the site header would
 * only duplicate them, so it is hidden (`fahar-header-yields`). It is still
 * rendered, so it can stay on the page as the visitor moves on.
 *
 * @return bool
 */
function fahar_theme_header_yields_to_view() {
	return (bool) apply_filters( 'fahar_theme_header_yields_to_view', fahar_theme_is_portfolio_item() );
}

/**
 * Whether this view's own header and the site header take turns.
 *
 * Explore and the blog feed open on their own search-and-categories bar; a
 * back button on it swaps in the site header, and one on the site header
 * swaps the bar back (header.js).
 *
 * @return bool
 */
function fahar_theme_header_is_switchable() {
	$switch = fahar_theme_is_portfolio_explore() || fahar_theme_is_blog_archive();

	return fahar_theme_renders_theme_header() && (bool) apply_filters( 'fahar_theme_header_is_switchable', $switch );
}

/**
 * Whether the theme header is rendered on this request.
 *
 * It is rendered on every page that uses it, hidden where a view yields, so
 * it stays in place between pages (app-shell.js).
 *
 * @return bool
 */
function fahar_theme_renders_theme_header() {
	return fahar_theme_use_theme_header();
}

/**
 * Return the menu the header shows: the assigned primary menu, else `top-nav`.
 *
 * @return WP_Term|null
 */
function fahar_theme_get_header_menu() {
	$locations = get_nav_menu_locations();

	if ( ! empty( $locations['fahar-primary'] ) ) {
		$menu = wp_get_nav_menu_object( $locations['fahar-primary'] );

		if ( $menu ) {
			return $menu;
		}
	}

	$fallback = wp_get_nav_menu_object( (string) apply_filters( 'fahar_theme_header_fallback_menu', 'top-nav' ) );

	return $fallback ? $fallback : null;
}

/**
 * Pick a panel icon for a top-level item.
 *
 * A `fahar-icon-<key>` class on the menu item wins; otherwise the title is
 * read for the studio's usual services.
 *
 * @param WP_Post $item Menu item.
 * @return string Icon key from the navigation icon library.
 */
function fahar_theme_get_header_item_icon( $item ) {
	$icons = fahar_theme_get_mobile_navigation_icons();

	foreach ( (array) $item->classes as $class ) {
		if ( 0 === strpos( (string) $class, 'fahar-icon-' ) ) {
			$key = str_replace( '_', '-', sanitize_key( substr( (string) $class, 11 ) ) );

			if ( isset( $icons[ $key ] ) ) {
				return $key;
			}
		}
	}

	$title = (string) $item->title;
	$guess = array(
		'palette' => array( 'گرافیک', 'طراحی لوگو', 'هویت' ),
		'camera'  => array( 'عکاس' ),
		'video'   => array( 'تیزر', 'ویدیو', 'فیلم', 'موشن' ),
		'grid'    => array( 'سایت', 'وب', 'سئو' ),
		'package' => array( 'بسته', 'چاپ' ),
	);

	foreach ( $guess as $key => $needles ) {
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $title, $needle ) ) {
				return $key;
			}
		}
	}

	return 'star';
}

/**
 * Return the header menu as a two-level tree.
 *
 * @return array<int, array<string, mixed>>
 */
function fahar_theme_get_header_menu_tree() {
	$menu = fahar_theme_get_header_menu();

	if ( ! $menu ) {
		return array();
	}

	$items = wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) );

	if ( ! is_array( $items ) || ! $items ) {
		return array();
	}

	_wp_menu_item_classes_by_context( $items );

	// Featured images for the landing-page cards: prime their meta in one query.
	$object_ids = array();

	foreach ( $items as $item ) {
		if ( 'post_type' === $item->type ) {
			$object_ids[] = (int) $item->object_id;
		}
	}

	if ( $object_ids ) {
		update_meta_cache( 'post', array_unique( $object_ids ) );
	}

	$tree     = array();
	$children = array();

	foreach ( $items as $item ) {
		$node = array(
			'id'          => (int) $item->ID,
			'title'       => wp_strip_all_tags( (string) $item->title ),
			'url'         => (string) $item->url,
			'description' => wp_strip_all_tags( (string) $item->description ),
			'target'      => (string) $item->target,
			'current'     => ! empty( $item->current ) || ! empty( $item->current_item_ancestor ),
			'icon'        => fahar_theme_get_header_item_icon( $item ),
			'image'       => 'post_type' === $item->type ? (int) get_post_thumbnail_id( (int) $item->object_id ) : 0,
			'children'    => array(),
		);

		if ( 0 === (int) $item->menu_item_parent ) {
			$tree[ $node['id'] ] = $node;
		} else {
			$children[ (int) $item->menu_item_parent ][] = $node;
		}
	}

	foreach ( $children as $parent_id => $nodes ) {
		if ( isset( $tree[ $parent_id ] ) ) {
			$tree[ $parent_id ]['children'] = $nodes;
		}
	}

	return array_values( $tree );
}

/**
 * Return the portfolio panel: categories, each with its newest projects, and the Explore URL.
 *
 * Laid out like the studio's original portfolio mega menu: categories down one
 * side, the hovered category's six newest projects beside them. Cached,
 * because it costs a query per category; saving a portfolio item, a term or
 * the Customizer clears it.
 *
 * @return array{url: string, title: string, categories: array<int, array{name: string, url: string, image: int, items: array<int, array{title: string, url: string, image: int}>}>}|array{}
 */
function fahar_theme_get_header_portfolio_panel() {
	if ( ! get_theme_mod( 'fahar_theme_header_portfolio_panel', true ) ) {
		return array();
	}

	$url = fahar_theme_get_portfolio_url();

	if ( ! $url ) {
		return array();
	}

	$categories = get_transient( 'fahar_theme_header_portfolio_panel_v2' );

	if ( ! is_array( $categories ) ) {
		$categories = array();
		$post_type  = fahar_theme_get_portfolio_post_type();
		$taxonomy   = fahar_theme_get_explore_filter_taxonomy( 'category' );

		foreach ( array_slice( fahar_theme_get_carousel_terms( 'portfolio' ), 0, 16 ) as $term ) {
			$link = get_term_link( $term );

			if ( is_wp_error( $link ) ) {
				continue;
			}

			$items = array();
			$ids   = $post_type && $taxonomy ? get_posts(
				array(
					'post_type'              => $post_type,
					'post_status'            => 'publish',
					'posts_per_page'         => 6,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'ignore_sticky_posts'    => true,
					'update_post_term_cache' => false,
					'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Cached for hours.
						array(
							'taxonomy' => $taxonomy,
							'field'    => 'term_id',
							'terms'    => $term->term_id,
						),
					),
				)
			) : array();

			foreach ( $ids as $id ) {
				$items[] = array(
					'title' => get_the_title( $id ),
					'url'   => (string) get_permalink( $id ),
					'image' => (int) fahar_theme_get_portfolio_cover_id( $id ),
				);
			}

			$image = fahar_theme_get_carousel_term_image_id( 'portfolio', $term->term_id );

			$categories[] = array(
				'name'  => $term->name,
				'url'   => $link,
				'image' => $image ? $image : fahar_theme_get_portfolio_category_image_id( $term, false ),
				'items' => $items,
			);
		}

		set_transient( 'fahar_theme_header_portfolio_panel_v2', $categories, 12 * HOUR_IN_SECONDS );
	}

	return array(
		'url'        => $url,
		'title'      => __( 'نمونه‌کارها', 'fahar-theme-child' ),
		'categories' => $categories,
	);
}

/**
 * Forget the cached portfolio panel.
 *
 * @return void
 */
function fahar_theme_flush_header_portfolio_panel() {
	delete_transient( 'fahar_theme_header_portfolio_panel' );
	delete_transient( 'fahar_theme_header_portfolio_panel_v2' );
}
add_action( 'customize_save_after', 'fahar_theme_flush_header_portfolio_panel' );
add_action( 'edited_term', 'fahar_theme_flush_header_portfolio_panel' );

/**
 * Forget the cached portfolio panel when a portfolio item changes.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 * @return void
 */
function fahar_theme_flush_header_portfolio_panel_on_save( $post_id, $post ) {
	unset( $post_id );

	if ( $post instanceof WP_Post && fahar_theme_get_portfolio_post_type() === $post->post_type ) {
		fahar_theme_flush_header_portfolio_panel();
	}
}
add_action( 'save_post', 'fahar_theme_flush_header_portfolio_panel_on_save', 10, 2 );

/**
 * Return one header logo: the desktop or the phone one.
 *
 * Each falls back to the other, then to the site's custom logo. SVG logos
 * are welcome: WordPress does not count an SVG as an image
 * (`wp_attachment_is_image()` and `wp_get_attachment_image()` both skip it),
 * so any `image/*` attachment is accepted and printed as a plain <img>.
 *
 * @param string $variant `desktop` or `mobile`.
 * @return array{id: int, src: string, width: int, height: int}|array{}
 */
function fahar_theme_get_header_logo( $variant = 'desktop' ) {
	$desktop = absint( get_theme_mod( 'fahar_theme_header_logo', 40299 ) );
	$mobile  = absint( get_theme_mod( 'fahar_theme_header_logo_mobile', 67048 ) );
	$ids     = 'mobile' === $variant ? array( $mobile, $desktop ) : array( $desktop, $mobile );
	$ids[]   = absint( get_theme_mod( 'custom_logo' ) );

	foreach ( $ids as $id ) {
		if ( ! $id || 0 !== strpos( (string) get_post_mime_type( $id ), 'image/' ) ) {
			continue;
		}

		$src = wp_get_attachment_image_url( $id, 'medium' );
		$src = $src ? $src : wp_get_attachment_url( $id );

		if ( ! $src ) {
			continue;
		}

		$meta = wp_get_attachment_metadata( $id );

		return array(
			'id'     => $id,
			'src'    => $src,
			'width'  => ! empty( $meta['width'] ) ? (int) $meta['width'] : 120,
			'height' => ! empty( $meta['height'] ) ? (int) $meta['height'] : 36,
		);
	}

	return array();
}

/**
 * Return where the header search sends a full search: Explore, filtered.
 *
 * @return string
 */
function fahar_theme_get_header_search_action() {
	$url = fahar_theme_get_portfolio_url();

	return $url ? $url : home_url( '/' );
}

/**
 * Tag the body when the theme header renders, so styles and scripts can rely on it.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fahar_theme_header_body_class( $classes ) {
	if ( fahar_theme_renders_theme_header() ) {
		$classes[] = 'fahar-has-theme-header';

		if ( fahar_theme_header_is_switchable() ) {
			$classes[] = 'fahar-header-switchable';
		}

		if ( fahar_theme_header_yields_to_view() ) {
			$classes[] = 'fahar-header-yields';
		}
	}

	return $classes;
}
add_filter( 'body_class', 'fahar_theme_header_body_class' );

/**
 * Before the first paint: play the header's entrance once per visit.
 *
 * @return void
 */
function fahar_theme_print_header_intro_flag() {
	if ( ! fahar_theme_renders_theme_header() ) {
		return;
	}

	echo '<script>try{if(!sessionStorage.getItem("fahar-intro")){document.documentElement.classList.add("fahar-header-intro");sessionStorage.setItem("fahar-intro","1")}}catch(e){}</script>' . "\n";
}
add_action( 'wp_head', 'fahar_theme_print_header_intro_flag', 2 );

/**
 * Fetch the header logo early: it is the first thing painted.
 *
 * @return void
 */
function fahar_theme_preload_header_logo() {
	if ( ! fahar_theme_renders_theme_header() ) {
		return;
	}

	$desktop = fahar_theme_get_header_logo( 'desktop' );
	$mobile  = fahar_theme_get_header_logo( 'mobile' );

	if ( $mobile && $desktop && $mobile['src'] !== $desktop['src'] ) {
		printf( '<link rel="preload" as="image" href="%s" media="(max-width: 63.999rem)" fetchpriority="high">' . "
", esc_url( $mobile['src'] ) );
		printf( '<link rel="preload" as="image" href="%s" media="(min-width: 64rem)" fetchpriority="high">' . "
", esc_url( $desktop['src'] ) );
	} elseif ( $desktop ) {
		printf( '<link rel="preload" as="image" href="%s" fetchpriority="high">' . "
", esc_url( $desktop['src'] ) );
	}
}
add_action( 'wp_head', 'fahar_theme_preload_header_logo', 3 );

/**
 * Register the header's Customizer section.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function fahar_theme_customize_register_header( $wp_customize ) {
	$wp_customize->add_section(
		'fahar_theme_header',
		array(
			'title'       => __( 'هدر سایت', 'fahar-theme-child' ),
			'description' => __( 'هدر شیشه‌ای پوسته جایگزین هدر المنتور می‌شود. آیتم‌های منو از جایگاه «Fahar Primary Navigation» خوانده می‌شوند و تا زمانی که منویی به آن اختصاص نیابد، منوی «top-nav» نمایش داده می‌شود. برای انتخاب آیکون پنل هر آیتم سطح اول، کلاس CSS مانند fahar-icon-camera را به آن بدهید.', 'fahar-theme-child' ),
			'priority'    => 44,
		)
	);

	$wp_customize->add_setting(
		'fahar_theme_header_mode',
		array(
			'default'           => 'theme',
			'sanitize_callback' => static function ( $value ) {
				return 'elementor' === $value ? 'elementor' : 'theme';
			},
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'fahar_theme_header_mode',
		array(
			'section' => 'fahar_theme_header',
			'type'    => 'radio',
			'label'   => __( 'کدام هدر نمایش داده شود؟', 'fahar-theme-child' ),
			'choices' => array(
				'theme'     => __( 'هدر شیشه‌ای پوسته', 'fahar-theme-child' ),
				'elementor' => __( 'هدر المنتور (قبلی)', 'fahar-theme-child' ),
			),
		)
	);

	$wp_customize->add_setting(
		'fahar_theme_header_logo',
		array(
			'default'           => 40299,
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'fahar_theme_header_logo',
			array(
				'section'   => 'fahar_theme_header',
				'label'     => __( 'لوگوی هدر در دسکتاپ (روشن، برای زمینه تیره)', 'fahar-theme-child' ),
				'mime_type' => 'image',
			)
		)
	);

	$wp_customize->add_setting(
		'fahar_theme_header_logo_mobile',
		array(
			'default'           => 67048,
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'fahar_theme_header_logo_mobile',
			array(
				'section'   => 'fahar_theme_header',
				'label'     => __( 'لوگوی هدر در موبایل', 'fahar-theme-child' ),
				'mime_type' => 'image',
			)
		)
	);

	$wp_customize->add_setting(
		'fahar_theme_header_portfolio_panel',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'fahar_theme_header_portfolio_panel',
		array(
			'section' => 'fahar_theme_header',
			'type'    => 'checkbox',
			'label'   => __( 'مگامنوی «نمونه‌کارها» با دسته‌بندی‌ها', 'fahar-theme-child' ),
		)
	);
}
add_action( 'customize_register', 'fahar_theme_customize_register_header' );
