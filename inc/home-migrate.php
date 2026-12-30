<?php
/**
 * Move the home page out of Elementor without changing a pixel of it.
 *
 * The page is a stack of Elementor containers holding raw HTML widgets and
 * shortcodes. Migrating writes the same stack as plain markup (same wrapper
 * classes, same IDs), keeps the shortcodes live, and loads the page's own
 * stylesheet (a copy of Elementor's post CSS) plus a small shell that does the
 * work of Elementor's container rules. The original data goes into the same
 * backup meta as the landings, so restore works the same way.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Write an Elementor element tree as plain markup.
 *
 * @param array<int, array<string, mixed>> $elements Elements.
 * @param int                              $depth    Depth (0 is a top-level container).
 * @return string
 */
function fahar_theme_home_markup( array $elements, $depth = 0 ) {
	$out = '';

	foreach ( $elements as $element ) {
		$id       = isset( $element['id'] ) ? preg_replace( '/[^a-z0-9]/i', '', (string) $element['id'] ) : '';
		$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
		$kids     = isset( $element['elements'] ) && is_array( $element['elements'] ) ? $element['elements'] : array();

		if ( isset( $element['elType'] ) && 'container' === $element['elType'] ) {
			$full   = isset( $settings['content_width'] ) && 'full' === $settings['content_width'] ? ' e-con-full' : '';
			$parent = 0 === $depth ? ' e-parent' : ' e-child';

			$out .= '<div class="elementor-element elementor-element-' . $id . ' e-flex' . $full . ' e-con' . $parent . '" data-id="' . $id . '" data-element_type="container">' . fahar_theme_home_markup( $kids, $depth + 1 ) . '</div>';
			continue;
		}

		$type = isset( $element['widgetType'] ) ? (string) $element['widgetType'] : '';

		if ( 'html' === $type ) {
			$out .= '<div class="elementor-element elementor-element-' . $id . ' elementor-widget elementor-widget-html" data-id="' . $id . '" data-element_type="widget" data-widget_type="html.default"><div class="elementor-widget-container">' . ( isset( $settings['html'] ) ? (string) $settings['html'] : '' ) . '</div></div>';
		} elseif ( 'shortcode' === $type ) {
			$out .= '<div class="elementor-element elementor-element-' . $id . ' elementor-widget elementor-widget-shortcode" data-id="' . $id . '" data-element_type="widget" data-widget_type="shortcode.default"><div class="elementor-widget-container"><div class="elementor-shortcode">' . ( isset( $settings['shortcode'] ) ? (string) $settings['shortcode'] : '' ) . '</div></div></div>';
		}
	}

	return $out;
}

/**
 * Migrate the home page.
 *
 * @param int  $page_id Page ID.
 * @param bool $confirm False for a dry run.
 * @return array<string, mixed>|WP_Error
 */
function fahar_theme_home_migrate( $page_id, $confirm = false ) {
	$page = get_post( (int) $page_id );

	if ( ! $page instanceof WP_Post || ! fahar_theme_is_elementor_post( $page->ID ) ) {
		return new WP_Error( 'fahar_home_missing', 'صفحه المنتوری پیدا نشد.', array( 'status' => 404 ) );
	}

	if ( get_post_meta( $page->ID, '_fahar_elementor_backup', true ) ) {
		return new WP_Error( 'fahar_home_backup', 'بکاپ وجود دارد.', array( 'status' => 409 ) );
	}

	$tree = fahar_theme_get_elementor_tree( $page->ID );

	if ( ! $tree ) {
		return new WP_Error( 'fahar_home_empty', 'داده المنتور خالی است.', array( 'status' => 400 ) );
	}

	$markup  = '<div class="elementor elementor-' . (int) $page->ID . '" data-elementor-type="wp-page" data-elementor-id="' . (int) $page->ID . '">' . fahar_theme_home_markup( $tree ) . '</div>';
	$content = "<!-- wp:html -->\n" . $markup . "\n<!-- /wp:html -->";
	$plan    = array(
		'applied' => false,
		'bytes'   => strlen( $content ),
		'shortcodes' => preg_match_all( '/\[fhui2?_[a-z]+\]/', $markup, $found ),
	);

	if ( ! $confirm ) {
		return $plan;
	}

	$meta = array();

	foreach ( fahar_theme_apply_backup_keys() as $key ) {
		if ( metadata_exists( 'post', $page->ID, $key ) ) {
			$meta[ $key ] = get_post_meta( $page->ID, $key, true );
		}
	}

	update_post_meta(
		$page->ID,
		'_fahar_elementor_backup',
		wp_slash(
			array(
				'time'    => gmdate( 'c' ),
				'draft'   => 0,
				'content' => $page->post_content,
				'meta'    => $meta,
			)
		)
	);

	wp_save_post_revision( $page->ID );

	$updated = wp_update_post(
		wp_slash(
			array(
				'ID'           => $page->ID,
				'post_content' => $content,
			)
		),
		true
	);

	if ( is_wp_error( $updated ) ) {
		delete_post_meta( $page->ID, '_fahar_elementor_backup' );

		return $updated;
	}

	foreach ( array( '_elementor_data', '_elementor_edit_mode', '_elementor_version', '_elementor_template_type', '_elementor_page_settings', '_elementor_css', '_elementor_element_cache' ) as $key ) {
		delete_post_meta( $page->ID, $key );
	}

	update_post_meta( $page->ID, '_wp_page_template', 'default' );
	fahar_theme_apply_flush( $page->ID );

	$plan['applied'] = true;

	return $plan;
}

/**
 * Admin-only route: dry run or apply.
 *
 * @return void
 */
function fahar_theme_register_home_routes() {
	register_rest_route(
		'fahar/v1',
		'/home/migrate',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => static function () {
				return current_user_can( 'manage_options' );
			},
			'args'                => array(
				'id'      => array(
					'required'          => true,
					'sanitize_callback' => 'absint',
				),
				'confirm' => array(
					'default'           => false,
					'sanitize_callback' => 'rest_sanitize_boolean',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				return rest_ensure_response( fahar_theme_home_migrate( (int) $request->get_param( 'id' ), (bool) $request->get_param( 'confirm' ) ) );
			},
		)
	);
}
add_action( 'rest_api_init', 'fahar_theme_register_home_routes' );

/**
 * The home page keeps its own stylesheet and shell once it has no Elementor data.
 *
 * @return bool
 */
function fahar_theme_is_migrated_home() {
	return is_front_page() && ! fahar_theme_is_elementor_post( (int) get_queried_object_id() ) && (bool) get_post_meta( (int) get_queried_object_id(), '_fahar_elementor_backup', true );
}

/**
 * Load the home stylesheets.
 *
 * @return void
 */
function fahar_theme_enqueue_home_assets() {
	if ( ! fahar_theme_is_migrated_home() ) {
		return;
	}

	fahar_theme_enqueue_style_asset( 'home-shell' );
	fahar_theme_enqueue_style_asset( 'home-legacy' );
}
add_action( 'wp_enqueue_scripts', 'fahar_theme_enqueue_home_assets', 22 );
