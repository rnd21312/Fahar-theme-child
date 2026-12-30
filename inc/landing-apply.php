<?php
/**
 * Apply a block draft to the Elementor page it was converted from, and undo it.
 *
 * Apply keeps the page's ID, URL, title, status and SEO fields. It stores the
 * Elementor data and the old content in one backup meta first, puts the
 * draft's blocks into the page, switches Elementor off for that page and
 * trashes the draft. Restore puts everything back.
 *
 * Both routes are admin-only. Apply is a dry run until it is sent confirm=true.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta keys of the Elementor page that the backup holds and apply clears.
 *
 * @return string[]
 */
function fahar_theme_apply_backup_keys() {
	return array(
		'_elementor_data',
		'_elementor_edit_mode',
		'_elementor_version',
		'_elementor_template_type',
		'_elementor_page_settings',
		'_wp_page_template',
	);
}

/**
 * Drop caches for a page after its content changed.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function fahar_theme_apply_flush( $post_id ) {
	clean_post_cache( (int) $post_id );

	$url = get_permalink( (int) $post_id );

	do_action( 'litespeed_purge_post', (int) $post_id );

	if ( $url ) {
		do_action( 'litespeed_purge_url', $url );
	}
}

/**
 * Apply a block draft to its source page.
 *
 * @param int  $draft_id Draft ID.
 * @param bool $confirm  False for a dry run.
 * @return array<string, mixed>|WP_Error
 */
function fahar_theme_apply_block_draft( $draft_id, $confirm = false, $allow_images = array(), $allow_text = false, $allow_links = array() ) {
	$draft     = get_post( (int) $draft_id );
	$source_id = $draft ? (int) get_post_meta( $draft->ID, '_fahar_converted_from', true ) : 0;
	$source    = $source_id ? get_post( $source_id ) : null;

	if ( ! $draft instanceof WP_Post || ! $source instanceof WP_Post ) {
		return new WP_Error( 'fahar_apply_missing', 'پیش‌نویس یا برگه اصلی پیدا نشد.', array( 'status' => 404 ) );
	}

	if ( 'trash' === $draft->post_status || ! has_blocks( $draft->post_content ) ) {
		return new WP_Error( 'fahar_apply_draft', 'پیش‌نویس بلوکی معتبر نیست.', array( 'status' => 400 ) );
	}

	if ( ! fahar_theme_is_elementor_post( $source->ID ) ) {
		return new WP_Error( 'fahar_apply_not_elementor', 'این برگه دیگر المنتوری نیست.', array( 'status' => 409 ) );
	}

	if ( get_post_meta( $source->ID, '_fahar_elementor_backup', true ) ) {
		return new WP_Error( 'fahar_apply_backup_exists', 'برای این برگه بکاپ وجود دارد؛ ابتدا restore کنید.', array( 'status' => 409 ) );
	}

	$compare = fahar_theme_compare_block_draft( $draft->ID );

	if ( is_wp_error( $compare ) ) {
		return $compare;
	}

	$allowed = (array) apply_filters( 'fahar_theme_apply_allowed_missing_images', array( 'call.svg', '5555-1.jpg' ) );
	$allowed = array_merge( $allowed, array_map( 'strval', (array) $allow_images ) );
	$images  = array_values( array_diff( $compare['missing_images'], $allowed ) );
	$clean   = ( $allow_text || ( ! $compare['missing_count'] && ! $compare['missing_headings'] ) ) && empty( $compare['missing_embeds'] ) && ! array_diff( $compare['missing_links'], array_map( 'strval', (array) $allow_links ) ) && ! $images;

	$plan = array(
		'applied'   => false,
		'source_id' => $source->ID,
		'url'       => get_permalink( $source->ID ),
		'draft_id'  => $draft->ID,
		'clean'     => $clean,
		'compare'   => $compare,
		'will'      => array(
			'backup'  => 'کپی داده المنتور و محتوای فعلی در متای _fahar_elementor_backup',
			'content' => 'جایگزینی محتوای برگه با بلوک‌های پیش‌نویس',
			'keeps'   => 'شناسه، نشانی، عنوان، وضعیت، تصویر شاخص، خانواده خدمت و فیلدهای Rank Math',
			'elementor' => 'خاموش شدن المنتور برای همین برگه',
			'draft'   => 'انتقال پیش‌نویس به زباله‌دان',
		),
	);

	if ( ! $confirm ) {
		return $plan;
	}

	if ( ! $clean ) {
		return new WP_Error( 'fahar_apply_unclean', 'مقایسه محتوا مورد جاافتاده دارد؛ اعمال نشد.', array( 'status' => 409, 'compare' => $compare ) );
	}

	$meta = array();

	foreach ( fahar_theme_apply_backup_keys() as $key ) {
		if ( metadata_exists( 'post', $source->ID, $key ) ) {
			$meta[ $key ] = get_post_meta( $source->ID, $key, true );
		}
	}

	$backup = array(
		'time'    => gmdate( 'c' ),
		'draft'   => $draft->ID,
		'content' => $source->post_content,
		'meta'    => $meta,
	);

	update_post_meta( $source->ID, '_fahar_elementor_backup', wp_slash( $backup ) );

	if ( ! get_post_meta( $source->ID, '_fahar_elementor_backup', true ) ) {
		return new WP_Error( 'fahar_apply_backup_failed', 'بکاپ ذخیره نشد؛ چیزی تغییر نکرد.', array( 'status' => 500 ) );
	}

	wp_save_post_revision( $source->ID );

	$updated = wp_update_post(
		wp_slash(
			array(
				'ID'           => $source->ID,
				'post_content' => $draft->post_content,
			)
		),
		true
	);

	if ( is_wp_error( $updated ) ) {
		delete_post_meta( $source->ID, '_fahar_elementor_backup' );

		return $updated;
	}

	foreach ( array( '_elementor_data', '_elementor_edit_mode', '_elementor_version', '_elementor_template_type', '_elementor_page_settings', '_elementor_css', '_elementor_element_cache' ) as $key ) {
		delete_post_meta( $source->ID, $key );
	}

	if ( isset( $meta['_wp_page_template'] ) && 0 === strpos( (string) $meta['_wp_page_template'], 'elementor' ) ) {
		update_post_meta( $source->ID, '_wp_page_template', 'default' );
	}

	wp_trash_post( $draft->ID );
	fahar_theme_apply_flush( $source->ID );

	$plan['applied'] = true;
	$plan['restore'] = 'POST /wp-json/fahar/v1/landing/restore {id:' . $source->ID . '}';

	return $plan;
}

/**
 * Put an applied page back to its Elementor state.
 *
 * @param int $source_id Page ID.
 * @return array<string, mixed>|WP_Error
 */
function fahar_theme_restore_elementor_page( $source_id ) {
	$source = get_post( (int) $source_id );
	$backup = $source ? get_post_meta( $source->ID, '_fahar_elementor_backup', true ) : null;

	if ( ! $source instanceof WP_Post || ! is_array( $backup ) || ! isset( $backup['content'], $backup['meta'] ) ) {
		return new WP_Error( 'fahar_restore_missing', 'بکاپی برای این برگه پیدا نشد.', array( 'status' => 404 ) );
	}

	$updated = wp_update_post(
		wp_slash(
			array(
				'ID'           => $source->ID,
				'post_content' => (string) $backup['content'],
			)
		),
		true
	);

	if ( is_wp_error( $updated ) ) {
		return $updated;
	}

	foreach ( fahar_theme_apply_backup_keys() as $key ) {
		delete_post_meta( $source->ID, $key );

		if ( array_key_exists( $key, (array) $backup['meta'] ) ) {
			update_post_meta( $source->ID, $key, wp_slash( $backup['meta'][ $key ] ) );
		}
	}

	delete_post_meta( $source->ID, '_fahar_elementor_backup' );
	fahar_theme_apply_flush( $source->ID );

	return array(
		'restored'  => true,
		'source_id' => $source->ID,
		'elementor' => fahar_theme_is_elementor_post( $source->ID ),
	);
}

/**
 * Convert and apply a small batch of Elementor posts in one go.
 *
 * Each item is converted, compared and applied only when the comparison is
 * clean. An item that is not clean is left as it was and reported.
 *
 * @param int[] $ids     Post IDs (at most 6).
 * @param bool  $confirm False for a dry run that changes nothing but leaves no drafts behind.
 * @return array<int, array<string, mixed>>
 */
function fahar_theme_bulk_migrate( $ids, $confirm = false ) {
	if ( function_exists( 'set_time_limit' ) ) {
		// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- A batch renders several large Elementor pages.
		set_time_limit( 300 );
	}

	$results = array();

	foreach ( array_slice( array_values( array_filter( array_map( 'absint', (array) $ids ) ) ), 0, 6 ) as $id ) {
		$converted = fahar_theme_convert_to_block_draft( $id );

		if ( is_wp_error( $converted ) ) {
			$results[ $id ] = array( 'status' => 'skipped', 'why' => $converted->get_error_message() );
			continue;
		}

		$draft_id = (int) $converted['draft_id'];
		$plan     = fahar_theme_apply_block_draft( $draft_id, false );

		if ( is_wp_error( $plan ) ) {
			$results[ $id ] = array( 'status' => 'error', 'why' => $plan->get_error_message() );
			wp_delete_post( $draft_id, true );
			continue;
		}

		$summary = array(
			'words'    => $plan['compare']['words_old'] . '>' . $plan['compare']['words_new'],
			'missing'  => array(
				'text'     => $plan['compare']['missing_count'],
				'headings' => count( $plan['compare']['missing_headings'] ),
				'links'    => count( $plan['compare']['missing_links'] ),
				'images'   => count( $plan['compare']['missing_images'] ),
				'embeds'   => count( $plan['compare']['missing_embeds'] ),
			),
			'skipped'  => isset( $converted['report']['skipped'] ) ? count( $converted['report']['skipped'] ) : 0,
		);

		if ( ! $plan['clean'] || ! $confirm ) {
			$results[ $id ] = array_merge( array( 'status' => $plan['clean'] ? 'clean' : 'unclean' ), $summary );
			wp_delete_post( $draft_id, true );
			continue;
		}

		$applied = fahar_theme_apply_block_draft( $draft_id, true );

		if ( is_wp_error( $applied ) ) {
			$results[ $id ] = array( 'status' => 'error', 'why' => $applied->get_error_message() );
			wp_delete_post( $draft_id, true );
			continue;
		}

		wp_delete_post( $draft_id, true );
		$results[ $id ] = array_merge( array( 'status' => 'applied' ), $summary );
	}

	return $results;
}

/**
 * Queue Elementor posts of the given types for background migration.
 *
 * @param string[] $types   Post types.
 * @param bool     $confirm Whether clean items are applied.
 * @return int Items queued.
 */
function fahar_theme_bulk_queue_start( $types, $confirm ) {
	$ids = get_posts(
		array(
			'post_type'      => array_map( 'sanitize_key', (array) $types ),
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One admin job.
				'relation' => 'AND',
				array(
					'key'   => '_elementor_edit_mode',
					'value' => 'builder',
				),
				array(
					'key'     => '_fahar_elementor_backup',
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);

	update_option(
		'fahar_bulk_queue',
		array(
			'pending'  => array_map( 'intval', $ids ),
			'confirm'  => (bool) $confirm,
			'results'  => array(),
			'total'    => count( $ids ),
			'started'  => time(),
		),
		 false
	);

	delete_transient( 'fahar_bulk_lock' );
	wp_clear_scheduled_hook( 'fahar_theme_bulk_tick' );
	wp_schedule_single_event( time(), 'fahar_theme_bulk_tick' );

	if ( function_exists( 'spawn_cron' ) ) {
		spawn_cron();
	}

	return count( $ids );
}

/**
 * Work through the queue for a few minutes, then hand over to the next run.
 *
 * @return void
 */
function fahar_theme_bulk_tick() {
	if ( get_transient( 'fahar_bulk_lock' ) ) {
		return;
	}

	set_transient( 'fahar_bulk_lock', 1, 300 );
	ignore_user_abort( true );
	wp_raise_memory_limit( 'admin' );

	// Cron has no user, and without one the content filters strip scripts and iframes.
	$admins = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);

	if ( $admins ) {
		wp_set_current_user( (int) $admins[0] );
	}

	if ( function_exists( 'set_time_limit' ) ) {
		// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- A background job.
		set_time_limit( 280 );
	}

	$queue = get_option( 'fahar_bulk_queue' );

	if ( ! is_array( $queue ) || empty( $queue['pending'] ) ) {
		delete_transient( 'fahar_bulk_lock' );

		return;
	}

	$started = time();

	while ( $queue['pending'] && ( time() - $started ) < 200 ) {
		$batch = array_splice( $queue['pending'], 0, 3 );

		foreach ( fahar_theme_bulk_migrate( $batch, ! empty( $queue['confirm'] ) ) as $id => $result ) {
			$queue['results'][ $id ] = $result;
		}

		update_option( 'fahar_bulk_queue', $queue, false );
	}

	delete_transient( 'fahar_bulk_lock' );

	if ( $queue['pending'] ) {
		wp_schedule_single_event( time() + 5, 'fahar_theme_bulk_tick' );

		if ( function_exists( 'spawn_cron' ) ) {
			spawn_cron();
		}
	}
}
add_action( 'fahar_theme_bulk_tick', 'fahar_theme_bulk_tick' );

/**
 * Stop the queue and, when asked, put back every item it applied.
 *
 * @param bool $restore Whether to restore the applied items.
 * @return array<string, int>
 */
function fahar_theme_bulk_queue_stop( $restore ) {
	wp_clear_scheduled_hook( 'fahar_theme_bulk_tick' );

	$queue    = get_option( 'fahar_bulk_queue' );
	$restored = 0;

	if ( is_array( $queue ) ) {
		$queue['pending'] = array();

		if ( $restore ) {
			foreach ( (array) $queue['results'] as $id => $result ) {
				if ( isset( $result['status'] ) && 'applied' === $result['status'] && ! is_wp_error( fahar_theme_restore_elementor_page( (int) $id ) ) ) {
					++$restored;
					unset( $queue['results'][ $id ] );
				}
			}
		}

		update_option( 'fahar_bulk_queue', $queue, false );
	}

	delete_transient( 'fahar_bulk_lock' );

	return array( 'restored' => $restored );
}

/**
 * Progress of the queue, with every item that was not applied.
 *
 * @return array<string, mixed>
 */
function fahar_theme_bulk_queue_status() {
	$queue = get_option( 'fahar_bulk_queue' );

	if ( ! is_array( $queue ) ) {
		return array( 'queue' => false );
	}

	$counts = array();
	$other  = array();

	foreach ( (array) $queue['results'] as $id => $result ) {
		$status            = isset( $result['status'] ) ? $result['status'] : '?';
		$counts[ $status ] = isset( $counts[ $status ] ) ? $counts[ $status ] + 1 : 1;

		if ( 'applied' !== $status ) {
			$other[ $id ] = $result;
		}
	}

	return array(
		'total'   => (int) $queue['total'],
		'pending' => count( (array) $queue['pending'] ),
		'counts'  => $counts,
		'others'  => $other,
	);
}

/**
 * Register the admin-only apply and restore routes.
 *
 * @return void
 */
function fahar_theme_register_apply_routes() {
	$can = static function () {
		return current_user_can( 'manage_options' );
	};

	register_rest_route(
		'fahar/v1',
		'/landing/apply',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => $can,
			'args'                => array(
				'draft'   => array(
					'required'          => true,
					'sanitize_callback' => 'absint',
				),
				'confirm' => array(
					'default'           => false,
					'sanitize_callback' => 'rest_sanitize_boolean',
				),
				'allow_images' => array(
					'default' => array(),
				),
				'allow_links'  => array(
					'default' => array(),
				),
				'allow_text'   => array(
					'default'           => false,
					'sanitize_callback' => 'rest_sanitize_boolean',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				return rest_ensure_response( fahar_theme_apply_block_draft( (int) $request->get_param( 'draft' ), (bool) $request->get_param( 'confirm' ), (array) $request->get_param( 'allow_images' ), (bool) $request->get_param( 'allow_text' ), (array) $request->get_param( 'allow_links' ) ) );
			},
		)
	);

	register_rest_route(
		'fahar/v1',
		'/landing/bulk',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => $can,
			'args'                => array(
				'ids'     => array(
					'required' => true,
				),
				'confirm' => array(
					'default'           => false,
					'sanitize_callback' => 'rest_sanitize_boolean',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				return rest_ensure_response( fahar_theme_bulk_migrate( (array) $request->get_param( 'ids' ), (bool) $request->get_param( 'confirm' ) ) );
			},
		)
	);

	register_rest_route(
		'fahar/v1',
		'/landing/bulk-start',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => $can,
			'args'                => array(
				'types'   => array(
					'required' => true,
				),
				'confirm' => array(
					'default'           => false,
					'sanitize_callback' => 'rest_sanitize_boolean',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				return rest_ensure_response( array( 'queued' => fahar_theme_bulk_queue_start( (array) $request->get_param( 'types' ), (bool) $request->get_param( 'confirm' ) ) ) );
			},
		)
	);

	register_rest_route(
		'fahar/v1',
		'/landing/bulk-stop',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => $can,
			'args'                => array(
				'restore' => array(
					'default'           => false,
					'sanitize_callback' => 'rest_sanitize_boolean',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				return rest_ensure_response( fahar_theme_bulk_queue_stop( (bool) $request->get_param( 'restore' ) ) );
			},
		)
	);

	register_rest_route(
		'fahar/v1',
		'/landing/bulk-status',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => $can,
			'callback'            => static function () {
				return rest_ensure_response( fahar_theme_bulk_queue_status() );
			},
		)
	);

	register_rest_route(
		'fahar/v1',
		'/landing/restore',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => $can,
			'args'                => array(
				'id' => array(
					'required'          => true,
					'sanitize_callback' => 'absint',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				return rest_ensure_response( fahar_theme_restore_elementor_page( (int) $request->get_param( 'id' ) ) );
			},
		)
	);
}
add_action( 'rest_api_init', 'fahar_theme_register_apply_routes' );
