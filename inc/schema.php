<?php
/**
 * CreativeWork structured data for case study pages.
 *
 * @package Fahar_Theme_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output JSON-LD structured data on a single portfolio case study.
 *
 * @return void
 */
function fahar_theme_output_case_study_schema() {
	if ( ! fahar_theme_is_portfolio_item() ) {
		return;
	}

	$post = get_queried_object();

	if ( ! $post instanceof WP_Post ) {
		return;
	}

	$cover_id  = fahar_theme_get_portfolio_cover_id( $post );
	$cover_url = $cover_id ? wp_get_attachment_image_url( $cover_id, 'full' ) : '';
	$client    = fahar_theme_get_case_study_field( $post, 'client_name' );
	$services  = fahar_theme_get_case_study_terms( $post, 'service' );

	$schema = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'CreativeWork',
		'name'        => get_the_title( $post ),
		'url'         => get_permalink( $post ),
		'description' => trim( wp_strip_all_tags( get_the_excerpt( $post ) ) ),
		'creator'     => array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		),
	);

	if ( $cover_url ) {
		$schema['image'] = array(
			'@type' => 'ImageObject',
			'url'   => $cover_url,
		);
	}

	if ( $client ) {
		$schema['about'] = array(
			'@type' => 'Organization',
			'name'  => $client,
		);
	}

	if ( $services ) {
		$schema['keywords'] = implode( ', ', wp_list_pluck( $services, 'name' ) );
	}

	// A video-only project is a film on a watch page: describe it as one.
	$watch_video = fahar_theme_get_portfolio_watch_video( $post );

	if ( $watch_video ) {
		$schema['@type']      = 'VideoObject';
		$schema['uploadDate'] = get_the_date( 'c', $post );

		if ( $cover_url ) {
			$schema['thumbnailUrl'] = $cover_url;
		}

		if ( ! empty( $watch_video['embed'] ) ) {
			$schema['embedUrl'] = $watch_video['embed'];
		}

		$schema['contentUrl'] = $watch_video['url'];
		$duration             = absint( get_post_meta( $post->ID, '_fahar_watch_duration', true ) );

		if ( $duration ) {
			$schema['duration'] = sprintf( 'PT%dH%dM%dS', floor( $duration / 3600 ), floor( ( $duration % 3600 ) / 60 ), $duration % 60 );
		}

		// A video needs a description; fall back to the title.
		$schema['description'] = $schema['description'] ? $schema['description'] : get_the_title( $post );
	}

	$schema = array_filter( $schema );
	$json   = wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

	if ( ! $json ) {
		return;
	}

	echo '<script type="application/ld+json">' . str_replace( '</', '<\/', $json ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode output, forward-slash escaped for safe script embedding.
}
add_action( 'wp_head', 'fahar_theme_output_case_study_schema' );
