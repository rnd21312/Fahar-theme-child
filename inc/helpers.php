<?php
/**
 * Shared theme helpers.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return a cache-safe version for a theme file.
 *
 * @param string $relative_path Path relative to the child theme root.
 * @return string
 */
function fahar_theme_asset_version( $relative_path ) {
	$file = FAHAR_THEME_DIR . '/' . ltrim( $relative_path, '/' );

	return is_readable( $file ) ? (string) filemtime( $file ) : FAHAR_THEME_VERSION;
}

/**
 * Write a number with the site locale's digits (۰-۹ on a Persian site).
 *
 * number_format_i18n() only localizes separators, so a counter it prints
 * would read "1" while the script, via toLocaleString(), writes "۲".
 *
 * @param int|string $value Number.
 * @return string
 */
function fahar_theme_localize_digits( $value ) {
	$value = (string) $value;

	if ( 0 !== strpos( determine_locale(), 'fa' ) ) {
		return $value;
	}

	return strtr( $value, array_combine( range( '0', '9' ), array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ) ) );
}

/**
 * Return a child-theme asset URL.
 *
 * @param string $relative_path Path relative to the child theme root.
 * @return string
 */
function fahar_theme_asset_uri( $relative_path ) {
	return FAHAR_THEME_URI . '/' . ltrim( $relative_path, '/' );
}

/**
 * Validate a locally resolvable attachment ID.
 *
 * @internal
 * @param mixed $attachment_id Possible attachment ID.
 * @return int
 */
function fahar_theme_normalize_attachment_id( $attachment_id ) {
	$attachment_id = absint( $attachment_id );
	$attachment    = $attachment_id ? get_post( $attachment_id ) : null;

	return $attachment instanceof WP_Post && 'attachment' === $attachment->post_type ? $attachment_id : 0;
}

/**
 * Validate a locally resolvable image attachment ID.
 *
 * @internal
 * @param mixed $attachment_id Possible image attachment ID.
 * @return int
 */
function fahar_theme_normalize_image_attachment_id( $attachment_id ) {
	$attachment_id = fahar_theme_normalize_attachment_id( $attachment_id );

	return $attachment_id && wp_attachment_is_image( $attachment_id ) ? $attachment_id : 0;
}
